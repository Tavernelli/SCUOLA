<?php
require '../../includes/auth.php';
$dati = richiesta('POST');
$id = docente()['id_master'];

$elimina = query('DELETE FROM gruppoClasse WHERE id_gruppoClasse = ? AND fk_master = ?', [idClasse($dati), $id]);
if (!$elimina->rowCount()) errore('Classe non trovata', 404);
rispondi(['message' => 'Classe eliminata']);
