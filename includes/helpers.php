<?php
declare(strict_types=1);

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function post(string $k): string
{
    return trim((string)($_POST[$k] ?? ''));
}

function so_digitos(string $s): string
{
    return preg_replace('/\D+/', '', $s) ?? '';
}

function flash_set(string $tipo, string $msg): void
{
    $_SESSION['flash'] = [$tipo, $msg];
}

function flash_show(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    [$tipo, $msg] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="alerta ' . e($tipo) . '">' . e($msg) . '</div>';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Requisição inválida. Volte e tente novamente.');
    }
}

function validar_cpf(string $cpf): bool
{
    $cpf = so_digitos($cpf);
    if (strlen($cpf) !== 11) {
        return false;
    }
    if (!VALIDAR_DIGITO_CPF) {
        return true;
    }
    if (preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int)$cpf[$i] * (($t + 1) - $i);
        }
        $dig = ($soma * 10) % 11 % 10;
        if ((int)$cpf[$t] !== $dig) {
            return false;
        }
    }
    return true;
}

function validar_data(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d && $d <= date('Y-m-d');
}

function validar_email(string $e): bool
{
    return (bool)filter_var($e, FILTER_VALIDATE_EMAIL);
}

function fmt_cpf(string $c): string
{
    return strlen($c) === 11
        ? substr($c, 0, 3) . '.' . substr($c, 3, 3) . '.' . substr($c, 6, 3) . '-' . substr($c, 9, 2)
        : $c;
}

function fmt_data(?string $d): string
{
    if (!$d) {
        return '';
    }
    $t = strtotime($d);
    return $t ? date('d/m/Y', $t) : $d;
}

function fmt_datahora(?string $d): string
{
    if (!$d) {
        return '';
    }
    $t = strtotime($d);
    return $t ? date('d/m/Y H:i', $t) : $d;
}

function calcular_imc(float $peso, float $altura): float
{
    return $altura > 0 ? round($peso / ($altura * $altura), 2) : 0.0;
}

function perfil_nome(string $p): string
{
    return [
        'administrador' => 'Administrador',
        'recepcionista' => 'Recepcionista',
        'enfermeiro'    => 'Enfermeiro(a)',
        'medico'        => 'Médico(a)',
    ][$p] ?? $p;
}

function generos(): array
{
    return ['Feminino' => 'Feminino', 'Masculino' => 'Masculino', 'Outro' => 'Outro'];
}

function options(array $itens, $sel = null, bool $vazio = true): string
{
    $h = $vazio ? '<option value="">Selecione...</option>' : '';
    foreach ($itens as $v => $r) {
        $s = ((string)$v === (string)$sel) ? ' selected' : '';
        $h .= '<option value="' . e($v) . '"' . $s . '>' . e($r) . '</option>';
    }
    return $h;
}

function pares(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $r = [];
    foreach ($st->fetchAll(PDO::FETCH_NUM) as $row) {
        $r[$row[0]] = $row[1];
    }
    return $r;
}

function risco_tag(?string $desc): string
{
    if (!$desc) {
        return '-';
    }
    $cls = strtolower(str_replace(['Ê', ' '], ['e', '-'], $desc));
    return '<span class="tag ' . e($cls) . '">' . e($desc) . '</span>';
}

function status_rotulo(string $s): string
{
    return ['aguardando_triagem' => 'Aguardando triagem', 'aguardando_consulta' => 'Aguardando consulta',
            'finalizado' => 'Finalizado'][$s] ?? $s;
}

function idade(string $nasc): int
{
    return (int)(new DateTime($nasc))->diff(new DateTime())->y;
}
