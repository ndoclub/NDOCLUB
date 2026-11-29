<?php
namespace App\Controllers\Admin;

use App\Controllers\Admin\PatientController;
use App\Core\Auth;
use App\Core\DB;
use App\Core\View;
use App\Services\Audit;
use App\Services\Journey;
use App\Services\Payments;
use App\Services\Settings;

/**
 * Jornada do paciente (Atualização 11: Renovação e Saída; Atualização 12: Entrada e troca de responsável;
 * Atualização 12.1: aprovação do Gabriel e "Adiar para…").
 * Atualização 13: Modo Babá de entrada, check-in quinzenal, contato da rotina, aniversário e escalonamento de quem não responde.
 * Página com 7 abas (Tarefas, Entrada, Modo Babá, Sem resposta, Aprovação, Renovações, Vencidos), ajustes e as ações da aba "Jornada" da ficha.
 * O sistema só lembra e registra: nunca manda mensagem.
 */
final class JourneyController
{
    public const ABAS = ['tarefas' => 'Tarefas', 'entrada' => 'Entrada', 'baba' => 'Modo Babá', 'semresposta' => 'Sem resposta', 'aprovacao' => 'Aprovação', 'renovacoes' => 'Renovações', 'vencidos' => 'Vencidos'];

    /** Filtro por tipo na aba Tarefas (Atualização 13): código da sigla => nome. */
    public const TIPOS = ['bb' => 'Modo Babá', 'ck' => 'Check-in', 'ct' => 'Contato da semana', 'ni' => 'Aniversário', 'es' => 'Sem resposta', 'at' => 'Treino dos atletas'];

    /** Mostra o resultado de uma ação (['ok' => ...] ou ['err' => ...]) como aviso. */
    private function say(array $r): void
    {
        if (isset($r['err'])) {
            flash('err', $r['err']);
        } else {
            flash('ok', $r['ok'] ?? 'Feito.');
        }
    }

    private function patientOr404(int $id): array
    {
        $p = DB::one("SELECT id, name FROM users WHERE id = ? AND role = 'patient'", [$id]);
        if (!$p) {
            flash('err', 'Paciente não encontrado.');
            redirect('/admin/pacientes');
        }
        return $p;
    }

    // ---------------------------------------------------------------- página

    public function index(): void
    {
        try {
            Journey::sync(false);
            $aba = is_string($_GET['aba'] ?? null) ? $_GET['aba'] : 'tarefas';
            if (!isset(self::ABAS[$aba])) {
                $aba = 'tarefas';
            }
            $who = is_string($_GET['r'] ?? null) ? trim($_GET['r']) : '';
            $byWho = Journey::pendingByWho();
            if ($who !== '' && $who !== '__none' && !isset($byWho[$who])) {
                $who = '';
            }
            $tasks = Journey::pending($who);
            // filtro por tipo (Modo Babá, Check-in, Contato da semana, Aniversário, Sem resposta)
            $tipo = is_string($_GET['t'] ?? null) && isset(self::TIPOS[$_GET['t']]) ? $_GET['t'] : '';
            $byTipo = [];
            foreach ($tasks as $row) {
                $k = \App\Services\JourneyCare::kind((string) $row['code']);
                if ($k !== null) {
                    $byTipo[$k] = ($byTipo[$k] ?? 0) + 1;
                }
            }
            if ($tipo !== '') {
                $tasks = array_values(array_filter($tasks, fn($row) => \App\Services\JourneyCare::kind((string) $row['code']) === $tipo));
            }
            $t = today();
            $week = Journey::addDays($t, 7);
            $groups = ['late' => [], 'today' => [], 'week' => [], 'later' => []];
            foreach ($tasks as $row) {
                $d = substr((string) $row['due_on'], 0, 10);
                $k = $d < $t ? 'late' : ($d === $t ? 'today' : ($d <= $week ? 'week' : 'later'));
                $groups[$k][] = $row;
            }
            $renewals = Journey::renewals();
            $expired = Journey::expired();
            $entries = Journey::entries();
            $approvals = Journey::approvals();
            $baba = Journey::babaList();
            $silent = Journey::silentList();
            View::render('admin/journey/index', [
                'title' => 'Jornada do paciente', 'aba' => $aba, 'who' => $who, 'byWho' => $byWho, 'groups' => $groups,
                'tipo' => $tipo, 'byTipo' => $byTipo, 'baba' => $baba, 'silent' => $silent, 'nBaba' => count($baba),
                'total' => count($tasks), 'renewals' => $renewals, 'expired' => $expired, 'entries' => $entries, 'approvals' => $approvals, 'cfg' => Journey::cfg(),
                'work' => Journey::workload(), 'team' => Journey::team(),
                'attn' => Journey::attention(), 'exitReasons' => Journey::EXIT_REASONS, 'back' => current_path(),
            ], 'admin');
        } catch (\PDOException $e) {
            View::render('admin/journey/missing', ['title' => 'Jornada do paciente'], 'admin');
        }
    }

