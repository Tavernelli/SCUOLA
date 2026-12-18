<?php
require '../../includes/auth.php';
$dati = richiesta('GET');
$id = docente()['id_master'];

$classe = idClasse($dati);
if (!query('SELECT 1 FROM gruppoClasse WHERE id_gruppoClasse = ? AND fk_master = ?', [$classe, $id])->fetch()) {
    errore('Classe non trovata', 404);
}
$studenti = query('SELECT nome, cognome FROM studenti WHERE fk_classe = ? ORDER BY cognome', [$classe]);
rispondi(['studenti' => $studenti->fetchAll()]);
