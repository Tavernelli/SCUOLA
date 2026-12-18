const account = document.querySelector('#account');
const nuova = document.querySelector('#nuova');
const avviso = document.querySelector('#avviso');
const cambia = document.querySelector('#cambia');
const scuola = account.elements.scuola;
let registrazione = false;

function mostraArea(aperta) {
    document.querySelector('#accesso').hidden = aperta;
    document.querySelector('#area').hidden = !aperta;
    if (!aperta) {
        sessionStorage.removeItem('token');
        document.querySelector('#classi').replaceChildren();
    }
}

// Senza dati facciamo una GET. Con i dati inviamo una POST in JSON.
async function api(percorso, dati) {
    const headers = { 'Content-Type': 'application/json' };
    const token = sessionStorage.getItem('token');
    if (token) headers.Authorization = 'Bearer ' + token;

    const risposta = await fetch('../api/v1/' + percorso, {
        method: dati ? 'POST' : 'GET',
        headers,
        body: JSON.stringify(dati)
    });
    const risultato = await risposta.json();
    if (risposta.status === 401) mostraArea(false);
    if (!risposta.ok) throw new Error(risultato.message);
    return risultato;
}

function segnala(errore) {
    avviso.textContent = errore.message;
}

function cambiaModulo() {
    registrazione = !registrazione;
    const titolo = registrazione ? 'Registrati' : 'Accedi';
    document.querySelector('#accesso h1').textContent = titolo;
    account.querySelector('button').textContent = titolo;
    cambia.textContent = registrazione ? 'Torna al login' : 'Crea un account';
    document.querySelector('#istituto').hidden = !registrazione;
    scuola.required = registrazione;
    account.elements.password.autocomplete = registrazione ? 'new-password' : 'current-password';
    account.elements.password.placeholder = registrazione ? 'Almeno 8 caratteri' : '';
    avviso.textContent = '';
}
cambia.onclick = cambiaModulo;

scuola.oninput = async () => {
    const testo = scuola.value;
    const lista = document.querySelector('#scuole');
    lista.replaceChildren();
    if (testo.length < 3) return;
    try {
        const dati = await api('scuole.php?search=' + encodeURIComponent(testo));
        if (testo !== scuola.value) return;
        for (const nome of dati.scuole) lista.append(new Option(nome, nome));
    } catch (errore) {
        segnala(errore);
    }
};

account.onsubmit = async evento => {
    evento.preventDefault();
    const dati = Object.fromEntries(new FormData(account));
    try {
        if (registrazione) {
            const risposta = await api('register.php', dati);
            cambiaModulo();
            account.elements.password.value = '';
            avviso.textContent = risposta.message;
        } else {
            const risposta = await api('login.php', dati);
            sessionStorage.setItem('token', risposta.token);
            account.reset();
            avviso.textContent = '';
            mostraArea(true);
            await caricaClassi();
        }
    } catch (errore) {
        segnala(errore);
    }
};

async function modifica(percorso, dati) {
    try {
        const risposta = await api(percorso, dati);
        avviso.textContent = risposta.message;
        if (percorso === 'new_classe.php') nuova.reset();
        await caricaClassi();
    } catch (errore) {
        segnala(errore);
    }
}

nuova.onsubmit = evento => {
    evento.preventDefault();
    modifica('new_classe.php', { nome_classe: nuova.elements.nome_classe.value });
};

function pulsante(testo, azione) {
    const bottone = document.createElement('button');
    bottone.textContent = testo;
    bottone.onclick = azione;
    return bottone;
}

async function caricaClassi() {
    const dati = await api('classi_master.php');
    const lista = document.querySelector('#classi');
    lista.replaceChildren();
    if (!dati.classi.length) lista.textContent = 'Aggiungi la tua prima classe.';
    for (const classe of dati.classi) {
        const id = classe.id_gruppoClasse;
        const riga = document.createElement('li');
        const nome = document.createElement('span');
        nome.textContent = classe.nome_classe;
        riga.append(nome);
        riga.append(pulsante('Studenti (' + classe.giocatori + ')', async () => {
            try {
                const dati = await api('studenti_classe.php?id_classe=' + id);
                const nomi = dati.studenti.map(s => s.nome + ' ' + s.cognome);
                avviso.textContent = nomi.join(', ') || 'Nessuno studente in questa classe.';
            } catch (errore) {
                segnala(errore);
            }
        }));
        riga.append(pulsante('Rinomina', () => {
            const nome = prompt('Nuovo nome della classe', classe.nome_classe);
            if (nome) modifica('update_classe.php', { id_classe: id, nome_classe: nome });
        }));
        riga.append(pulsante('Elimina', () => {
            if (confirm('Eliminare ' + classe.nome_classe + ' e i suoi studenti?')) {
                modifica('delete_classe.php', { id_classe: id });
            }
        }));
        lista.append(riga);
    }
}

document.querySelector('#esci').onclick = async () => {
    try {
        await api('logout.php', {});
        avviso.textContent = 'Accesso terminato.';
    } catch (errore) {
        avviso.textContent = 'Uscita locale. Revoca sul server non confermata.';
    }
    mostraArea(false);
};

if (sessionStorage.getItem('token')) {
    mostraArea(true);
    caricaClassi().catch(segnala);
}
