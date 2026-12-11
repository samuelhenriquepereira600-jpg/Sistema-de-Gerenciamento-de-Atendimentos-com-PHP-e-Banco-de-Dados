<?php
require __DIR__ . '/includes/init.php';

if (usuario()) {
    redirect('index.php');
}

$erro = '';
if (($_GET['motivo'] ?? '') === 'inatividade') {
    $erro = 'Sessão encerrada por inatividade (5 minutos). Autentique-se novamente.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = mb_substr(post('login'), 0, 32);
    $senha = mb_substr((string)($_POST['senha'] ?? ''), 0, 32);   // NF002: limite de 32 caracteres
    if ($login !== '' && $senha !== '' && autenticar($login, $senha)) {
        redirect('index.php');
    }
    $erro = 'Falha na autenticação: login ou senha incorretos, ou usuário inativo.';
}

page_header('Acesso ao Sistema');
?>
<div class="login-caixa">
  <div class="logo"><img src="assets/logo-hospital.png" alt="Hórus"></div>
  <div class="cartao">
    <?php if ($erro): ?><div class="alerta erro"><?= e($erro) ?></div><?php endif; ?>
    <form method="post" action="login.php" autocomplete="off">
      <?= csrf_field() ?>
      <div class="campo">
        <label for="login">Login (e-mail ou CPF)</label>
        <input type="text" id="login" name="login" maxlength="32" required autofocus>
      </div>
      <div class="campo">
        <label for="senha">Senha</label>
        <input type="password" id="senha" name="senha" maxlength="32" required>
      </div>
      <button class="btn" type="submit">Entrar</button>
    </form>
  </div>
</div>