    // ---------------------------------------------------------------- tarefas

    public function complete(int $id): void
    {
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/jornada');
        $r = Journey::complete($id, (int) Auth::id(), input('note'), input('reply'));
        $this->say($r);
        redirect($back);
    }

    public function reopen(int $id): void
    {
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/jornada');
        $r = Journey::reopen($id, (int) Auth::id());
        $this->say($r);
        redirect($back);
    }

    /** "O paciente respondeu" fora de um contato (escreveu por conta própria): encerra o silêncio e o escalonamento. */
    public function patientReplied(int $id): void
    {
        $this->patientOr404($id);
        $back = safe_back((string) ($_POST['back'] ?? ''), '');
        $r = Journey::patientReplied($id, (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_replied', 'user', $id, 'respondeu');
        }
        $this->say($r);
        redirect($back !== '' ? $back : PatientController::ficha($id, 'jornada', 'acompanhamento'));
    }

    // ---------------------------------------------------------------- prazos flexíveis e aprovação (Atualização 12.1)

    /** "Adiar para…": novo prazo de UMA tarefa (o prazo é sugestão; recesso, viagem e conversa com o paciente mudam a data). */
    public function postpone(int $id): void
    {
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/jornada');
        $r = Journey::postpone($id, input('on'), (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_postpone', 'journey_task', $id, input('on'));
        }
        $this->say($r);
        redirect($back);
    }

    /** Adia as tarefas marcadas (caixinhas) para o mesmo dia: ex.: todos os retornos do recesso. */
    public function postponeMany(): void
    {
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/jornada');
        $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : [];
        $r = Journey::postponeMany($ids, input('on'), (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_postpone', 'journey_task', null, ($r['n'] ?? 0) . ' tarefas -> ' . input('on'));
        }
        $this->say($r);
        redirect($back);
    }

    /** Gabriel aprova (plano, dieta, treino, dossiê ou valor da renovação): libera a etapa seguinte. */
    public function approve(int $id): void
    {
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/jornada?aba=aprovacao');
        $t = DB::one("SELECT code FROM journey_tasks WHERE id = ?", [$id]);
        if (!$t || !Journey::isApproval((string) $t['code'])) {
            flash('err', 'Pedido de aprovação não encontrado.');
            redirect($back);
        }
        $r = Journey::complete($id, (int) Auth::id(), input('note'));
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_approve', 'journey_task', $id, 'aprovado: ' . $t['code']);
        }
        $this->say($r);
        redirect($back);
    }

    /** Gabriel pede ajuste: a etapa montada volta para quem montou (ou o valor volta para a equipe), com o recado. */
    public function adjust(int $id): void
    {
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/jornada?aba=aprovacao');
        $r = Journey::requestAdjust($id, input('text'), (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_adjust', 'journey_task', $id, input('text'));
        }
        $this->say($r);
        redirect($back);
    }

    /** Proposta de valor da renovação: vai para o Gabriel aprovar antes de oferecer ao paciente (Atualização 12.2). */
    public function proposeValue(int $id): void
    {
        $this->patientOr404($id);
        $r = Journey::proposeValue($id, input('value'), input('by'), (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_value_propose', 'user', $id, input('value'));
        }
        $this->say($r);
        redirect(PatientController::ficha($id, 'jornada', 'valor-renovacao'));
    }

    /** Retira a proposta de valor. */
    public function withdrawValue(int $id): void
    {
        $this->patientOr404($id);
        $r = Journey::withdrawValue($id, (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_value_withdraw', 'user', $id, 'retirada');
        }
        $this->say($r);
        redirect(PatientController::ficha($id, 'jornada', 'valor-renovacao'));
    }

    // ---------------------------------------------------------------- troca de responsável (Atualização 12)

    /** Passa UMA tarefa para outra pessoa da equipe. */
    public function reassign(int $id): void
    {
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/jornada');
        $r = Journey::reassign($id, input('to'), (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_reassign', 'journey_task', $id, input('to'));
        }
        $this->say($r);
        redirect($back);
    }

    /** Passa as tarefas marcadas (caixinhas) para outra pessoa. */
    public function reassignMany(): void
    {
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/jornada');
        $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : [];
        $r = Journey::reassignMany($ids, input('to'), (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_reassign', 'journey_task', null, ($r['n'] ?? 0) . ' tarefas -> ' . input('to'));
        }
        $this->say($r);
        redirect($back);
    }

    /** "Passar as tarefas de X para Y" (folga, férias, saída de alguém). */
    public function passAll(): void
    {
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/jornada');
        $r = Journey::passAll(input('from'), input('to'), !empty($_POST['only_late']), (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_reassign', 'journey_task', null, ($r['n'] ?? 0) . ' tarefas de ' . input('from') . ' -> ' . input('to'));
        }
        $this->say($r);
        redirect($back);
    }

    /** Plantão da semana. */
    public function duty(): void
    {
        $back = safe_back((string) ($_POST['back'] ?? ''), '/admin/jornada');
        $r = Journey::setDuty(input('name'), (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'settings_update', 'settings', null, 'Plantão da Jornada: ' . input('name'));
        }
        $this->say($r);
        redirect($back);
    }

    // ---------------------------------------------------------------- Entrada (Atualização 12)

    /** Abre a Entrada de um paciente que ainda não tem (a ficha do paciente novo já abre sozinha). */
    public function openEntry(int $id): void
    {
        $p = $this->patientOr404($id);
        $r = Journey::openEntry($id, (int) Auth::id(), 'manual', input('first_consult_on'));
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_entry_open', 'user', $id, $p['name']);
        }
        $this->say($r);
        redirect(PatientController::ficha($id, 'jornada', 'entrada'));
    }

    /** Marca o dia da 1ª consulta ou do formulário recebido. Pode vir da ficha ou da própria tarefa na lista. */
    public function entryDate(int $id): void
    {
        $this->patientOr404($id);
        $back = safe_back((string) ($_POST['back'] ?? ''), '');
        $this->say(Journey::setEntryDate($id, input('kind'), input('on'), (int) Auth::id()));
        redirect($back !== '' ? $back : PatientController::ficha($id, 'jornada', 'entrada'));
    }

    /** "Marcar para…": dia da próxima consulta do paciente (1ª consulta, retorno ou última), a partir da ficha. */
    public function scheduleNext(int $id): void
    {
        $this->patientOr404($id);
        $back = safe_back((string) ($_POST['back'] ?? ''), '');
        $r = Journey::scheduleNext($id, input('on'), (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_schedule', 'user', $id, input('on'));
        }
        $this->say($r);
        redirect($back !== '' ? $back : PatientController::ficha($id, 'acompanhamento', 'consultas'));
    }

    // ---------------------------------------------------------------- ajustes

    public function settings(): void
    {
        View::render('admin/journey/settings', ['title' => 'Ajustes da Jornada', 'cfg' => Journey::cfg(), 'team' => Journey::team()], 'admin');
    }

    public function saveSettings(): void
    {
        $errors = [];
        $int = function (string $k, int $min, int $max, string $label) use (&$errors): int {
            $raw = trim((string) ($_POST[$k] ?? ''));
            if ($raw === '' || !ctype_digit($raw) || (int) $raw < $min || (int) $raw > $max) {
                $errors[] = $label . ': use um número de ' . $min . ' a ' . $max . '.';
                return 0;
            }
            return (int) $raw;
        };
        $start = input('start');
        if (!Payments::validDate($start)) {
            $errors[] = 'Início da Jornada: informe uma data válida.';
        }
        $window = $int('window', 15, 365, 'Janela da aba Renovações');
        $dDossie = $int('d_dossie', 0, 60, 'Dossiê pronto antes da última consulta');
        $dContato = $int('d_contato', 0, 90, 'Contato de renovação antes do prazo');
        $dPausa = $int('d_pausa', 1, 365, 'Recontato da pausa');
        $rMin = $int('raise_min', 0, 100, 'Reajuste mínimo de referência');
        $rMax = $int('raise_max', 0, 100, 'Reajuste máximo de referência');
        if (!$errors && $rMax < $rMin) {
            $errors[] = 'O reajuste máximo precisa ser maior ou igual ao mínimo.';
        }
        $cur = Journey::cfg();
        // campos da Atualização 12: se o formulário não trouxer o campo, mantém o valor atual
        $dEntry = array_key_exists('d_entry', $_POST) ? $int('d_entry', 0, 7, 'Prazo do grupo e do Welts') : $cur['d_entry'];
        $dAgenda = array_key_exists('d_agenda', $_POST) ? $int('d_agenda', 0, 14, 'Prazo sugerido para a 1ª consulta e o formulário') : $cur['d_agenda'];
        // "Deixar sem nome fixo": limpa o nome de quem faz o que é de assistente e estagiário (grupo, plano, dossiê, contatos, atletas e
        // o 7º dia). A aprovação, as consultas, o Suporte e o 14º dia (conversa direta) continuam como estão.
        $clearNames = isset($_POST['clear_names']);
        if ($clearNames) {
            foreach (['dossie', 'contato', 'grupo', 'plano', 'atleta', 'laranja'] as $k) {
                $_POST['who_' . $k] = '';
            }
        }
        // nome em branco vale (a tarefa aparece para a equipe toda); preenchido, precisa de pelo menos 2 letras
        $name = function (string $k, string $label) use (&$errors): string {
            $v = trim(mb_substr(input('who_' . $k), 0, 40));
            if ($v !== '' && mb_strlen($v) < 2) {
                $errors[] = 'Quem faz — ' . $label . ': escreva o nome (pelo menos 2 letras) ou deixe em branco para a equipe toda.';
            }
            return $v;
        };
        $whoNames = [];
        foreach (['atleta' => 'Treino dos atletas', 'laranja' => 'Sem resposta há 7 dias', 'vermelho' => 'Sem resposta há 14 dias'] as $k => $label) {
            $whoNames[$k] = array_key_exists('who_' . $k, $_POST) ? $name($k, $label) : $cur['who'][$k];
        }
        $ckRef = $cur['ck_ref'];
        if (array_key_exists('ck_ref', $_POST)) {
            $ckRef = input('ck_ref');
            if (!Payments::validDate($ckRef) || (int) (new \DateTimeImmutable($ckRef))->format('N') !== 6) {
                $errors[] = 'Sábado de referência do check-in: informe uma data que caia num sábado.';
            }
        }
        $who = [];
        foreach (['dossie' => 'Dossiê', 'ultima' => 'Última consulta', 'contato' => 'Contatos e agendamento', 'suporte' => 'Suporte',
                  'grupo' => 'Grupo e Welts', 'aprovar' => 'Quem aprova', 'consulta' => 'Consultas e liberação do plano', 'plano' => 'Plano e dieta', 'treino' => 'Montar o treino'] as $k => $label) {
            if (!array_key_exists('who_' . $k, $_POST) && isset($cur['who'][$k])) {
                $who[$k] = $cur['who'][$k];
                continue;
            }
            $v = $name($k, $label);
            if ($k === 'aprovar' && $v === '') {
                $errors[] = 'Quem aprova: informe o nome. O pedido de aprovação precisa de alguém.';
            }
            $who[$k] = $v;
        }
        if ($errors) {
            keep_old();
            foreach ($errors as $e) {
                flash('err', $e);
            }
            redirect('/admin/jornada/ajustes');
        }
        Settings::set('journey_start_on', $start);
        Settings::set('journey_window', (string) $window);
        Settings::set('journey_days_dossie', (string) $dDossie);
        Settings::set('journey_days_contact', (string) $dContato);
        Settings::set('journey_days_pause', (string) $dPausa);
        Settings::set('journey_raise_min', (string) $rMin);
        Settings::set('journey_raise_max', (string) $rMax);
        Settings::set('journey_who_dossie', $who['dossie']);
        Settings::set('journey_who_ultima', $who['ultima']);
        Settings::set('journey_who_contact', $who['contato']);
        Settings::set('journey_who_support', $who['suporte']);
        Settings::set('journey_who_group', $who['grupo']);
        Settings::set('journey_who_approve', $who['aprovar']);
        Settings::set('journey_who_consult', $who['consulta']);
        Settings::set('journey_who_plan', $who['plano']);
        Settings::set('journey_who_training', $who['treino']);
        // aprovações do Gabriel (12.2): interruptores; ao ligar um, o que já estava pronto não pede aprovação (vale daqui para frente)
        if (array_key_exists('apr_present', $_POST)) {
            $turnedOn = false;
            foreach (['treino', 'dossie', 'reajuste'] as $sw) {
                $on = isset($_POST['apr_' . $sw]);
                if ($on && empty($cur['apr'][$sw])) {
                    $turnedOn = true;
                }
                Settings::set('journey_apr_' . $sw, $on ? '1' : '0');
            }
            if ($turnedOn) {
                Settings::set('journey_apr_since', today());
            }
        }
        // acompanhamento depois da Entrada (13): interruptores; ao ligar um, só vale daqui para frente (não cria tarefa do passado)
        if (array_key_exists('care_present', $_POST)) {
            $turnedOn = false;
            foreach (['baba' => 'baba', 'routine' => 'routine', 'niver' => 'niver', 'esc' => 'esc'] as $sw => $key) {
                $on = isset($_POST['care_' . $sw]);
                if ($on && empty($cur['care'][$sw])) {
                    $turnedOn = true;
                }
                Settings::set('journey_' . $key . '_on', $on ? '1' : '0');
            }
            Settings::set('journey_athlete_on', isset($_POST['care_athlete']) ? '1' : '0');
            if (isset($_POST['care_athlete']) && empty($cur['athlete_on'])) {
                Settings::set('journey_athlete_since', today()); // o treino dos atletas só vale daqui para frente (sem mexer nos outros itens)
            }
            if ($turnedOn) {
                Settings::set('journey_care_since', today());
            }
            Settings::set('journey_who_athlete', $whoNames['atleta']);
            Settings::set('journey_who_orange', $whoNames['laranja']);
            Settings::set('journey_who_red', $whoNames['vermelho']);
            Settings::set('journey_checkin_ref', $ckRef);
        }
        Settings::set('journey_days_entry', (string) $dEntry);
        Settings::set('journey_days_schedule', (string) $dAgenda);
        Journey::sync(true); // prazos e responsáveis novos valem já para as tarefas abertas
        Audit::log((int) Auth::id(), 'settings_update', 'settings', null, 'Ajustes da Jornada');
        flash('ok', $clearNames ? 'Ajustes salvos. As tarefas de assistentes e estagiários ficaram sem nome fixo: aparecem para a equipe toda.' : 'Ajustes da Jornada salvos.');
        redirect('/admin/jornada/ajustes');
    }

    // ---------------------------------------------------------------- ações da ficha (aba Jornada)

    public function lastConsult(int $id): void
    {
        $this->patientOr404($id);
        $this->say(Journey::setLastConsult($id, input('last_consult_on'), (int) Auth::id()));
        redirect(PatientController::ficha($id, 'jornada', 'ultima-consulta'));
    }

    public function answer(int $id): void
    {
        $this->patientOr404($id);
        $r = Journey::recordAnswer($id, input('answer'), input('agreed_on'), input('next_consult_on'), (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_answer', 'user', $id, input('answer'));
        }
        $this->say($r);
        redirect(PatientController::ficha($id, 'jornada', 'resposta'));
    }

    public function inactivate(int $id): void
    {
        $p = $this->patientOr404($id);
        $r = Journey::inactivate($id, input('reason'), input('note'), (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_exit', 'user', $id, $p['name'] . ': ' . input('reason'));
        }
        $this->say($r);
        $back = safe_back((string) ($_POST['back'] ?? ''), '');
        redirect($back !== '' && isset($r['ok']) ? $back : PatientController::ficha($id, 'jornada', 'saida'));
    }

    public function reactivate(int $id): void
    {
        $p = $this->patientOr404($id);
        $r = Journey::reactivate($id, (int) Auth::id());
        if (isset($r['ok'])) {
            Audit::log((int) Auth::id(), 'journey_return', 'user', $id, $p['name']);
        }
        $this->say($r);
        redirect(PatientController::ficha($id, 'jornada', 'saida'));
    }

    public function note(int $id): void
    {
        $this->patientOr404($id);
        $this->say(Journey::addNote($id, input('text'), (int) Auth::id()));
        redirect(PatientController::ficha($id, 'jornada', 'linha-do-tempo'));
    }
}
