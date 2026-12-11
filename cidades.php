<?php
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/crud_aux.php';

exigir_login(['administrador']);

crud_aux([
    'titulo' => 'Cidades', 'codigo' => '', 'tabela' => 'cidade',
    'campos' => [
        ['nome' => 'nome', 'rotulo' => 'Nome da Cidade', 'tipo' => 'text', 'max' => 100],
        ['nome' => 'estado_id', 'rotulo' => 'Estado', 'tipo' => 'select',
         'opcoes' => pares('SELECT id, nome FROM estado ORDER BY nome')],
    ],
    'lista_sql' => 'SELECT c.id, c.nome, e.nome AS estado FROM cidade c JOIN estado e ON e.id = c.estado_id',
    'colunas'   => ['nome' => 'Nome da Cidade', 'estado' => 'Estado'],
    'busca_sql' => 'c.nome', 'ordem' => 'e.nome, c.nome',
]);
