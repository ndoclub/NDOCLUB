<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\View;
use App\Services\Audit;
use App\Services\Payments;
use App\Services\AthleteWeeks;
use App\Services\Responsibles;

/**
 * Atletas (Atualização 15): envio semanal do treino e do plano de prova, com aprovação do Gabriel.
 * Só admin. O sistema só lembra e registra: nunca manda mensagem (a equipe envia pelo WhatsApp e marca "enviado").
 */
final class AthleteWeekController
{
    public const ABAS = ['afazer' => 'A fazer', 'aprovacao' => 'Aprovação', 'enviados' => 'Enviados', 'ajustes' => 'Ajustes'];
    private const BASE = '/admin/atletas';

    /** Se o SQL da Atualização 15 ainda não foi importado, mostra o passo a passo em vez de dar erro. */
    public function __construct()
    {
        if (!AthleteWeeks::ready()) {
            View::render('admin/athletes/missing', ['title' => 'Atletas'], 'admin');
            exit;
        }
    }

    public function index(): void
    {
        AthleteWeeks::sync(true); // quem acabou de virar atleta já aparece
        $aba = (string) ($_GET['aba'] ?? 'afazer');
        if (!isset(self::ABAS[$aba])) {
            $aba = 'afazer';
        }
        $todo = AthleteWeeks::todo();
        $approvals = AthleteWeeks::approvals();
        $cur = AthleteWeeks::weekStart();
        $ws = (string) ($_GET['w'] ?? $cur);
        if (!Payments::validDate($ws)) {
            $ws = $cur; // data inválida ou vazia: volta para a semana atual
        }
        $ws = AthleteWeeks::weekStart($ws);
        if ($ws > $cur) {
            $ws = $cur; // não existe semana do futuro
        }
        $filter = (string) ($_GET['s'] ?? 'all');
        if (!in_array($filter, ['all', 'sent', 'open', 'skipped'], true)) {
            $filter = 'all';
        }
        $data = [
            'title' => 'Atletas',
            'aba' => $aba,
            'todo' => $todo,
            'approvals' => $approvals,
            'approver' => AthleteWeeks::approver(),
            'team' => Responsibles::choices(),
            'back' => current_path(),
            'cur' => $cur,
            'ws' => $ws,
            'prevWs' => AthleteWeeks::addDays($ws, -7),
            'nextWs' => $ws < $cur ? AthleteWeeks::addDays($ws, 7) : null,
            'filter' => $filter,
        ];
        if ($aba === 'enviados') {
            $data['rows'] = AthleteWeeks::week($ws, $filter);
            $data['counts'] = AthleteWeeks::weekCounts($ws);
        }
        if ($aba === 'ajustes') {
            $data['on'] = AthleteWeeks::enabled();
            $data['aprTreino'] = AthleteWeeks::needsApproval('treino');
            $data['aprProva'] = AthleteWeeks::needsApproval('prova');
        }
        View::render('admin/athletes/index', $data, 'admin');
    }

    // ------------------------------------------------------------ ações

    private function back(string $fallbackAba = 'afazer'): string
    {
        return safe_back((string) ($_POST['back'] ?? ''), self::BASE . ($fallbackAba === 'afazer' ? '' : '?aba=' . $fallbackAba));
    }

    /** Mostra o aviso, registra na Auditoria e volta. */
    private function done(array $r, string $action, int $id): void
    {
        if (isset($r['err'])) {
            flash('err', $r['err']);
        } else {
            flash('ok', $r['ok'] ?? 'Feito.');
            Audit::log((int) Auth::id(), $action, 'user', (int) ($r['user_id'] ?? 0), (string) ($r['detail'] ?? ''));
        }
        redirect($this->back());
    }

    public function build(int $id): void
    {
        $this->done(AthleteWeeks::build($id, input('kind'), input('by'), input('note')), 'athlete_week_built', $id);
    }

    public function approve(int $id): void
    {
        $this->done(AthleteWeeks::approve($id, (int) Auth::id()), 'athlete_week_approved', $id);
    }

    public function adjust(int $id): void
    {
        $this->done(AthleteWeeks::requestAdjust($id, input('text')), 'athlete_week_adjust', $id);
    }

    public function send(int $id): void
    {
        $this->done(AthleteWeeks::send($id, input('on'), input('by')), 'athlete_week_sent', $id);
    }

    public function unsend(int $id): void
    {
        $this->done(AthleteWeeks::unsend($id), 'athlete_week_unsent', $id);
    }

    public function skip(int $id): void
    {
        $this->done(AthleteWeeks::skip($id, input('reason')), 'athlete_week_skipped', $id);
    }

    public function reopen(int $id): void
    {
        $this->done(AthleteWeeks::reopen($id), 'athlete_week_reopened', $id);
    }

    public function saveSettings(): void
    {
        AthleteWeeks::saveSettings(isset($_POST['on']), isset($_POST['apr_treino']), isset($_POST['apr_prova']));
        Audit::log((int) Auth::id(), 'athlete_week_settings', 'settings', 0, 'rotina ' . (isset($_POST['on']) ? 'ligada' : 'desligada') . '; aprovação do treino ' . (isset($_POST['apr_treino']) ? 'sim' : 'não') . ', do plano de prova ' . (isset($_POST['apr_prova']) ? 'sim' : 'não'));
        flash('ok', 'Ajustes dos Atletas salvos.');
        redirect(self::BASE . '?aba=ajustes');
    }
}
