# Registro di classe

Registro di classe è un progetto didattico per imparare come una pagina web comunica con PHP e MySQL. Ogni docente può creare, rinominare ed eliminare le proprie classi. Per ogni classe può inserire gli alunni, correggerne i dati e consultarne l'elenco in ordine alfabetico.

**Prova veloce** — Crea un account con dati inventati, aggiungi la 3B, rinominala 4B e aggiorna la pagina. La classe resta perché è salvata nel database. Esci e accedi con un altro account. La lista sarà diversa.

## Avvio con XAMPP

1. Usa XAMPP con PHP 8.2, Apache e MySQL/MariaDB. Servono le estensioni PHP `pdo_mysql` e `mbstring`. Avvia Apache e MySQL dal pannello di XAMPP.
2. Metti il progetto in `C:\xampp\htdocs\ProgettoScuola`. Per scaricarlo da GitHub puoi usare PowerShell.

   ```powershell
   Set-Location C:\xampp\htdocs
   git clone https://github.com/Tavernelli/SCUOLA.git ProgettoScuola
   Set-Location ProgettoScuola
   ```

3. Apri [phpMyAdmin](http://localhost/phpmyadmin/), scegli **Importa** e carica [registro_classe.sql](database/registro_classe.sql). Crea il database `registro_classe` e le tabelle mancanti. Per aggiornare una versione precedente, conserva il vecchio database e trasferisci i dati prima di cambiare DB_NAME nel file .env.
4. Se manca `.env`, esegui questi comandi nella cartella del progetto.

   ```powershell
   Copy-Item .env.example .env
   C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32));"
   ```

   Copia la stringa generata tra le virgolette di `JWT_SECRET` nel file `.env`. Ogni installazione deve avere una chiave diversa. Controlla host, porta, nome del database, utente e password. Il modello usa le impostazioni locali comuni di XAMPP. Se il tuo MySQL ha una password, inseriscila in `DB_PASSWORD`.

5. Apri [l'area docenti](http://localhost/ProgettoScuola/Frontend-client/index.html). Se hai cambiato nome alla cartella, adattalo nell'indirizzo. Usa Apache anche per la pagina HTML, perché il browser deve poter chiamare PHP.

## Percorso di una richiesta

Quando premi **Aggiungi classe**, [app.js](Frontend-client/app.js) legge il modulo e usa `fetch` per inviare una richiesta HTTP. Il corpo è JSON, un formato di testo per scambiare dati.

```http
POST /ProgettoScuola/api/v1/crea_classe.php
Content-Type: application/json
Authorization: Bearer <token ricevuto al login>

{"nome_classe":"3B"}
```

[auth.php](includes/auth.php) identifica il docente. [crea_classe.php](api/v1/crea_classe.php) controlla il nome e inserisce la classe usando l'ID del docente autenticato. [api.php](includes/api.php) contiene la connessione PDO, i controlli comuni e le risposte JSON. Nelle query i punti interrogativi sono segnaposto. PDO passa i valori separatamente dal codice SQL.

PHP risponde con il codice 201 e un messaggio. JavaScript richiede l'elenco aggiornato e crea una riga per ogni classe. Usa `textContent` per mostrare i nomi come testo. [index.html](Frontend-client/index.html) definisce i moduli e [style.css](Frontend-client/css/style.css) cura l'aspetto.

## Come funziona il JWT

JWT significa **JSON Web Token**. È una stringa che il browser presenta al server per dimostrare di aver effettuato il login. Qui è composta da tre parti separate da punti.

```text
header.payload.firma
```

| Parte | Cosa contiene |
| --- | --- |
| Header | Tipo JWT e algoritmo HS256 |
| Payload | ID del docente (`sub`), data di emissione (`iat`), scadenza (`exp`) e identificatore casuale (`jti`) |
| Firma | Risultato di HMAC-SHA256 calcolato su header e payload codificati, usando la chiave segreta |

Le date sono espresse in secondi dal 1° gennaio 1970 UTC. Base64URL rende i dati comodi da trasmettere. **Chi possiede il token può leggerne il contenuto.** Per questo il payload non contiene password o chiavi.

1. Alla registrazione PHP salva un hash della password con `password_hash`. Al login `password_verify` controlla la password inserita.
2. Se è corretta, PHP crea un JWT valido per un'ora. Salva nel database l'hash SHA-256 del token e invia il token al browser.
3. Il browser lo conserva in `sessionStorage` per la scheda corrente e lo invia nell'intestazione `Authorization` con il prefisso `Bearer`. Chiunque ne ottenga una copia può usarla finché resta valida.
4. PHP controlla il formato, accetta solo l'header previsto e ricalcola la firma con `JWT_SECRET`. Se qualcuno cambia l'ID nel payload, la firma non corrisponde più. Il confronto avviene con `hash_equals`.
5. PHP verifica la scadenza e confronta l'hash del token con quello salvato. Il logout cancella l'hash. Un nuovo login lo sostituisce, quindi è attivo un solo token per docente. Chiudere la scheda rimuove la copia locale, mentre **Esci** chiede anche la revoca al server.

La firma permette di identificare il docente. Per stabilire cosa può fare, il server controlla anche che la classe appartenga a lui tramite `id_docente`.

## API e operazioni CRUD

I file si trovano in [api/v1](api/v1). Le richieste POST usano JSON. Le prime tre operazioni sono pubbliche, le altre richiedono il JWT.

| Metodo e file | Dati | Risultato |
| --- | --- | --- |
| POST register.php | email, password, scuola | Crea un docente |
| POST login.php | email, password | Restituisce il JWT |
| GET scuole.php?search=roma | Almeno 3 lettere | Fino a 10 suggerimenti |
| GET classi_docente.php | Nessuno | Elenco e numero di alunni |
| POST crea_classe.php | nome_classe | Crea una classe |
| POST rinomina_classe.php | id_classe, nome_classe | Rinomina la classe |
| POST elimina_classe.php | id_classe | Elimina classe e alunni associati |
| GET alunni_classe.php?id_classe=1 | ID nella URL | Elenca gli alunni |
| POST alunni_classe.php | id_classe, azione e dati dell'alunno | Aggiunge, modifica o elimina un alunno |
| POST logout.php | `{}` | Revoca il token |

CRUD indica le quattro operazioni sui dati. Create corrisponde a INSERT, Read a SELECT, Update a UPDATE e Delete a DELETE.

## Database e dati di esempio

- **docenti** contiene gli account degli insegnanti. Ogni docente può avere più classi.
- **classi** collega ogni classe al docente tramite `id_docente`.
- **alunni** collega ogni alunno a una classe tramite `id_classe`. Con `ON DELETE CASCADE` eliminare una classe elimina anche le righe dei suoi alunni.

### Come inserire gli alunni

1. Crea una classe e premi **Gestisci alunni (0)** accanto al suo nome.
2. Scrivi nome e cognome e premi **Aggiungi alunno**. Il modulo si svuota per il prossimo inserimento.
3. L'elenco ? ordinato per cognome. Per correggere un dato premi **Modifica**, poi **Salva modifiche**. Con **Annulla modifica** torni all'inserimento.
4. **Elimina** chiede conferma prima di cancellare l'alunno. **Torna alle classi** aggiorna il conteggio.

Il browser invia una POST a `alunni_classe.php` con `id_classe` e un campo `azione`. Per `aggiungi` servono nome e cognome. Per `modifica` serve anche `id_alunno`. Per `elimina` basta indicare l'ID dell'alunno oltre alla classe e all'azione. PHP verifica che la classe sia del docente e che l'alunno da modificare o eliminare appartenga a quella classe.

### Come si aggiornano le scuole

Alla prima ricerca di almeno tre lettere e poi ogni sette giorni, [scuole.php](includes/scuole.php) controlla il [catalogo delle scuole statali del Ministero dell’Istruzione e del Merito](https://dati.istruzione.it/opendata/opendata/catalog/SCUANAGRAFESTAT) (SCUANAGRAFESTAT, licenza IODL 2.0). Se trova una nuova versione scarica il CSV, estrae i nomi degli istituti di riferimento e rimuove i duplicati. La ricerca avviene sul computer locale. Il testo digitato resta sul server del progetto.

Servono cURL per PHP, accesso a Internet e permessi di scrittura nella cartella `sample`. I file `scuole.txt.cache*` sono locali e Git li ignora. Per forzare un controllo elimina solo `sample/scuole.txt.cache.controllo` e ripeti la ricerca.

Se il portale non risponde, il sito usa l’ultimo elenco disponibile. La [copia inclusa](sample/scuole.txt) contiene 7.559 nomi distinti per il 2026/27, dati al 1° settembre 2026. Puoi anche scrivere una scuola assente dall'elenco.

## Verifiche e problemi comuni

Se il login restituisce 200 ma l'elenco delle classi restituisce 401, verifica che Apache legga il file `.htaccess` nella cartella del progetto. La direttiva `SetEnvIf` passa a PHP l'intestazione `Authorization` contenente il JWT.

Apri gli strumenti sviluppatore del browser con F12 e scegli **Rete**. Osserva le richieste mentre usi l'app. Evita di condividere schermate con password o token.

- **400** indica dati non validi. Controlla i campi del modulo.
- **401** richiede un nuovo accesso. Controlla anche la password.
- **404** può indicare una classe inesistente o appartenente a un altro docente.
- **409** indica un'email già registrata.
- **500** richiede di controllare MySQL, il file `.env`, la chiave e i log di Apache.

## Credenziali e Git

`.gitignore` esclude `.env`. Nel repository trovi solo `.env.example`. Verifica con `git check-ignore .env`. Se una credenziale viene pubblicata, cambiala subito anche se cancelli il file.

Il progetto è pensato per esercitazioni locali con dati inventati. Apache deve leggere `.htaccess` e avere `mod_rewrite` attivo. Verifica che la richiesta a `/ProgettoScuola/.env` restituisca **403**. Se vedi il contenuto, interrompi la condivisione e correggi la configurazione. Il server integrato di PHP ignora `.htaccess`. Per un servizio pubblico servono anche HTTPS, segreti fuori dalla cartella web, un utente MySQL con privilegi limitati e una libreria JWT mantenuta.
