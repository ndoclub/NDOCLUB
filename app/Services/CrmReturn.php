<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Atualização 25.4: voltar para a tela de onde a pessoa veio.
 *
 * Quem abre a ficha de um lead a partir do Funil, do Follow-up, da Lista, dos Perdidos ou da Base registra o contato ali mesmo.
 * Depois de salvar, a tela volta para a lista de onde veio (com os mesmos filtros), em vez de ficar na ficha.
 * O endereço de origem vem do cabeçalho Referer (a política é "same-origin": só chega de dentro do próprio sistema),
 * fica guardado na sessão junto com o número do lead e só aceita as telas da lista abaixo (nada de endereço de fora).
 */
final class CrmReturn
{
    /** Telas do CRM para onde se pode voltar => nome usado no link "Voltar para …". */
    public const SCREENS = [
        '/admin/crm'           => 'a Lista',
        '/admin/crm/quadro'    => 'o Funil',
        '/admin/crm/follow-up' => 'o Follow-up',
        '/admin/crm/perdidos'  => 'os Perdidos',
        '/admin/crm/base'      => 'a Base',
    ];

    /** Chamar ao abrir a ficha: guarda de onde a pessoa veio (ou limpa, se veio de outro lugar). */
    public static function remember(int $leadId): void
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $p = $ref !== '' ? parse_url($ref) : false;
        if (!is_array($p) || empty($p['path']) || ($host !== '' && isset($p['host']) && strcasecmp((string) $p['host'] . (isset($p['port']) ? ':' . $p['port'] : ''), $host) !== 0)) {
            unset($_SESSION['crm_from']);
            return;
        }
        $path = (string) $p['path'];
        if (BASE_PATH !== '' && str_starts_with($path, BASE_PATH)) {
            $path = substr($path, strlen(BASE_PATH));
        }
        $path = rtrim($path, '/') ?: '/';
        if (isset(self::SCREENS[$path])) {
            $to = $path . (!empty($p['query']) ? '?' . $p['query'] : '');
            if (!preg_match('/[\r\n\\\\]/', $to)) {
                $_SESSION['crm_from'] = ['id' => $leadId, 'to' => $to, 'at' => $path];
                return;
            }
        }
        // veio da própria ficha (depois de salvar algo e voltar para ela): mantém o que já estava guardado para este lead
        if (preg_match('#^/admin/crm/(\d+)(/.*)?$#', $path, $m) && (int) $m[1] === $leadId && (int) ($_SESSION['crm_from']['id'] ?? 0) === $leadId) {
            return;
        }
        unset($_SESSION['crm_from']);
    }

    /** ['to' => endereço, 'label' => 'o Funil'] para este lead, ou null. */
    public static function get(int $leadId): ?array
    {
        $f = $_SESSION['crm_from'] ?? null;
        if (!is_array($f) || (int) ($f['id'] ?? 0) !== $leadId || !isset(self::SCREENS[(string) ($f['at'] ?? '')])) {
            return null;
        }
        return ['to' => (string) $f['to'], 'label' => self::SCREENS[(string) $f['at']]];
    }

    /** Endereço para onde voltar depois de salvar (e esquece), ou $fallback. */
    public static function consume(int $leadId, string $fallback): string
    {
        $g = self::get($leadId);
        if ($g === null) {
            return $fallback;
        }
        unset($_SESSION['crm_from']);
        return $g['to'];
    }
}
