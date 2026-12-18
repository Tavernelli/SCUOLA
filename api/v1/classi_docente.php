<?php
require '../../includes/auth.php';
richiesta('GET');
$id = docente()['id_docente'];

$classi = query(
    'SELECT id_classe, nome_classe, COUNT(a.id_alunno) AS numero_alunni
    FROM classi LEFT JOIN alunni a USING (id_classe)
    WHERE id_docente = ? GROUP BY id_classe, nome_classe ORDER BY nome_classe',
    [$id],
);
rispondi(['classi' => $classi->fetchAll()]);
