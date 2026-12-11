<?php
require __DIR__ . '/includes/init.php';

$motivo = $_GET['motivo'] ?? '';
sair();
redirect('login.php' . ($motivo === 'inatividade' ? '?motivo=inatividade' : ''));
