<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\DB;
use App\Core\View;
use App\Services\Audit;
use App\Services\CrmReturn;
use App\Services\LeadConversion;
use App\Services\Leads;
use App\Services\Settings;
use App\Services\PersonalData;

/** CRM / Leads (09.1 a 09.4, simplificado na Atualização 16): lista, Funil (Kanban por etapa) e Follow-up (colunas por prazo) com indicadores, cadastro, ficha com linha do tempo, follow-up e listas editáveis (origens e etapas). */
final class LeadController
{
    private const PER_PAGE = [10, 25, 50, 100];

    // ------------------------------------------------------------------ lista

    public function index(): void
    {
        $g = fn(string $k) => isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : '';
        $f = [
            'q' => mb_substr($g('q'), 0, 80),
            'temp' => isset(Leads::TEMPS[$g('temp')]) ? $g('temp') : '',
            'source' => ctype_digit($g('source')) ? $g('source') : '',
            'stage' => ctype_digit($g('stage')) ? $g('stage') : '',
            'p' => isset(Leads::periods()[$g('p')]) ? $g('p') : '',
            'f' => in_array($g('f'), ['late', 'today', 'tomorrow', 'week', 'later', 'sched', 'none', 'chase', 'hot', 'dnc', 'won'], true) ? $g('f') : '',
            'ord' => isset(Leads::sorts()[$g('ord')]) ? $g('ord') : 'new',
        ];
        $perPage = in_array((int) $g('pp'), self::PER_PAGE, true) ? (int) $g('pp') : 25;
        $page = max(1, (int) $g('pg'));
        $res = Leads::listing($f, $perPage, ($page - 1) * $perPage);
        $pages = max(1, (int) ceil($res['total'] / $perPage));
        if ($page > $pages) {
            $page = $pages;
            $res = Leads::listing($f, $perPage, ($page - 1) * $perPage);
        }
        View::render('admin/crm/index', [
            'title' => 'Funil · Lista',
            'list' => $res['rows'], 'total' => $res['total'], 'f' => $f, 'perPage' => $perPage, 'page' => $page, 'pages' => $pages,
            'offset' => ($page - 1) * $perPage,
            'counts' => Leads::counts(),
            'ind' => Leads::indicators(),
            'sources' => DB::all('SELECT id, name, active FROM lead_sources ORDER BY active DESC, sort_order ASC, name ASC'),
            'stages' => Leads::allStages(),
            'chaseMax' => Leads::chaseMax(),
        ], 'admin');
    }

    // ------------------------------------------------------------------ funil (Kanban por etapa)

    /** Funil (antes "Quadro"): os mesmos leads em aberto da Lista, em colunas por etapa. Arrastar um cartão muda a etapa (ver stage()). */
    public function board(): void
    {
        $g = fn(string $k) => isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : '';
        $f = [
            'q' => mb_substr($g('q'), 0, 80),
            'temp' => isset(Leads::TEMPS[$g('temp')]) ? $g('temp') : '',
            'source' => ctype_digit($g('source')) ? $g('source') : '',
            'f' => in_array($g('f'), ['late', 'today', 'hot', 'chase'], true) ? $g('f') : '',
        ];
        $b = Leads::board($f);
        View::render('admin/crm/board', [
            'title' => 'Funil',
            'wide' => true, // o Funil usa a largura toda da tela (o conteúdo do painel normalmente tem limite)
            'columns' => $b['columns'], 'total' => $b['total'], 'f' => $f, 'won' => $b['won'], 'lost' => $b['lost'],
            'counts' => Leads::counts(),
            'chaseMax' => Leads::chaseMax(),
            'sources' => DB::all('SELECT id, name, active FROM lead_sources ORDER BY active DESC, sort_order ASC, name ASC'),
            'moveStages' => Leads::stages(true),
            'reasons' => Leads::lostReasons(),
        ], 'admin');
    }

    // ------------------------------------------------------------------ follow-up (09.4)

    /** Follow-up: os mesmos leads em colunas por PRAZO do próximo retorno (Atrasados, Hoje, Amanhã, Próximos 7 dias, Depois, Sem retorno). */
    public function followUp(): void
    {
        $g = fn(string $k) => isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : '';
        $f = [
            'q' => mb_substr($g('q'), 0, 80),
            'c' => isset(Leads::FOLLOW_CHIPS[$g('c')]) ? $g('c') : '',
        ];
        $b = Leads::followBoard($f);
        View::render('admin/crm/followup', [
            'title' => 'Funil · Follow-up',
            'wide' => true,
            'columns' => $b['columns'], 'total' => $b['total'], 'f' => $f,
            'chipCounts' => Leads::followChipCounts($f),
            'attn' => Leads::attention(),
            'chaseMax' => Leads::chaseMax(),
        ], 'admin');
    }

