<?php
// Chiediamo al Ministero solo i dati pubblici. La ricerca dell'utente resta locale.
function scaricaScuole($url) {
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FAILONERROR => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 12,
    ]);
    if (defined('CURLSSLOPT_NATIVE_CA')) {
        curl_setopt($curl, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    }
    return curl_exec($curl);
}

function aggiornaScuole($file, $blocco) {
    if (!function_exists('curl_init')) {
        return;
    }

    $catalogo = scaricaScuole('https://dati.istruzione.it/opendata/opendata/catalog/SCUANAGRAFESTAT');
    if (!preg_match_all('/SCUANAGRAFESTAT[0-9]{14}\.csv/', $catalogo ?: '', $versioni)) {
        return;
    }

    // Il nome contiene anno scolastico e data di pubblicazione.
    $versione = max($versioni[0]);
    // La copia inclusa in database/scuole.txt proviene da questa pubblicazione.
    $inclusa = 'SCUANAGRAFESTAT20262720260901.csv';
    $locale = is_file($file) ? stream_get_contents($blocco) : $inclusa;
    if ($versione <= $locale) {
        return;
    }

    $csv = scaricaScuole('https://dati.istruzione.it/opendata/opendata/catalogo/elements1/' . $versione);
    if (!$csv || !str_starts_with($csv, 'ANNOSCOLASTICO,')) {
        return;
    }

    // Leggiamo una riga alla volta per rispettare virgole e virgolette del CSV.
    $stream = fopen('php://temp', 'w+');
    fwrite($stream, $csv);
    unset($csv);
    rewind($stream);
    $colonna = array_search('DENOMINAZIONEISTITUTORIFERIMENTO', fgetcsv($stream), true);
    if ($colonna === false) {
        return;
    }

    // Usando il nome come chiave, gli istituti ripetuti compaiono una volta sola.
    $nomi = [];
    while ($riga = fgetcsv($stream)) {
        $nome = trim($riga[$colonna] ?? '');
        if ($nome !== '' && $nome !== 'Non Disponibile') {
            $nomi[$nome] = true;
        }
    }
    fclose($stream);

    // Non sostituire l'elenco valido con una risposta vuota o incompleta.
    if (count($nomi) < 1000) {
        return;
    }
    ksort($nomi, SORT_STRING);
    $testo = implode("\n", array_keys($nomi)) . "\n";
    if (!mb_check_encoding($testo, 'UTF-8')) {
        return;
    }
    if (file_put_contents($file . '.tmp', $testo) === strlen($testo) && rename($file . '.tmp', $file)) {
        rewind($blocco);
        fwrite($blocco, $versione);
    }
}

function elencoScuole() {
    $base = __DIR__ . '/../database/scuole.txt';
    $file = sys_get_temp_dir() . '/registro_scuole_' . md5(__DIR__) . '.cache';
    $controllo = $file . '.versione';

    // Una sola richiesta esegue il controllo, anche se si digita velocemente.
    if (!is_file($controllo) || filemtime($controllo) < time() - 7 * 86400) {
        $blocco = @fopen($controllo, 'c+');
        if ($blocco && flock($blocco, LOCK_EX | LOCK_NB)) {
            touch($controllo);
            aggiornaScuole($file, $blocco);
            fclose($blocco);
        }
    }
    return is_file($file) ? $file : $base;
}
