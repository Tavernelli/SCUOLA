<?php
require '../../includes/auth.php';
$dati = richiesta('POST');
$id = docente()['id_docente'];

$elimina = query('DELETE FROM classi WHERE id_classe = ? AND id_docente = ?', [idClasse($dati), $id]);
if (!$elimina->rowCount()) {
    errore('Classe non trovata', 404);
}
rispondi(['message' => 'Classe eliminata']);