    /**
     * Reagendar o próximo retorno de um lead pelo Follow-up (arrastar para Hoje/Amanhã, ou o seletor "Reagendar para…" do cartão).
     * Só troca a DATA: o tipo da ação e quem faz a tarefa continuam como estavam. Entra na linha do tempo como qualquer agendamento.
     *  - days: 0 (hoje), 1 (amanhã), 3, 7, 15 ou 30 dias a partir de hoje  ·  date: Y-m-d (hoje ou futura)
     * Com o cabeçalho de fetch a resposta é JSON; sem ele, aviso + volta para a tela de origem.
     */
    public function reschedule(int $id): void
    {
        $ajax = is_ajax();
        $lead = Leads::find($id);
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/crm/follow-up');
        if (!str_starts_with($back, '/admin/crm')) {
            $back = '/admin/crm/follow-up';
        }
        $fail = function (string $msg, int $code = 422) use ($ajax, $back): void {
            if ($ajax) {
                json_out(['ok' => false, 'error' => $msg], $code);
            }
            flash('err', $msg);
            redirect($back);
        };
        if (!$lead) {
            $fail('Lead não encontrado.', 404);
        }
        if (!in_array($lead['status'], ['open', 'lost'], true)) {
            $fail('Este lead já virou paciente: não há mais retorno a agendar.');
        }
        if ((int) $lead['do_not_contact'] === 1) {
            $fail('Este lead está como "Não contatar": não dá para agendar retorno.');
        }
        $days = trim((string) ($_POST['days'] ?? ''));
        $date = trim((string) ($_POST['date'] ?? ''));
        if ($days === 'date' && !$ajax) {
            redirect('/admin/crm/' . $id . '#retorno'); // "Outra data…": a ficha tem o campo de data
        }
        if ($days !== '' && ctype_digit($days) && isset(Leads::RESCHEDULE[(int) $days])) {
            $nextOn = date('Y-m-d', strtotime(today() . ' +' . (int) $days . ' days'));
        } elseif ($date !== '' && self::validDate($date) && $date >= today()) {
            $nextOn = $date;
        } else {
            $fail('Escolha para quando reagendar (hoje, amanhã ou uma data futura).');
        }
        if ($lead['next_on'] === $nextOn) {
            $fail('O retorno já está marcado para ' . fmt_date($nextOn) . '.');
        }
        $type = isset(Leads::ACTIONS[(string) $lead['next_type']]) ? (string) $lead['next_type'] : 'followup';
        $was = $lead['next_on'] ? 'antes: ' . fmt_date($lead['next_on']) : 'antes: sem retorno';
        Leads::schedule($lead, $nextOn, $type, null, 'Reagendado no Follow-up (' . $was . ').', (int) Auth::id());
        Audit::log((int) Auth::id(), 'lead_schedule', 'lead', $id, $lead['name'] . ' -> ' . $nextOn . ' (Follow-up)');
        $msg = first_name($lead['name']) . ': retorno reagendado para ' . fmt_date($nextOn) . '.';
        if ($ajax) {
            $fu = Leads::followUp(['next_on' => $nextOn, 'do_not_contact' => 0]);
            json_out([
                'ok' => true, 'message' => $msg, 'bucket' => Leads::bucketOf($nextOn), 'state' => $fu['state'],
                'text' => $fu['state'] === 'today' ? 'Retorno hoje' : 'Retorno ' . $fu['text'], 'date' => substr(fmt_date($nextOn), 0, 5),
            ]);
        }
        flash('ok', $msg);
        redirect($back);
    }

    // ------------------------------------------------------------------ cadastro e edição

    public function form(?int $id = null): void
    {
        $lead = $id ? Leads::find($id) : null;
        if ($id && !$lead) {
            flash('err', 'Lead não encontrado.');
            redirect('/admin/crm');
        }
        $this->renderForm($lead, null);
    }

    private function renderForm(?array $lead, ?array $dups): void
    {
        View::render('admin/crm/form', [
            'title' => $lead ? 'Editar lead' : 'Novo lead',
            'lead' => $lead, 'dups' => $dups,
            'sources' => Leads::sources($lead ? (int) $lead['source_id'] : null),
            'patients' => DB::all("SELECT id, name FROM users WHERE role = 'patient' ORDER BY name ASC"),
        ], 'admin');
    }

    public function store(): void
    {
        [$d, $errors] = $this->collect(null);
        if ($errors) {
            $this->fail($errors, '/admin/crm/novo');
        }
        $dups = Leads::duplicates((string) $d['email'], $d['phone'], (string) $d['instagram']);
        if ($this->mustStop($dups)) {
            $GLOBALS['NDO_OLD'] = $_POST;
            $this->renderForm(null, $dups);
            return;
        }
        $id = Leads::create($d, (int) Auth::id());
        Audit::log((int) Auth::id(), 'lead_create', 'lead', $id, $d['name']);
        flash('ok', 'Lead cadastrado. Registre o primeiro contato quando falar com ele.');
        redirect('/admin/crm/' . $id);
    }

    public function update(int $id): void
    {
        $lead = Leads::find($id);
        if (!$lead) {
            redirect('/admin/crm');
        }
        [$d, $errors] = $this->collect($lead);
        if ($errors) {
            $this->fail($errors, '/admin/crm/' . $id . '/editar');
        }
        $dups = Leads::duplicates((string) $d['email'], $d['phone'], (string) $d['instagram'], $id);
        if ($this->mustStop($dups)) {
            $GLOBALS['NDO_OLD'] = $_POST;
            $this->renderForm($lead, $dups);
            return;
        }
        Leads::updateData($lead, $d, (int) Auth::id());
        Audit::log((int) Auth::id(), 'lead_update', 'lead', $id, $d['name']);
        flash('ok', 'Dados do lead salvos.');
        redirect('/admin/crm/' . $id);
    }

