<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\DB;
use App\Core\View;
use App\Services\Audit;
use App\Services\Leads;

/**
 * Perdidos (Atualização 18, no lugar da antiga Reativação).
 * - Quadro PERDIDOS: colunas de 15, 30, 45, 60 e 75 dias; cada contato registrado passa o cartão para a coluna seguinte.
 * - BASE para conversão (lista para campanhas): todo lead perdido (menos "Não contatar") desde o momento em que perde, e os pacientes inativos (Atualização 21).
 * - Ações: marcar como perdido (janelinha só com o motivo), registrar o contato, encerrar os contatos, voltar para o quadro e reabrir.
 * Todo lead perdido entra, a menos que esteja como "Não contatar" (esses ficam fora do quadro e da Base).
 */
final class LeadRecoveryController
{
    private const PER_PAGE = [10, 25, 50, 100];

    // ------------------------------------------------------------------ telas

    /** Filtros comuns do quadro e da Base (vindos da URL). */
    private function filters(): array
    {
        $g = fn(string $k) => isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : '';
        return [
            'q' => mb_substr($g('q'), 0, 80),
            'reason' => ctype_digit($g('reason')) ? $g('reason') : '',
            'temp' => isset(Leads::TEMPS[$g('temp')]) ? $g('temp') : '',
            'cad' => in_array($g('cad'), ['board', 'done'], true) ? $g('cad') : '',
            'f' => $g('f'),
            'ord' => isset(Leads::lostSorts()[$g('ord')]) ? $g('ord') : 'lostnew',
        ];
    }

    /** Endereço antigo (Reativação): leva para o quadro Perdidos. */
    public function index(): void
    {
        redirect('/admin/crm/perdidos');
    }

    /** Quadro Perdidos. */
    public function board(): void
    {
        $f = $this->filters();
        $f['f'] = in_array($f['f'], ['late', 'today'], true) ? $f['f'] : '';
        $b = Leads::lostBoard($f);
        View::render('admin/crm/perdidos', [
            'title' => 'Perdidos: retomar contato',
            'wide' => true,
            'columns' => $b['columns'], 'total' => $b['total'], 'done' => $b['done'], 'f' => $f,
            'counts' => Leads::lostCounts(),
            'reasons' => Leads::allLostReasons(),
            'reopenStage' => Leads::reopenStageId(),
        ], 'admin');
    }

    /**
     * Base para conversão: leads que perderam, com ou sem os contatos do quadro concluídos (padrão), pacientes inativos (f=pac)
     * e, numa aba à parte, quem pediu para não ser contatado (f=dnc).
     */
    public function base(): void
    {
        $f = $this->filters();
        $f['f'] = in_array($f['f'], ['dnc', 'pac'], true) ? $f['f'] : '';
        $g = fn(string $k) => isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : '';
        $pac = $f['f'] === 'pac';
        if ($pac) {
            // pacientes: o filtro "motivo" usa os motivos de saída (texto), não os motivos de perda do lead (número); temperatura não existe
            $r = $g('reason');
            $f['reason'] = isset(Leads::inactiveReasons()[$r]) ? $r : '';
            $f['temp'] = '';
        }
        $perPage = in_array((int) $g('pp'), self::PER_PAGE, true) ? (int) $g('pp') : 25;
        $page = max(1, (int) $g('pg'));
        $list = fn(int $pg) => $pac ? Leads::inactivePatients($f, $perPage, ($pg - 1) * $perPage) : Leads::baseListing($f, $perPage, ($pg - 1) * $perPage);
        $res = $list($page);
        $pages = max(1, (int) ceil($res['total'] / $perPage));
        if ($page > $pages) {
            $page = $pages;
            $res = $list($page);
        }
        View::render('admin/crm/base', [
            'title' => 'Base para conversão',
            'list' => $res['rows'], 'total' => $res['total'], 'f' => $f, 'perPage' => $perPage, 'page' => $page, 'pages' => $pages,
            'offset' => ($page - 1) * $perPage,
            'counts' => Leads::lostCounts(),
            'reasons' => Leads::allLostReasons(),
            'exitReasons' => Leads::inactiveReasons(),
            'reopenStage' => Leads::reopenStageId(),
        ], 'admin');
    }

