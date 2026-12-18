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
        chiudiRegistro();
        sessionStorage.removeItem('token');
        document.querySelector('#classi').replaceChildren();
    }
}

// Senza dati facciamo una GET. Con i dati inviamo una POST in JSON.
async function api(percorso, dati) {
    const headers = { 'Content-Type': 'application/json' };
    const token = sessionStorage.getItem('token');
    if (token) {
        headers.Authorization = 'Bearer ' + token;
    }

    const risposta = await fetch('../api/v1/' + percorso, {
        method: dati ? 'POST' : 'GET',
        headers,
        body: JSON.stringify(dati)
    });
    const risultato = await risposta.json();
    if (risposta.status === 401) {
        mostraArea(false);
    }
    if (!risposta.ok) {
        throw new Error(risultato.message);
    }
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
    scuola.disabled = !registrazione;
    account.elements.password.autocomplete = registrazione ? 'new-password' : 'current-password';
    account.elements.password.placeholder = registrazione ? 'Almeno 8 caratteri' : '';
    avviso.textContent = '';
}
cambia.onclick = cambiaModulo;

scuola.oninput = async () => {
    const testo = scuola.value;
    const lista = document.querySelector('#scuole');
    lista.replaceChildren();
    if (testo.length < 3) {
        return;
    }
    try {
        const dati = await api('scuole.php?search=' + encodeURIComponent(testo));
        if (testo !== scuola.value) {
            return;
        }
        for (const nome of dati.scuole) lista.append(new Option(nome, nome));
    } catch (errore) {
        segnala(errore);
    }
};

account.onsubmit = async (evento) => {
    evento.preventDefault();
    const dati = {
        email: account.elements.email.value,
        password: account.elements.password.value
    };
    try {
        if (registrazione) {
            dati.scuola = scuola.value;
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

async function modificaClasse(percorso, dati) {
    try {
        const risposta = await api(percorso, dati);
        avviso.textContent = risposta.message;
        if (percorso === 'crea_classe.php') {
            nuova.reset();
        }
        await caricaClassi();
    } catch (errore) {
        segnala(errore);
    }
}

nuova.onsubmit = (evento) => {
    evento.preventDefault();
    modificaClasse('crea_classe.php', { nome_classe: nuova.elements.nome_classe.value });
};

function pulsante(testo, azione) {
    const bottone = document.createElement('button');
    bottone.textContent = testo;
    bottone.onclick = azione;
    return bottone;
}

async function caricaClassi() {
    const dati = await api('classi_docente.php');
    const lista = document.querySelector('#classi');
    lista.replaceChildren();
    if (!dati.classi.length) {
        lista.textContent = 'Aggiungi la tua prima classe.';
    }
    for (const classe of dati.classi) {
        const id = classe.id_classe;
        const riga = document.createElement('li');
        const nome = document.createElement('span');
        nome.textContent = classe.nome_classe;
        riga.append(nome);
        riga.append(
            pulsante('Gestisci alunni (' + classe.numero_alunni + ')', () => apriRegistro(classe))
        );
        riga.append(
            pulsante('Rinomina', () => {
                const nome = prompt('Nuovo nome della classe', classe.nome_classe);
                if (nome) {
                    modificaClasse('rinomina_classe.php', { id_classe: id, nome_classe: nome });
                }
            })
        );
        riga.append(
            pulsante('Elimina', () => {
                if (confirm('Eliminare ' + classe.nome_classe + ' e i suoi alunni?')) {
                    modificaClasse('elimina_classe.php', { id_classe: id });
                }
            })
        );
        lista.append(riga);
    }
}

const registro = document.querySelector('#registro');
const gestioneClassi = document.querySelector('#gestioneClassi');
const modulo = document.querySelector('#alunno');
const annulla = document.querySelector('#annulla');
const salva = modulo.querySelector('button');
const elenco = document.querySelector('#alunni');
let classeAttiva = null;
let inModifica = null;

function preparaModuloAlunno(alunno = null) {
    inModifica = alunno;
    modulo.elements.nome.value = alunno ? alunno.nome : '';
    modulo.elements.cognome.value = alunno ? alunno.cognome : '';
    salva.textContent = alunno ? 'Salva modifiche' : 'Aggiungi alunno';
    annulla.hidden = !alunno;
}

function chiudiRegistro() {
    classeAttiva = null;
    registro.hidden = true;
    gestioneClassi.hidden = false;
    elenco.replaceChildren();
    preparaModuloAlunno();
}

document.querySelector('#indietro').onclick = () => {
    chiudiRegistro();
    avviso.textContent = '';
    caricaClassi().catch(segnala);
};

annulla.onclick = () => preparaModuloAlunno();

function apriRegistro(classe) {
    classeAttiva = classe.id_classe;
    document.querySelector('#titoloClasse').textContent = 'Classe ' + classe.nome_classe;
    avviso.textContent = '';
    gestioneClassi.hidden = true;
    registro.hidden = false;
    modulo.elements.nome.focus();
    caricaAlunni().catch(segnala);
}

async function caricaAlunni() {
    const id = classeAttiva;
    const dati = await api('alunni_classe.php?id_classe=' + id);
    if (id !== classeAttiva) {
        return;
    }
    elenco.replaceChildren();
    if (!dati.alunni.length) {
        elenco.textContent = 'Nessun alunno inserito.';
    }
    for (const alunno of dati.alunni) {
        const riga = document.createElement('li');
        const nome = document.createElement('span');
        nome.textContent = alunno.cognome + ' ' + alunno.nome;
        riga.append(nome);
        riga.append(
            pulsante('Modifica', () => {
                preparaModuloAlunno(alunno);
                modulo.elements.nome.focus();
            })
        );
        riga.append(
            pulsante('Elimina', () => {
                if (confirm('Eliminare ' + nome.textContent + '?')) {
                    aggiornaAlunni({ azione: 'elimina', id_alunno: alunno.id_alunno });
                }
            })
        );
        elenco.append(riga);
    }
}

modulo.onsubmit = (evento) => {
    evento.preventDefault();
    const dati = {
        nome: modulo.elements.nome.value,
        cognome: modulo.elements.cognome.value
    };
    dati.azione = inModifica ? 'modifica' : 'aggiungi';
    if (inModifica) {
        dati.id_alunno = inModifica.id_alunno;
    }
    aggiornaAlunni(dati);
};

async function aggiornaAlunni(dati) {
    dati.id_classe = classeAttiva;
    salva.disabled = true;
    try {
        const risposta = await api('alunni_classe.php', dati);
        if (classeAttiva !== dati.id_classe) {
            return;
        }
        avviso.textContent = risposta.message;
        const alunnoSelezionato = inModifica && inModifica.id_alunno === dati.id_alunno;
        if (dati.azione !== 'elimina' || alunnoSelezionato) {
            preparaModuloAlunno();
            modulo.elements.nome.focus();
        }
        await caricaAlunni();
    } catch (errore) {
        segnala(errore);
    } finally {
        salva.disabled = false;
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
