<?php
require '../../includes/auth.php';
$lettura = $_SERVER['REQUEST_METHOD'] === 'GET';
$dati = richiesta($lettura ? 'GET' : 'POST');
$id = docente()['id_master'];

$classe = idClasse($dati);
if (!query('SELECT 1 FROM gruppoClasse WHERE id_gruppoClasse = ? AND fk_master = ?', [$classe, $id])->fetch()) {
    errore('Classe non trovata', 404);
}
if ($lettura) {
    $studenti = query('SELECT id, nome, cognome FROM studenti WHERE fk_classe = ? ORDER BY cognome, nome, id', [$classe]);
    rispondi(['studenti' => $studenti->fetchAll()]);
}

$azione = $dati['azione'] ?? '';
if (!in_array($azione, ['aggiungi', 'modifica', 'elimina'], true)) errore('Azione non valida');

if ($azione !== 'elimina') {
    $nome = campo($dati, 'nome', 50);
    $cognome = campo($dati, 'cognome', 50);
}
if ($azione === 'aggiungi') {
    query('INSERT INTO studenti (nome, cognome, fk_classe) VALUES (?, ?, ?)', [$nome, $cognome, $classe]);
    rispondi(['message' => 'Alunno aggiunto'], 201);
}

// L'alunno deve appartenere alla classe autorizzata sopra.
$alunno = filter_var($dati['id_studente'] ?? null, FILTER_VALIDATE_INT);
if ($alunno < 1) errore('ID alunno non valido');
if ($azione === 'modifica') {
    $risultato = query('UPDATE studenti SET nome = ?, cognome = ? WHERE id = ? AND fk_classe = ?',
        [$nome, $cognome, $alunno, $classe]);
} else {
    $risultato = query('DELETE FROM studenti WHERE id = ? AND fk_classe = ?', [$alunno, $classe]);
}
if (!$risultato->rowCount()) errore('Alunno non trovato', 404);
rispondi(['message' => $azione === 'modifica' ? 'Alunno aggiornato' : 'Alunno eliminato']);