    // ------------------------------------------------------------------ ações

    private function lead(int $id, bool $ajax = false): array
    {
        $lead = Leads::find($id);
        if (!$lead) {
            if ($ajax) {
                json_out(['ok' => false, 'error' => 'Lead não encontrado.'], 404);
            }
            flash('err', 'Lead não encontrado.');
            redirect('/admin/crm');
        }
        return $lead;
    }

    /** Endereço de volta (só dentro do CRM). */
    private function back(int $id): string
    {
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/crm/' . $id);
        return str_starts_with($back, '/admin/crm') ? $back : '/admin/crm/' . $id;
    }

    /** Resposta de uma ação: JSON para a janelinha (a tela recarrega e mostra o aviso) ou aviso + volta. */
    private function done(bool $ajax, string $back, string $msg, string $type = 'ok'): never
    {
        if (!$ajax || $type === 'ok') {
            flash($type, $msg); // erro pela janelinha vira aviso na própria janelinha, não fica esperando na próxima tela
        }
        if ($ajax) {
            json_out(['ok' => $type === 'ok', 'message' => $msg, 'error' => $type === 'ok' ? null : $msg], $type === 'ok' ? 200 : 422);
        }
        redirect($back);
    }

    /** Marcar um lead em aberto como perdido (motivo obrigatório). Pela janelinha do Funil (JSON) ou pelo formulário da ficha. */
    public function lose(int $id): void
    {
        $ajax = is_ajax();
        $lead = $this->lead($id, $ajax);
        $back = $this->back($id);
        $fail = fn(string $m, string $to = '') => $this->done($ajax, $to !== '' ? $to : $back, $m, 'err');
        if ($lead['status'] !== 'open') {
            $fail($lead['status'] === 'won' ? 'Este lead já virou paciente.' : 'Este lead já está como perdido.');
        }
        $reasonId = (int) ($_POST['reason_id'] ?? 0);
        if (!$reasonId || !DB::val('SELECT id FROM lead_lost_reasons WHERE id = ? AND active = 1', [$reasonId])) {
            $fail('Escolha o motivo da perda.', '/admin/crm/' . $id . '#perder');
        }
        $note = mb_substr(input('note'), 0, 300) ?: null;
        Leads::markLost($lead, $reasonId, $note, (int) Auth::id());
        Audit::log((int) Auth::id(), 'lead_lost', 'lead', $id, $lead['name']);
        $fresh = Leads::find($id);
        $first = Leads::recoveryDays()[0];
        if ($fresh && Leads::recoveryEligible($fresh) && $fresh['next_on']) {
            $this->done($ajax, $back, first_name($lead['name']) . ' foi para o quadro Perdidos (1º contato de ' . $first . ' dias em ' . fmt_date($fresh['next_on']) . ') e já está na Base para conversão.');
        }
        $this->done($ajax, $back, first_name($lead['name']) . ' foi marcado como perdido. Está como "Não contatar": não entra no quadro Perdidos nem na Base para conversão.');
    }

