<?php
require '../../includes/auth.php';
$lettura = $_SERVER['REQUEST_METHOD'] === 'GET';
$dati = richiesta($lettura ? 'GET' : 'POST');
$id = docente()['id_docente'];

$classe = idClasse($dati);
if (!query('SELECT 1 FROM classi WHERE id_classe = ? AND id_docente = ?', [$classe, $id])->fetch()) {
    errore('Classe non trovata', 404);
}
if ($lettura) {
    $alunni = query(
        'SELECT id_alunno, nome, cognome FROM alunni WHERE id_classe = ? ORDER BY cognome, nome, id_alunno',
        [$classe],
    );
    rispondi(['alunni' => $alunni->fetchAll()]);
}

$azione = $dati['azione'] ?? '';
if (!in_array($azione, ['aggiungi', 'modifica', 'elimina'], true)) {
    errore('Azione non valida');
}

if ($azione !== 'elimina') {
    $nome = campo($dati, 'nome', 50);
    $cognome = campo($dati, 'cognome', 50);
}
if ($azione === 'aggiungi') {
    query('INSERT INTO alunni (nome, cognome, id_classe) VALUES (?, ?, ?)', [$nome, $cognome, $classe]);
    rispondi(['message' => 'Alunno aggiunto'], 201);
}

// L'alunno deve appartenere alla classe autorizzata sopra.
$alunno = filter_var($dati['id_alunno'] ?? null, FILTER_VALIDATE_INT);
if ($alunno < 1) {
    errore('ID alunno non valido');
}
if ($azione === 'modifica') {
    $risultato = query('UPDATE alunni SET nome = ?, cognome = ? WHERE id_alunno = ? AND id_classe = ?', [
        $nome,
        $cognome,
        $alunno,
        $classe,
    ]);
} else {
    $risultato = query('DELETE FROM alunni WHERE id_alunno = ? AND id_classe = ?', [$alunno, $classe]);
}
if (!$risultato->rowCount()) {
    errore('Alunno non trovato', 404);
}
rispondi(['message' => $azione === 'modifica' ? 'Alunno aggiornato' : 'Alunno eliminato']);
