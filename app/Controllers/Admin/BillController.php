<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Upload;
use App\Core\View;
use App\Services\Audit;
use App\Services\Bills;
use App\Services\Payments;

/**
 * Contas a pagar (Atualização 14). Só admin (regra 'payables'). O paciente nunca vê nada daqui.
 */
final class BillController
{
    private const BASE = '/admin/contas';

    /** Se o SQL da Atualização 14 ainda não foi importado, mostra o aviso (com o passo a passo) em vez de dar erro. */
    public function __construct()
    {
        if (!Bills::ready()) {
            View::render('admin/bills/missing', ['title' => 'Contas a pagar'], 'admin');
            exit;
        }
    }

    // ------------------------------------------------------------ Lista

    public function index(): void
    {
        $ym = Payments::normalizeMonth($_GET['m'] ?? null);
        $filter = (string) ($_GET['f'] ?? 'open');
        if (!in_array($filter, ['open', 'month', 'paid', 'canceled'], true)) {
            $filter = 'open';
        }
        $cat = (int) ($_GET['c'] ?? 0);
        $q = trim((string) ($_GET['q'] ?? ''));
        $first = $ym . '-01';
        $mn = month_name((int) date('n', strtotime($first)));
        $rows = Bills::list($ym, $filter, $cat, $q);
        View::render('admin/bills/index', [
            'title' => 'Contas a pagar',
            'ym' => $ym,
            'filter' => $filter,
            'cat' => $cat,
            'q' => $q,
            'monthLabel' => mb_strtoupper(mb_substr($mn, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($mn, 1, null, 'UTF-8') . ' de ' . date('Y', strtotime($first)),
            'prevYm' => date('Y-m', strtotime($first . ' -1 month')),
            'nextYm' => date('Y-m', strtotime($first . ' +1 month')),
            'isCurrent' => $ym === date('Y-m'),
            'summary' => Bills::summary($ym),
            'rows' => $rows,
            'groups' => $filter === 'open' ? Bills::groupOpen($rows) : null,
            'categories' => Bills::categories(true),
        ], 'admin');
    }

    // ------------------------------------------------------------ Criar e editar

    public function form(?int $id = null): void
    {
        $bill = null;
        if ($id) {
            $bill = Bills::find($id);
            if (!$bill) {
                flash('err', 'Conta não encontrada.');
                redirect(self::BASE);
            }
        }
        View::render('admin/bills/form', [
            'title' => $bill ? 'Editar conta' : 'Nova conta',
            'bill' => $bill,
            'categories' => Bills::categoryOptions($bill ? (int) $bill['category_id'] : null),
            'series' => $bill && $bill['series_id'] ? Bills::series((int) $bill['series_id']) : null,
        ], 'admin');
    }

    public function store(): void
    {
        [$err, $d] = Bills::validate($_POST);
        $repeat = !empty($_POST['repeat']);
        $months = null;
        if (!$err && $repeat) {
            $mRaw = trim((string) ($_POST['months'] ?? ''));
            if ($mRaw !== '') {
                if (!ctype_digit($mRaw) || (int) $mRaw < 2 || (int) $mRaw > Bills::MAX_MONTHS) {
                    $err = 'Por quantos meses a conta repete? Use um número de 2 a ' . Bills::MAX_MONTHS . ' (ou deixe em branco para repetir sem fim).';
                } else {
                    $months = (int) $mRaw;
                }
            }
        }
        if ($err) {
            keep_old();
            flash('err', $err);
            redirect(self::BASE . '/nova');
        }
        $adminId = (int) Auth::id();
        if ($repeat) {
            [$sid, $made] = Bills::createSeries($d, $months, $adminId);
            Bills::sync(true);
            Audit::log($adminId, 'bill_series_create', 'bill_series', $sid, $d['description'] . ' · ' . money($d['amount']) . ' · todo dia ' . (int) date('j', strtotime($d['due_on'])) . ($months ? ' · ' . $months . ' meses' : ' · sem fim'));
            flash('ok', 'Repetição criada. ' . ($made === 0 ? 'Nenhuma conta nova por enquanto (a primeira ainda está longe ou é muito antiga); elas aparecem sozinhas quando chegar a hora.' : ($made === 1 ? '1 conta criada agora' : $made . ' contas criadas agora') . '; as dos próximos meses aparecem sozinhas.'));
            redirect(self::BASE);
        }
        $id = Bills::create($d, $adminId);
        Audit::log($adminId, 'bill_create', 'bill', $id, $d['description'] . ' · ' . money($d['amount']) . ' · vence ' . date('d/m/Y', strtotime($d['due_on'])));
        flash('ok', 'Conta salva.');
        redirect(self::BASE);
    }

    public function update(int $id): void
    {
        $bill = Bills::find($id);
        if (!$bill) {
            flash('err', 'Conta não encontrada.');
            redirect(self::BASE);
        }
        [$err, $d] = Bills::validate($_POST, $bill);
        if (!$err) {
            $err = Bills::update($id, $d);
        }
        if ($err) {
            keep_old();
            flash('err', $err);
            redirect(self::BASE . '/' . $id);
        }
        Audit::log((int) Auth::id(), 'bill_update', 'bill', $id, $d['description'] . ' · ' . money($d['amount']));
        flash('ok', 'Conta atualizada.');
        redirect(self::BASE);
    }

    // ------------------------------------------------------------ Pagar, desfazer, cancelar, comprovante

    /** Lê o comprovante enviado (opcional). Retorna o nome do arquivo ou null (sem arquivo). Se o envio deu erro, já avisa e volta para a tela. */
    private function readProof(string $back): string|null
    {
        $file = $_FILES['proof'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $name = Upload::proof($file, $err);
        if ($err) {
            flash('err', $err);
            redirect($back);
        }
        return $name;
    }

    private function back(): string
    {
        return safe_back($_POST['back'] ?? null, self::BASE);
    }

    private function load(int $id, string $back): array
    {
        $b = Bills::find($id);
        if (!$b) {
            flash('err', 'Conta não encontrada.');
            redirect($back);
        }
        return $b;
    }

    /** "Paguei": data, valor pago (opcional) e comprovante (opcional). */
    public function pay(int $id): void
    {
        $back = $this->back();
        $b = $this->load($id, $back);
        $paidAmount = parse_money((string) ($_POST['paid_amount'] ?? ''));
        $proof = $this->readProof($back);
        $err = Bills::pay($id, trim((string) ($_POST['paid_on'] ?? '')) ?: null, $paidAmount, (int) Auth::id());
        if ($err) {
            if (is_string($proof)) {
                Upload::deleteProof($proof);
            }
            flash('err', $err);
            redirect($back);
        }
        if (is_string($proof)) {
            Bills::setProof($id, $proof);
        }
        $paid = $paidAmount ?? (float) $b['amount'];
        Audit::log((int) Auth::id(), 'bill_paid', 'bill', $id, $b['description'] . ' · ' . money($paid) . (is_string($proof) ? ' · com comprovante' : ''));
        flash('ok', '"' . $b['description'] . '" marcada como paga' . (is_string($proof) ? ', com o comprovante.' : '.'));
        redirect($back);
    }

    public function undo(int $id): void
    {
        $back = $this->back();
        $b = $this->load($id, $back);
        $err = Bills::undo($id);
        if ($err) {
            flash('err', $err);
            redirect($back);
        }
        Audit::log((int) Auth::id(), 'bill_unpaid', 'bill', $id, $b['description'] . ' voltou para em aberto');
        flash('ok', 'A conta voltou para "em aberto".');
        redirect($back);
    }

    public function cancel(int $id): void
    {
        $back = $this->back();
        $b = $this->load($id, $back);
        $err = Bills::cancel($id);
        if ($err) {
            flash('err', $err);
            redirect($back);
        }
        Audit::log((int) Auth::id(), 'bill_cancel', 'bill', $id, $b['description'] . ' cancelada');
        flash('ok', 'Conta cancelada. Ela não entra mais nas somas. Para voltar atrás, abra "Canceladas" e use "Reativar".');
        redirect($back);
    }

    public function reactivate(int $id): void
    {
        $back = $this->back();
        $b = $this->load($id, $back);
        $err = Bills::reactivate($id);
        if ($err) {
            flash('err', $err);
            redirect($back);
        }
        Audit::log((int) Auth::id(), 'bill_reactivate', 'bill', $id, $b['description'] . ' reativada');
        flash('ok', 'Conta reativada.');
        redirect($back);
    }

    public function attach(int $id): void
    {
        $back = $this->back();
        $b = $this->load($id, $back);
        $proof = $this->readProof($back);
        if (!is_string($proof)) {
            flash('err', 'Escolha a foto ou o PDF do comprovante.');
            redirect($back);
        }
        Bills::setProof($id, $proof);
        Audit::log((int) Auth::id(), 'bill_proof', 'bill', $id, $b['description']);
        flash('ok', 'Comprovante anexado.');
        redirect($back);
    }

    /** Abre o comprovante (só admin; o arquivo fica fora da área pública). */
    public function proof(int $id): void
    {
        $b = Bills::find($id);
        $file = $b['proof_file'] ?? null;
        if (!$file || !preg_match('/^[a-f0-9]{32}\.(jpg|pdf)$/', (string) $file)) {
            http_response_code(404);
            echo 'Comprovante não encontrado.';
            exit;
        }
        $path = Upload::dir('pdf') . '/' . $file;
        if (!is_file($path)) {
            http_response_code(404);
            echo 'Comprovante não encontrado.';
            exit;
        }
        $pdf = str_ends_with($file, '.pdf');
        session_write_close();
        header('Content-Type: ' . ($pdf ? 'application/pdf' : 'image/jpeg'));
        header('Content-Disposition: inline; filename="comprovante.' . ($pdf ? 'pdf' : 'jpg') . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    // ------------------------------------------------------------ Repetições mensais

    public function seriesIndex(): void
    {
        Bills::sync();
        View::render('admin/bills/series', ['title' => 'Contas que repetem', 'series' => Bills::allSeries(), 'edit' => null, 'categories' => []], 'admin');
    }

    public function seriesEdit(int $id): void
    {
        $s = Bills::series($id);
        if (!$s || (int) $s['active'] !== 1) {
            flash('err', $s ? 'Esta repetição está encerrada e não pode mais ser editada.' : 'Repetição não encontrada.');
            redirect(self::BASE . '/repeticoes');
        }
        View::render('admin/bills/series', [
            'title' => 'Editar repetição',
            'series' => Bills::allSeries(),
            'edit' => $s,
            'categories' => Bills::categoryOptions((int) $s['category_id']),
        ], 'admin');
    }

    public function seriesUpdate(int $id): void
    {
        $s = Bills::series($id);
        if (!$s) {
            flash('err', 'Repetição não encontrada.');
            redirect(self::BASE . '/repeticoes');
        }
        // O vencimento não é editado aqui: usa-se o da primeira conta, só para passar na validação
        $in = $_POST;
        $in['due_on'] = $s['start_on'];
        [$err, $d] = Bills::validate($in, ['category_id' => $s['category_id']]);
        if (!$err) {
            $err = Bills::updateSeries($id, $d);
        }
        if ($err) {
            keep_old();
            flash('err', $err);
            redirect(self::BASE . '/repeticoes/' . $id);
        }
        Audit::log((int) Auth::id(), 'bill_series_update', 'bill_series', $id, $d['description'] . ' · ' . money($d['amount']));
        flash('ok', 'Repetição atualizada. As contas em aberto que ainda vão vencer já ficaram com os dados novos.');
        redirect(self::BASE . '/repeticoes');
    }

    public function seriesEnd(int $id): void
    {
        $r = Bills::endSeries($id);
        if (!$r) {
            flash('err', 'Repetição não encontrada ou já encerrada.');
            redirect(self::BASE . '/repeticoes');
        }
        Audit::log((int) Auth::id(), 'bill_series_end', 'bill_series', $id, $r['description'] . ' · ' . $r['canceled'] . ' conta(s) futura(s) cancelada(s)');
        flash('ok', 'Repetição encerrada. ' . ($r['canceled'] > 0 ? $r['canceled'] . ($r['canceled'] === 1 ? ' conta futura foi cancelada.' : ' contas futuras foram canceladas.') : 'Nenhuma conta futura precisou ser cancelada.') . ' O que já venceu ou foi pago continua.');
        redirect(self::BASE . '/repeticoes');
    }

    // ------------------------------------------------------------ Categorias

    public function categories(): void
    {
        View::render('admin/bills/categories', ['title' => 'Categorias de despesa', 'categories' => Bills::categories(true)], 'admin');
    }

    public function categoryStore(): void
    {
        $err = Bills::createCategory(input('name'), !empty($_POST['restricted']), $newId);
        if ($err) {
            keep_old();
            flash('err', $err);
            redirect(self::BASE . '/categorias');
        }
        Audit::log((int) Auth::id(), 'expcat_create', 'expcat', (int) $newId, input('name') . (!empty($_POST['restricted']) ? ' (sensível)' : ''));
        flash('ok', 'Categoria criada.');
        redirect(self::BASE . '/categorias');
    }

    public function categoryUpdate(int $id): void
    {
        $err = Bills::updateCategory($id, input('name'), !empty($_POST['restricted']), !empty($_POST['active']));
        if ($err) {
            flash('err', $err);
            redirect(self::BASE . '/categorias');
        }
        Audit::log((int) Auth::id(), 'expcat_update', 'expcat', $id, input('name') . (!empty($_POST['restricted']) ? ' · sensível' : '') . (empty($_POST['active']) ? ' · inativa' : ''));
        flash('ok', 'Categoria salva.');
        redirect(self::BASE . '/categorias');
    }
}
