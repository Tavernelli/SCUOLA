<?php
require '../../includes/auth.php';
$dati = richiesta('POST');
$id = docente()['id_docente'];

$nome = campo($dati, 'nome_classe', 50);
$modifica = query('UPDATE classi SET nome_classe = ? WHERE id_classe = ? AND id_docente = ?', [
    $nome,
    idClasse($dati),
    $id,
]);
if (!$modifica->rowCount()) {
    errore('Classe non trovata', 404);
}
rispondi(['message' => 'Classe aggiornata']);
