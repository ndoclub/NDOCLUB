<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\DB;
use App\Core\View;
use App\Services\Audit;
use App\Services\Journey;
use App\Services\Plans;

/** Planos do acompanhamento (Trimestral, Semestral, Anual...) com valor em R$ (só o admin vê). */
final class PlanController
{
    public function index(): void
    {
        View::render('admin/plans/index', [
            'title' => 'Planos',
            'plans' => \App\Services\Plans::withCounts(),
        ], 'admin');
    }

    public function form(?int $id = null): void
    {
        $plan = $id ? DB::one('SELECT * FROM plans WHERE id = ?', [$id]) : null;
        if ($id && !$plan) {
            flash('err', 'Plano não encontrado.');
            redirect('/admin/planos');
        }
        View::render('admin/plans/form', ['title' => $plan ? 'Editar plano' : 'Novo plano', 'plan' => $plan], 'admin');
    }

    public function store(): void
    {
        $d = $this->validated('/admin/planos/novo');
        $id = DB::insert(
            'INSERT INTO plans (name, duration_days, price, consultations_included, journey_type, with_training, active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['name'], $d['days'], $d['price'], $d['consults'], $d['jtype'], $d['training'], $d['active'], now()]
        );
        Audit::log((int) Auth::id(), 'plan_create', 'plan', $id, $d['name'] . ' (' . $d['days'] . ' dias)');
        flash('ok', 'Plano criado.');
        redirect('/admin/planos');
    }

    public function update(int $id): void
    {
        $plan = DB::one('SELECT * FROM plans WHERE id = ?', [$id]);
        if (!$plan) {
            redirect('/admin/planos');
        }
        $d = $this->validated('/admin/planos/' . $id);
        // Reajuste seguro: quem já está no plano mantém o valor antigo até a próxima renovação
        $oldPrice = $plan['price'] === null ? null : (float) $plan['price'];
        $kept = Plans::protectOnPriceChange($id, $oldPrice, $d['price']);
        DB::run(
            'UPDATE plans SET name = ?, duration_days = ?, price = ?, consultations_included = ?, journey_type = ?, with_training = ?, active = ? WHERE id = ?',
            [$d['name'], $d['days'], $d['price'], $d['consults'], $d['jtype'], $d['training'], $d['active'], $id]
        );
        Journey::sync(true); // duração, consultas ou tipo de jornada mudaram: acerta as datas das tarefas
        $old = $plan['price'] === null ? 'sem valor' : money((float) $plan['price']);
        $new = $d['price'] === null ? 'sem valor' : money($d['price']);
        Audit::log((int) Auth::id(), 'plan_update', 'plan', $id, $d['name'] . ': ' . $old . ' -> ' . $new . ($kept ? ' (' . $kept . ' paciente(s) mantêm o valor antigo até renovar)' : ''));
        if ($kept > 0) {
            flash('ok', 'Plano salvo. ' . $kept . ($kept === 1 ? ' paciente ativo mantém' : ' pacientes ativos mantêm') . ' o valor anterior (' . $old . ') até a próxima renovação; depois passam para ' . $new . '.');
        } else {
            flash('ok', 'Plano salvo.');
        }
        redirect('/admin/planos');
    }

    private function validated(string $back): array
    {
        $name = input('name');
        $days = (int) ($_POST['duration_days'] ?? 0);
        $price = parse_money((string) ($_POST['price'] ?? ''));
        $consRaw = trim((string) ($_POST['consultations_included'] ?? ''));
        $consults = $consRaw === '' ? null : (ctype_digit($consRaw) ? (int) $consRaw : false);

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $errors[] = 'Informe o nome do plano (até 60 letras).';
        }
        if ($days < 7 || $days > 1100) {
            $errors[] = 'A duração precisa estar entre 7 e 1100 dias.';
        }
        if ($price === false) {
            $errors[] = 'Valor inválido. Use números, por exemplo 450 ou 450,00.';
        }
        if ($consults === false || ($consults !== null && $consults > 60)) {
            $errors[] = 'Consultas incluídas: use um número de 0 a 60 (ou deixe em branco se ainda não definiu).';
        }
        if ($errors) {
            keep_old();
            foreach ($errors as $e) {
                flash('err', $e);
            }
            redirect($back);
        }
        $jtype = Journey::typeOf((string) ($_POST['journey_type'] ?? 'premium'));
        $training = empty($_POST['with_training']) ? 0 : 1;
        if ($jtype === 'treino_avulso') {
            // Treino avulso (Atualização 25): o produto é o treino, sem consultas. O valor, a duração e o nome continuam editáveis.
            $training = 1;
            $consults = 0;
        }
        return ['name' => $name, 'days' => $days, 'price' => $price, 'consults' => $consults, 'jtype' => $jtype, 'training' => $training, 'active' => empty($_POST['active']) ? 0 : 1];
    }
}