    /** E-mail repetido sempre bloqueia. Telefone, Instagram ou "já é paciente" bloqueiam até a pessoa confirmar que é outra pessoa. */
    private function mustStop(array $dups): bool
    {
        if ($dups['email'] !== null) {
            return true;
        }
        $soft = $dups['phone'] || $dups['instagram'] || $dups['patient'];
        return $soft && empty($_POST['ok_dup']);
    }

    private function fail(array $errors, string $back): void
    {
        keep_old();
        foreach ($errors as $e) {
            flash('err', $e);
        }
        redirect($back);
    }

    /**
     * Lê o próximo retorno do formulário: uma data, ou "em N dias" (0 = hoje). Devolve Y-m-d ou null (nada preenchido).
     * Erros de preenchimento vão para $err.
     */
    private function readNextDate(array &$err): ?string
    {
        $nd = input('next_date');
        $days = input('next_days');
        if ($nd !== '') {
            if (!self::validDate($nd) || $nd < today()) {
                $err[] = 'A data do próximo retorno precisa ser hoje ou uma data futura.';
                return null;
            }
            return $nd;
        }
        if ($days !== '') {
            if (!ctype_digit($days) || (int) $days < 0 || (int) $days > 365) {
                $err[] = 'Próximo retorno em quantos dias? Digite um número de 0 a 365.';
                return null;
            }
            return date('Y-m-d', strtotime(today() . ' +' . (int) $days . ' days'));
        }
        return null;
    }