    /**
     * Contato com um lead perdido (janelinha do quadro Perdidos): "Consegui falar" ou "Não consegui", observação e temperatura opcionais.
     * O cartão passa para a coluna seguinte; depois do último contato os contatos ficam concluídos (o lead segue na Base para conversão).
     */
    public function attempt(int $id): void
    {
        $ajax = is_ajax();
        $lead = $this->lead($id, $ajax);
        $back = $this->back($id);
        $fail = fn(string $m) => $this->done($ajax, $back, $m, 'err');
        if ($lead['status'] !== 'lost') {
            $fail('Só dá para registrar contato de lead perdido.');
        }
        if ((int) $lead['do_not_contact'] === 1) {
            $fail('Este lead está como "Não contatar".');
        }
        if (($lead['recovery_status'] ?? '') === 'done') {
            $fail('Os contatos do quadro Perdidos deste lead já terminaram (ele segue na Base para conversão). Para recomeçar, use "Voltar para o quadro".');
        }
        $spoke = $_POST['spoke'] ?? '';
        if ($spoke !== '1' && $spoke !== '0') {
            $fail('Diga se você conseguiu falar com o lead.');
        }
        $temp = input('temperature');
        if ($temp !== '' && !isset(Leads::TEMPS[$temp])) {
            $fail('Temperatura inválida.');
        }
        $note = mb_substr(input('note'), 0, 300) ?: null;
        $r = Leads::logLostContact($lead, $spoke === '1', $note, $temp !== '' ? $temp : null, (int) Auth::id());
        Audit::log((int) Auth::id(), 'lead_contact', 'lead', $id, $lead['name'] . ' (contato dos ' . $r['days'] . ' dias)');
        $first = first_name($lead['name']);
        if ($r['to_base']) {
            $this->done($ajax, $back, 'Contato registrado. Esse era o último (' . $r['days'] . ' dias): os contatos de ' . $first . ' terminaram. Ele segue na Base para conversão.');
        }
        $this->done($ajax, $back, 'Contato registrado. ' . $first . ' foi para a coluna de ' . $r['next_days'] . ' dias, com o próximo contato em ' . fmt_date((string) $r['next_on']) . '.');
    }

    /** Encerra os contatos do quadro Perdidos sem registrar contato (o lead continua na Base para conversão). */
    public function toBase(int $id): void
    {
        $ajax = is_ajax();
        $lead = $this->lead($id, $ajax);
        $back = $this->back($id);
        if (!Leads::sendToBase($lead, (int) Auth::id())) {
            $this->done($ajax, $back, 'Só dá para encerrar os contatos de um lead perdido que ainda está no quadro Perdidos.', 'err');
        }
        Audit::log((int) Auth::id(), 'lead_to_base', 'lead', $id, $lead['name']);
        $this->done($ajax, $back, 'Contatos de ' . first_name($lead['name']) . ' encerrados. Ele sai do quadro Perdidos e segue na Base para conversão.');
    }

    /** O lead perdido voltou a se interessar: volta para as oportunidades abertas ("Voltou a conversar" no cartão, ou "Reabrir lead" na ficha). */
    public function reopen(int $id): void
    {
        $lead = $this->lead($id);
        $back = $this->back($id);
        if ($lead['status'] !== 'lost') {
            flash('err', 'Só dá para reabrir um lead perdido.');
            redirect($back);
        }
        $stage = (int) ($_POST['stage_id'] ?? 0);
        if ($stage === 0 && !empty($_POST['talking'])) {
            $stage = Leads::reopenStageId();
        }
        if (!Leads::reopen($lead, $stage, mb_substr(input('note'), 0, 300) ?: null, (int) Auth::id())) {
            flash('err', 'Escolha a etapa em que o lead volta.');
            redirect('/admin/crm/' . $id . '#reabrir');
        }
        Audit::log((int) Auth::id(), 'lead_reopen', 'lead', $id, $lead['name']);
        flash('ok', first_name($lead['name']) . ' voltou para o funil' . ((int) $lead['do_not_contact'] === 1 ? '.' : ', com retorno para hoje.'));
        redirect($back);
    }

    /** Colocar de volta no quadro Perdidos quem teve os contatos concluídos (recomeça a contagem dos 15 dias a partir de hoje). */
    public function start(int $id): void
    {
        $lead = $this->lead($id);
        $back = $this->back($id);
        if ($lead['status'] !== 'lost') {
            flash('err', 'O quadro Perdidos é só para leads que Perderam.');
            redirect($back);
        }
        if ((int) $lead['do_not_contact'] === 1) {
            flash('err', 'Este lead está como "Não contatar": não dá para voltar ao quadro.');
            redirect($back);
        }
        $restart = $lead['recovery_status'] === 'done';
        $due = Leads::startRecovery($lead, (int) Auth::id(), $restart);
        Audit::log((int) Auth::id(), 'lead_recovery', 'lead', $id, $lead['name'] . ($restart ? ' (voltou ao quadro)' : ''));
        flash('ok', first_name($lead['name']) . ' voltou para o quadro Perdidos: 1º contato em ' . fmt_date((string) $due) . '.');
        redirect($back);
    }
}
