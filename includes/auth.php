<?php
declare(strict_types=1);

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function usuario(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function sair(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function checar_sessao(): void
{
    if (!usuario()) {
        return;
    }
    if (time() - (int)($_SESSION['ultimo'] ?? 0) > SESSAO_TIMEOUT) {
        sair();
        redirect('login.php?motivo=inatividade');
    }
    $_SESSION['ultimo'] = time();
}

function exigir_login(array $perfis = []): array
{
    checar_sessao();
    $u = usuario();
    if (!$u) {
        redirect('login.php');
    }
    $st = db()->prepare('SELECT status FROM funcionario WHERE id = ?');
    $st->execute([$u['id']]);
    if ($st->fetchColumn() !== 'Ativo') {
        sair();
        redirect('login.php');
    }
    backup_se_necessario();
    if ($perfis && !in_array($u['perfil'], $perfis, true)) {
        http_response_code(403);
        page_header('Acesso negado');
        echo '<div class="alerta erro">Seu perfil (' . e(perfil_nome($u['perfil']))
            . ') não tem permissão para acessar esta funcionalidade.</div>';
        exit;
    }
    return $u;
}

function autenticar(string $login, string $senha): bool
{
    $sql = 'SELECT f.id, f.nome, f.sobrenome, f.senha, f.status, c.perfil, c.nome AS cargo
              FROM funcionario f JOIN cargo c ON c.id = f.cargo_id
             WHERE f.email = :e OR f.cpf = :c LIMIT 1';
    $st = db()->prepare($sql);
    $st->execute([':e' => $login, ':c' => so_digitos($login)]);
    $f = $st->fetch();
    if (!$f || $f['status'] !== 'Ativo' || !password_verify($senha, $f['senha'])) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'     => (int)$f['id'],
        'nome'   => $f['nome'] . ' ' . $f['sobrenome'],
        'perfil' => $f['perfil'],
        'cargo'  => $f['cargo'],
    ];
    $_SESSION['ultimo'] = time();
    return true;
}
