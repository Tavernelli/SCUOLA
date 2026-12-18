<?php
require '../../includes/auth.php';
$dati = richiesta('GET');
$id = docente()['id_master'];

$classi = query('SELECT id_gruppoClasse, nome_classe, COUNT(s.id) AS giocatori
    FROM gruppoClasse LEFT JOIN studenti s ON s.fk_classe = id_gruppoClasse
    WHERE fk_master = ? GROUP BY id_gruppoClasse, nome_classe ORDER BY nome_classe', [$id]);
rispondi(['classi' => $classi->fetchAll()]);
