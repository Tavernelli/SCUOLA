<?php
require '../../includes/auth.php';
$dati = richiesta('POST');
$id = docente()['id_master'];

$nome = campo($dati, 'nome_classe', 50);
$modifica = query('UPDATE gruppoClasse SET nome_classe = ? WHERE id_gruppoClasse = ? AND fk_master = ?',
    [$nome, idClasse($dati), $id]);
if (!$modifica->rowCount()) errore('Classe non trovata', 404);
rispondi(['message' => 'Classe aggiornata']);