    private static function validDate(string $d): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $d);
        return $dt !== false && $dt->format('Y-m-d') === $d;
    }

    /** Lê e valida o formulário de cadastro/edição. Retorna [dados, erros]. */
    private function collect(?array $cur): array
    {
        $err = [];
        $name = input('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $err[] = 'Informe o nome do lead (2 a 120 letras).';
        }
        $phone = input('phone');
        if ($phone !== '') {
            $dg = preg_replace('/\D+/', '', $phone);
            if (!preg_match('/^[\d\s()+.-]+$/', $phone) || strlen($dg) < 8 || strlen($dg) > 15) {
                $err[] = 'WhatsApp ou telefone: confira o número (DDD e, se for de fora do Brasil, o código do país).';
            } elseif (!phone_has_ddd($phone) && ($cur === null || trim((string) ($cur['phone'] ?? '')) !== $phone)) {
                // Atualização 23: DDD obrigatório. Lead antigo que já estava sem DDD só é cobrado quando alguém mexe no número.
                $err[] = phone_ddd_error('WhatsApp ou telefone');
            }
        }
        $email = mb_strtolower(input('email'));
        if ($email !== '' && (mb_strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $err[] = 'E-mail inválido.';
        }
        $ig = PersonalData::instagram(input('instagram'));
        if ($ig === false) {
            $err[] = 'Instagram: digite @usuario ou cole o link do perfil.';
            $ig = '';
        }
        if ($phone === '' && $email === '' && $ig === '') {
            $err[] = 'Informe pelo menos um contato: WhatsApp, e-mail ou Instagram.';
        }
        $sourceId = (int) ($_POST['source_id'] ?? 0);
        if (!DB::val('SELECT id FROM lead_sources WHERE id = ? AND (active = 1 OR id = ?)', [$sourceId, (int) ($cur['source_id'] ?? 0)])) {
            $err[] = 'Escolha a origem do lead.';
        }
        // Atualização 16: o cadastro não pergunta mais canal, modalidade, plano de interesse, responsável nem etapa.
        // Lead novo começa sem esses dados e na primeira etapa; ao editar, o que já estava gravado é preservado.
        $exists = fn(string $sql, int $v) => $v > 0 && DB::val($sql, [$v]) ? $v : null;
        $ref = $exists("SELECT id FROM users WHERE id = ? AND role = 'patient'", (int) ($_POST['referred_by'] ?? 0));
        $entered = input('entered_on', today());
        if ($entered === '') {
            $entered = today();
        }
        if (!self::validDate($entered) || $entered > today()) {
            $err[] = 'Data de entrada inválida (não pode ser no futuro).';
        }
        $temp = input('temperature');
        $temp = isset(Leads::TEMPS[$temp]) ? $temp : 'warm';
        $stage = $cur ? (int) $cur['stage_id'] : Leads::firstOpenStageId();
        $goal = mb_substr(input('goal'), 0, 160);
        $notes = mb_substr(input('notes'), 0, 1000);

        return [[
            'name' => $name, 'phone' => $phone !== '' ? mb_substr($phone, 0, 30) : null, 'email' => $email !== '' ? $email : null,
            'instagram' => $ig !== '' ? $ig : null, 'sport_id' => $cur['sport_id'] ?? null, 'goal' => $goal !== '' ? $goal : null, 'plan_id' => $cur['plan_id'] ?? null,
            'source_id' => $sourceId, 'channel' => $cur['channel'] ?? null, 'referred_by' => $ref, 'responsible_id' => $cur['responsible_id'] ?? null,
            'temperature' => $temp, 'stage_id' => $stage, 'entered_on' => $entered, 'notes' => $notes !== '' ? $notes : null,
        ], $err];
    }

    // ------------------------------------------------------------------ ficha

    public function show(int $id): void
    {
        $lead = Leads::find($id);
        if (!$lead) {
            flash('err', 'Lead não encontrado.');
            redirect('/admin/crm');
        }
        CrmReturn::remember($id);
        View::render('admin/crm/show', [
            'title' => $lead['name'],
            'lead' => $lead,
            'from' => CrmReturn::get($id),
            'events' => Leads::timeline($id),
            'stages' => Leads::stages(true, (int) $lead['stage_id']),
            'reasons' => Leads::lostReasons(),
            'openStages' => Leads::stages(true),
            'rec' => $lead['status'] === 'lost' ? Leads::recoveryState($lead) : null,
            'recDays' => Leads::recoveryDays(),
            'chase' => Leads::chaseOf($lead),
            'chasePlan' => !empty($lead['stage_chase']) && $lead['status'] === 'open' ? Leads::chasePlan($lead) : null,
            'chaseSug' => !empty($lead['stage_chase']) && $lead['status'] === 'open' ? Leads::chaseSuggestion($lead) : null,
            'conv' => $lead['status'] === 'won' ? LeadConversion::forLead($id) : null,
            'fu' => Leads::followUp($lead),
            'next' => Leads::nextInfo($lead['next_on']),
        ], 'admin');
    }

    private function open(int $id): array
    {
        $lead = Leads::find($id);
        if (!$lead) {
            flash('err', 'Lead não encontrado.');
            redirect('/admin/crm');
        }
        return $lead;
    }

    /** Registrar um contato (e, se quiser, agendar o próximo retorno e mudar a etapa). Em Proposta/Negociação cada contato soma 1 no contador de cobranças. */
    public function contact(int $id): void
    {
        $lead = $this->open($id);
        $back = '/admin/crm/' . $id;
        $err = [];

        $date = input('happened_date', today());
        $time = input('happened_time', date('H:i'));
        if ($date === '') {
            $date = today();
        }
        if ($time === '') {
            $time = date('H:i');
        }
        if (!self::validDate($date) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            $err[] = 'Data ou hora do contato inválida.';
            $at = now();
        } else {
            $at = $date . ' ' . $time . ':00';
            if ($at > date('Y-m-d H:i:s', strtotime('+5 minutes'))) {
                $err[] = 'O contato não pode estar no futuro. Para marcar um retorno, use "Próximo retorno".';
            }
        }
        $summary = input('summary');
        if (mb_strlen($summary) < 3) {
            $err[] = 'Escreva um resumo do contato (o que foi falado ou combinado).';
        }
        $result = input('result');
        $result = isset(Leads::RESULTS[$result]) ? $result : null;
        $stage = (int) ($_POST['stage_id'] ?? 0);

        if ($lead['status'] === 'won') {
            flash('err', 'Este lead já virou paciente: o acompanhamento agora é feito na ficha do paciente.');
            redirect($back);
        }
        if ($lead['status'] === 'lost') {
            // lead perdido: quem está no quadro Perdidos usa o formulário "Consegui falar?" (perdido-contato). Este formulário livre serve a quem
            // está na Base ou como "Não contatar" (e a quem chegou aqui por um endereço antigo): o contato fica na linha do tempo e nada mais muda.
            if ($err) {
                $this->fail($err, $back);
            }
            Leads::logRecoveryAttempt($lead, [
                'happened_at' => $at, 'result' => $result, 'summary' => $summary,
            ], 'cadence', (int) Auth::id());
            Audit::log((int) Auth::id(), 'lead_contact', 'lead', $id, $lead['name'] . ' (perdido)');
            $fresh = Leads::find($id);
            flash('ok', 'Contato registrado' . ($fresh && $fresh['status'] === 'lost' && !empty($fresh['next_on']) && ($fresh['recovery_status'] ?? '') !== 'done' ? '. Próximo contato em ' . fmt_date($fresh['next_on']) . '.' : '.'));
            redirect(CrmReturn::consume($id, $back));
        }

        // Próximo retorno: uma data, ou "em N dias". Lead "Não contatar" não recebe novo retorno.
        $nextOn = null;
        $nextType = input('next_type');
        $nextType = isset(Leads::ACTIONS[$nextType]) ? $nextType : 'followup';
        if ((int) $lead['do_not_contact'] === 0) {
            $nextOn = $this->readNextDate($err);
        }

        // Atualização 24: na etapa com cobranças (Proposta enviada/Negociação) o Resultado é obrigatório e define a conta.
        // Só vale para o contato que MANTÉM o lead na etapa; quem sai da etapa com este contato não precisa.
        $chaseContact = !empty($lead['stage_chase']) && ($stage <= 0 || $stage === (int) $lead['stage_id']);
        if ($chaseContact) {
            if ($result === null) {
                $err[] = 'Em ' . $lead['stage_name'] . ' o Resultado do contato é obrigatório: escolha o que aconteceu (Sem resposta, Conversamos, Enviei informações, Pediu para retornar depois ou Sem interesse agora).';
            } elseif (in_array($result, ['talked', 'asked_later'], true) && $nextOn === null && (int) $lead['do_not_contact'] === 0 && !$err) {
                $err[] = 'O lead respondeu: combine a data do retorno com ele e preencha o "Próximo retorno" (data ou número de dias). Sem isso o contato não é salvo.';
            }
        }

        if ($err) {
            $this->fail($err, $back);
        }
        Leads::logContact($lead, [
            'happened_at' => $at, 'channel' => null, 'result' => $result, 'summary' => $summary,
            'notes' => null, 'stage_id' => $stage,
            'next_on' => $nextOn, 'next_type' => $nextType, 'next_responsible_id' => null,
        ], (int) Auth::id());
        Audit::log((int) Auth::id(), 'lead_contact', 'lead', $id, $lead['name']);
        $msg = 'Contato registrado' . ($nextOn ? '. Próximo retorno em ' . fmt_date($nextOn) . '.' : '. Atenção: este lead está sem próximo retorno agendado.');
        if ($chaseContact) {
            $fresh = Leads::find($id);
            $ch = $fresh ? Leads::chaseOf($fresh) : null;
            if ($result === 'no_answer' && $ch) {
                $msg .= ' ' . $ch['text'] . '.' . ($ch['due'] ? ' Hora de decidir: Ganhou ou Perdeu.' : '');
            } elseif (in_array($result, ['talked', 'asked_later'], true)) {
                $msg .= ' A conta de cobranças voltou a zero.';
            } elseif ($result === 'not_interested') {
                $msg .= ' O lead disse que não tem interesse agora: se for isso, marque como Perdeu (o botão está no alto da ficha).';
            }
        }
        flash('ok', $msg);
        // Atualização 25.4: volta para a tela de onde veio (Funil, Follow-up, Lista...). Só "Sem interesse agora" fica na ficha,
        // porque a faixa "Marcar como Perdeu" aparece lá.
        redirect($chaseContact && $result === 'not_interested' ? $back : CrmReturn::consume($id, $back));
    }

    /** Agendar (ou remover) o próximo retorno sem registrar contato. */
    public function schedule(int $id): void
    {
        $lead = $this->open($id);
        $back = '/admin/crm/' . $id . '#retorno';
        if (!in_array($lead['status'], ['open', 'lost'], true)) {
            flash('err', 'Este lead já virou paciente: não há mais retorno a agendar.');
            redirect('/admin/crm/' . $id);
        }
        $note = mb_substr(input('note'), 0, 600) ?: null;
        if (!empty($_POST['clear'])) {
            if ($lead['next_on'] === null) {
                flash('err', 'Este lead já está sem retorno programado.');
                redirect($back);
            }
            Leads::schedule($lead, null, 'followup', null, $note, (int) Auth::id());
            Audit::log((int) Auth::id(), 'lead_schedule', 'lead', $id, $lead['name'] . ' (retorno removido)');
            flash('ok', 'Retorno removido. Atenção: este lead está sem retorno programado.');
            redirect($back);
        }
        if ((int) $lead['do_not_contact'] === 1) {
            flash('err', 'Este lead está como "Não contatar": não dá para agendar retorno. Libere o contato antes.');
            redirect($back);
        }
        $err = [];
        $nextOn = $this->readNextDate($err);
        if (!$err && $nextOn === null) {
            // dias e data em branco: mantém o retorno que já existe e só troca a ação ou quem faz a tarefa
            if ($lead['next_on'] !== null) {
                $nextOn = (string) $lead['next_on'];
            } else {
                $err[] = 'Informe em quantos dias ou escolha a data do retorno.';
            }
        }
        $type = input('next_type');
        $type = isset(Leads::ACTIONS[$type]) ? $type : 'followup';
        if ($err) {
            $this->fail($err, $back);
        }
        Leads::schedule($lead, $nextOn, $type, null, $note, (int) Auth::id());
        Audit::log((int) Auth::id(), 'lead_schedule', 'lead', $id, $lead['name'] . ' -> ' . $nextOn);
        flash('ok', 'Retorno agendado para ' . fmt_date($nextOn) . '.');
        redirect(CrmReturn::consume($id, $back));
    }

    /**
     * Muda a etapa de um lead em aberto. Serve a ficha (formulário), o cartão do Funil (seletor "Mover para…") e o arrastar e soltar (fetch).
     *  - stage_id numérico: etapa em andamento do funil (a mudança vai para a linha do tempo e para a auditoria).
     *  - stage_id "won" / "lost": não move nada; leva ao fluxo próprio ("Converter em paciente" ou "Marcar como perdido").
     * Com o cabeçalho de fetch (is_ajax) a resposta é JSON; sem ele, aviso + volta para a tela de origem.
     */
    public function stage(int $id): void
    {
        $ajax = is_ajax();
        $lead = Leads::find($id);
        if (!$lead) {
            if ($ajax) {
                json_out(['ok' => false, 'error' => 'Lead não encontrado.'], 404);
            }
            flash('err', 'Lead não encontrado.');
            redirect('/admin/crm');
        }
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/crm/' . $id);
        if (!str_starts_with($back, '/admin/crm')) {
            $back = '/admin/crm/' . $id;
        }
        $fail = function (string $msg) use ($ajax, $back): void {
            if ($ajax) {
                json_out(['ok' => false, 'error' => $msg], 422);
            }
            flash('err', $msg);
            redirect($back);
        };
        if ($lead['status'] !== 'open') {
            $fail('Só dá para mudar a etapa de leads em aberto.');
        }
        $to = trim((string) ($_POST['stage_id'] ?? ''));
        if ($to === 'won' || $to === 'lost') {
            $next = $to === 'won' ? '/admin/crm/' . $id . '/converter' : '/admin/crm/' . $id . '?perder=1#perder';
            if ($ajax) {
                json_out(['ok' => true, 'redirect' => url($next)]);
            }
            redirect($next);
        }
        $stageId = ctype_digit($to) ? (int) $to : 0;
        if ($stageId > 0 && $stageId === (int) $lead['stage_id']) {
            $fail('O lead já está nessa etapa.');
        }
        if (!Leads::moveStage($lead, $stageId, (int) Auth::id())) {
            $final = $stageId > 0 && (int) DB::val("SELECT COUNT(*) FROM lead_stages WHERE id = ? AND kind <> 'open'", [$stageId]) > 0;
            $fail($final ? 'Ganhou e Perdeu têm fluxo próprio: use "Converter em paciente" ou "Marcar como perdido".' : 'Escolha uma etapa válida do funil.');
        }
        Audit::log((int) Auth::id(), 'lead_stage', 'lead', $id, $lead['name']);
        $stageName = Leads::stageName($stageId);
        $fresh = Leads::find($id);
        $tip = '';
        if ($fresh && !empty($fresh['stage_chase'])) {
            // Atualização 24: ao entrar numa etapa com cobranças, o sistema sugere a data da 1ª cobrança (só sugere: nada é agendado sozinho)
            $sg = Leads::chaseSuggestion($fresh);
            if ($sg) {
                $tip = ' Sugestão: cobrar o retorno em ' . $sg['days'] . ($sg['days'] === 1 ? ' dia' : ' dias') . ' (' . fmt_date($sg['date']) . ') pela ficha, em "Agendar follow-up".';
            }
        }
        if ($ajax) {
            json_out(['ok' => true, 'stage' => $stageName, 'message' => first_name($lead['name']) . ' foi para ' . $stageName . '.' . $tip, 'chase' => $fresh ? Leads::chaseOf($fresh) : null]);
        }
        flash('ok', 'Etapa atualizada.' . $tip);
        redirect($back);
    }

    public function temperature(int $id): void
    {
        $lead = $this->open($id);
        if (Leads::setTemperature($lead, input('temperature'), (int) Auth::id())) {
            Audit::log((int) Auth::id(), 'lead_temperature', 'lead', $id, $lead['name']);
            flash('ok', 'Temperatura atualizada.');
        }
        redirect('/admin/crm/' . $id);
    }

    public function doNotContact(int $id): void
    {
        $lead = $this->open($id);
        $on = !empty($_POST['on']);
        Leads::setDoNotContact($lead, $on, (int) Auth::id());
        Audit::log((int) Auth::id(), 'lead_dnc', 'lead', $id, $lead['name'] . ($on ? ' (não contatar)' : ' (liberado)'));
        flash('ok', $on ? 'Marcado como "Não contatar". O retorno agendado foi cancelado.' : 'Contato liberado novamente.');
        redirect('/admin/crm/' . $id);
    }

    /** Exclusão definitiva do lead e da linha do tempo dele (pedido de exclusão pela LGPD). */
    public function destroy(int $id): void
    {
        $lead = $this->open($id);
        if (empty($_POST['confirm'])) {
            flash('err', 'Marque a caixinha para confirmar a exclusão.');
            redirect('/admin/crm/' . $id);
        }
        DB::run('DELETE FROM leads WHERE id = ?', [$id]);
        Audit::log((int) Auth::id(), 'lead_delete', 'lead', $id, $lead['name']);
        flash('ok', 'Lead excluído, com toda a linha do tempo.');
        redirect('/admin/crm');
    }

    // ------------------------------------------------------------------ configurar origens e etapas

    public function config(): void
    {
        View::render('admin/crm/config', [
            'title' => 'Configurar', 'sources' => Leads::allSources(), 'stages' => Leads::allStages(),
            'reasons' => Leads::allLostReasons(), 'recDays' => Leads::recoveryDays(),
            'minDays' => Leads::MIN_RECOVERY_DAYS, 'chaseMax' => Leads::chaseMax(), 'chaseSteps' => Leads::chaseSteps(), 'chaseDays' => Leads::chaseDays(),
            'homeView' => Leads::homeView(),
        ], 'admin');
    }

    public function addSource(): void
    {
        $name = input('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $this->fail(['Informe o nome da origem (2 a 60 letras).'], '/admin/crm/configurar');
        }
        if (DB::val('SELECT id FROM lead_sources WHERE LOWER(name) = ?', [mb_strtolower($name)])) {
            $this->fail(['Já existe uma origem com esse nome.'], '/admin/crm/configurar');
        }
        $next = (int) DB::val('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM lead_sources');
        $id = DB::insert("INSERT INTO lead_sources (name, kind, sort_order, active) VALUES (?, 'other', ?, 1)", [$name, $next]);
        Audit::log((int) Auth::id(), 'lead_source', 'lead_source', $id, 'nova: ' . $name);
        flash('ok', 'Origem criada.');
        redirect('/admin/crm/configurar');
    }

    public function saveSource(int $id): void
    {
        $row = DB::one('SELECT * FROM lead_sources WHERE id = ?', [$id]);
        if (!$row) {
            redirect('/admin/crm/configurar');
        }
        $name = input('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $this->fail(['Informe o nome da origem (2 a 60 letras).'], '/admin/crm/configurar');
        }
        if (DB::val('SELECT id FROM lead_sources WHERE LOWER(name) = ? AND id <> ?', [mb_strtolower($name), $id])) {
            $this->fail(['Já existe uma origem com esse nome.'], '/admin/crm/configurar');
        }
        $active = empty($_POST['active']) ? 0 : 1;
        DB::run('UPDATE lead_sources SET name = ?, active = ? WHERE id = ?', [$name, $active, $id]);
        Audit::log((int) Auth::id(), 'lead_source', 'lead_source', $id, $row['name'] . ' -> ' . $name . ($active ? '' : ' (desativada)'));
        flash('ok', 'Origem salva.');
        redirect('/admin/crm/configurar');
    }

    public function addStage(): void
    {
        $name = input('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $this->fail(['Informe o nome da etapa (2 a 60 letras).'], '/admin/crm/configurar');
        }
        if (DB::val('SELECT id FROM lead_stages WHERE LOWER(name) = ?', [mb_strtolower($name)])) {
            $this->fail(['Já existe uma etapa com esse nome.'], '/admin/crm/configurar');
        }
        // Entra antes de "Ganhou" e "Perdeu": as etapas finais continuam no fim do funil
        $last = (int) DB::val("SELECT COALESCE(MAX(sort_order), 0) FROM lead_stages WHERE kind = 'open'");
        DB::tx(function () use ($name, $last) {
            DB::run("UPDATE lead_stages SET sort_order = sort_order + 1 WHERE kind <> 'open' AND sort_order > ?", [$last]);
            $id = DB::insert("INSERT INTO lead_stages (name, kind, sort_order, active) VALUES (?, 'open', ?, 1)", [$name, $last + 1]);
            Audit::log((int) Auth::id(), 'lead_stage_cfg', 'lead_stage', $id, 'nova: ' . $name);
        });
        flash('ok', 'Etapa criada, antes de "Ganhou".');
        redirect('/admin/crm/configurar');
    }

    public function saveStage(int $id): void
    {
        $row = DB::one('SELECT * FROM lead_stages WHERE id = ?', [$id]);
        if (!$row) {
            redirect('/admin/crm/configurar');
        }
        $name = input('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $this->fail(['Informe o nome da etapa (2 a 60 letras).'], '/admin/crm/configurar');
        }
        if (DB::val('SELECT id FROM lead_stages WHERE LOWER(name) = ? AND id <> ?', [mb_strtolower($name), $id])) {
            $this->fail(['Já existe uma etapa com esse nome.'], '/admin/crm/configurar');
        }
        $active = empty($_POST['active']) ? 0 : 1;
        if ($row['kind'] !== 'open') {
            $active = 1; // Ganhou e Perdeu são fixas
        }
        if (!$active && (int) DB::val("SELECT COUNT(*) FROM leads WHERE stage_id = ? AND status = 'open'", [$id]) > 0) {
            $this->fail(['Há leads nesta etapa. Mova-os para outra etapa antes de desativar.'], '/admin/crm/configurar');
        }
        $order = (int) ($_POST['sort_order'] ?? $row['sort_order']);
        if ($row['kind'] === 'open') {
            // as etapas em andamento ficam sempre antes de Ganhou e Perdeu
            $maxOpen = (int) DB::val("SELECT MIN(sort_order) FROM lead_stages WHERE kind <> 'open'") - 1;
            $order = max(1, min(max(1, $maxOpen), $order));
        } else {
            $order = (int) $row['sort_order'];
        }
        // "conta cobranças": a etapa mostra o contador "Cobranças: N de M" nos leads (Atualização 16). A coluna potential não é mais usada na tela.
        $chase = $row['kind'] === 'open' && !empty($_POST['chase']) ? 1 : 0;
        DB::run('UPDATE lead_stages SET name = ?, active = ?, sort_order = ?, chase = ? WHERE id = ?', [$name, $active, $order, $chase, $id]);
        Audit::log((int) Auth::id(), 'lead_stage_cfg', 'lead_stage', $id, $row['name'] . ' -> ' . $name . ($active ? '' : ' (desativada)'));
        flash('ok', 'Etapa salva.');
        redirect('/admin/crm/configurar');
    }

    // ------------------------------------------------------------------ motivos de perda e cadência da reativação (09.2)

    public function addReason(): void
    {
        $name = input('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $this->fail(['Informe o motivo de perda (2 a 80 letras).'], '/admin/crm/configurar');
        }
        if (DB::val('SELECT id FROM lead_lost_reasons WHERE LOWER(name) = ?', [mb_strtolower($name)])) {
            $this->fail(['Já existe um motivo com esse nome.'], '/admin/crm/configurar');
        }
        $next = (int) DB::val('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM lead_lost_reasons');
        $id = DB::insert('INSERT INTO lead_lost_reasons (name, sort_order, active) VALUES (?, ?, 1)', [$name, $next]);
        Audit::log((int) Auth::id(), 'lead_reason', 'lead_reason', $id, 'novo: ' . $name);
        flash('ok', 'Motivo de perda criado.');
        redirect('/admin/crm/configurar');
    }

    public function saveReason(int $id): void
    {
        $row = DB::one('SELECT * FROM lead_lost_reasons WHERE id = ?', [$id]);
        if (!$row) {
            redirect('/admin/crm/configurar');
        }
        $name = input('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $this->fail(['Informe o motivo de perda (2 a 80 letras).'], '/admin/crm/configurar');
        }
        if (DB::val('SELECT id FROM lead_lost_reasons WHERE LOWER(name) = ? AND id <> ?', [mb_strtolower($name), $id])) {
            $this->fail(['Já existe um motivo com esse nome.'], '/admin/crm/configurar');
        }
        $active = empty($_POST['active']) ? 0 : 1;
        if (!$active && (int) DB::val('SELECT COUNT(*) FROM lead_lost_reasons WHERE active = 1 AND id <> ?', [$id]) === 0) {
            $this->fail(['Precisa sobrar pelo menos um motivo de perda ativo.'], '/admin/crm/configurar');
        }
        DB::run('UPDATE lead_lost_reasons SET name = ?, active = ? WHERE id = ?', [$name, $active, $id]);
        Audit::log((int) Auth::id(), 'lead_reason', 'lead_reason', $id, $row['name'] . ' -> ' . $name . ($active ? '' : ' (desativado)'));
        flash('ok', 'Motivo salvo.');
        redirect('/admin/crm/configurar');
    }

    /** Tela que abre quando se clica em "Funil" no menu (CRM): por etapa (padrão), Follow-up ou Lista. É só uma preferência de abertura; as três continuam no botão "Ver como". */
    public function saveView(): void
    {
        $v = input('view');
        if (!isset(Leads::HOME_VIEWS[$v])) {
            $this->fail(['Escolha Funil, Follow-up ou Lista.'], '/admin/crm/configurar');
        }
        Settings::set('crm_default_view', $v);
        $names = ['list' => 'a Lista', 'follow' => 'o Follow-up', 'board' => 'o Funil por etapa'];
        Audit::log((int) Auth::id(), 'lead_view', 'setting', null, ucfirst(substr($names[$v], 2)));
        flash('ok', 'Pronto: o item "Funil" do menu agora abre ' . $names[$v] . '.');
        redirect('/admin/crm/configurar');
    }

    /**
     * Quadro Perdidos (Atualização 18): de 1 a 5 prazos em dias (de 15 a 365). Cada prazo é uma coluna; o contato seguinte vence na diferença
     * entre este prazo e o anterior, contada do último contato feito. Depois do último, os contatos terminam (o lead segue na Base para conversão).
     */
    public function saveCadence(): void
    {
        $raw = input('days');
        $parts = preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $min = Leads::MIN_RECOVERY_DAYS;
        $days = [];
        foreach ($parts as $p) {
            if (!ctype_digit($p) || (int) $p < $min || (int) $p > 365) {
                $this->fail(['Perdidos: use números de ' . $min . ' a 365, separados por vírgula (ex.: 15, 30, 45, 60, 75). O primeiro contato só pode acontecer a partir de ' . $min . ' dias.'], '/admin/crm/configurar');
            }
            $days[] = (int) $p;
        }
        $days = array_values(array_unique($days));
        sort($days);
        if (!$days || count($days) > 5) {
            $this->fail(['Perdidos: informe de 1 a 5 prazos (ex.: 15, 30, 45, 60, 75).'], '/admin/crm/configurar');
        }
        Settings::set('lead_recovery_days', implode(',', $days));
        Audit::log((int) Auth::id(), 'lead_cadence', 'setting', null, implode(', ', $days) . ' dias, depois os contatos terminam');
        flash('ok', 'Perdidos salvo: contatos aos ' . implode(', ', $days) . ' dias; depois disso os contatos terminam e o lead segue na Base para conversão. Vale para os próximos contatos; os já agendados continuam nas datas marcadas.');
        redirect('/admin/crm/configurar');
    }

    /** Regras das cobranças na etapa com contador (Proposta enviada/Negociação): limite de "Sem resposta", prazos sugeridos e dias até "hora de decidir". */
    public function saveChase(): void
    {
        $v = trim(input('chase_max'));
        if (!ctype_digit($v) || (int) $v < 1 || (int) $v > 10) {
            $this->fail(['Cobranças até decidir: use um número de 1 a 10 (padrão 3).'], '/admin/crm/configurar');
        }
        $steps = [];
        foreach (preg_split('/[\s,;]+/', input('chase_steps'), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $p) {
            if (!ctype_digit($p) || (int) $p < 1 || (int) $p > 90) {
                $this->fail(['Dias das cobranças: use números de 1 a 90, separados por vírgula (ex.: 1, 3, 7).'], '/admin/crm/configurar');
            }
            $steps[] = (int) $p;
        }
        $steps = array_values(array_unique($steps));
        sort($steps);
        if (!$steps || count($steps) > 5) {
            $this->fail(['Dias das cobranças: informe de 1 a 5 prazos (ex.: 1, 3, 7).'], '/admin/crm/configurar');
        }
        $days = trim(input('chase_days'));
        if (!ctype_digit($days) || (int) $days < 7 || (int) $days > 180) {
            $this->fail(['Dias na etapa até decidir: use um número de 7 a 180 (padrão 30).'], '/admin/crm/configurar');
        }
        Settings::set('lead_chase_max', (string) (int) $v);
        Settings::set('lead_chase_steps', implode(',', $steps));
        Settings::set('lead_chase_days', (string) (int) $days);
        Audit::log((int) Auth::id(), 'lead_chase', 'setting', null, (int) $v . ' sem resposta; cobranças aos ' . implode(', ', $steps) . ' dias; ' . (int) $days . ' dias na etapa');
        flash('ok', 'Pronto: o lead aparece destacado como "hora de decidir" depois de ' . (int) $v . ' "Sem resposta" ou de ' . (int) $days . ' dias na etapa. As cobranças são sugeridas aos ' . implode(', ', $steps) . ' dias.');
        redirect('/admin/crm/configurar');
    }
}
