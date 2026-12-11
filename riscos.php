<?php
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/crud_aux.php';

crud_aux([
    'titulo' => 'Riscos', 'codigo' => '', 'tabela' => 'risco',
    'campos' => [
        ['nome' => 'descricao', 'rotulo' => 'Descrição do Risco', 'tipo' => 'text', 'max' => 80],
    ],
    'lista_sql' => 'SELECT id, descricao FROM risco',
    'colunas'   => ['descricao' => 'Descrição do Risco'],
    'busca_sql' => 'descricao', 'ordem' => 'prioridade, descricao',
]);
