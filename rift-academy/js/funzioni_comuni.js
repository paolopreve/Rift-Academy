// Funzioni usate dai controlli dei form di tutte le pagine.
// Ogni form ha anche il suo script (login.js, registrazione.js, ...)
// che dice quali controlli fare su ogni campo.

// Mostra sotto il campo il messaggio di errore, o lo toglie se il messaggio è vuoto.
// Restituisce true se il campo va bene, false se c'è un errore.
function mostraErrore(campo, messaggio) {
  var idMessaggio = campo.id + '-errore';
  var avviso = document.getElementById(idMessaggio);

  if (messaggio === '') {
    // Il campo va bene: tolgo l'avviso, se c'era
    if (avviso) {
      avviso.remove();
    }
    campo.removeAttribute('aria-invalid');
    campo.removeAttribute('aria-describedby');
    return true;
  } else {
    // Il campo è sbagliato: se l'avviso non c'è ancora lo creo sotto il campo
    if (!avviso) {
      avviso = document.createElement('span');
      avviso.id = idMessaggio;
      avviso.className = 'field-error';
      campo.parentNode.appendChild(avviso);
    }
    avviso.textContent = messaggio;
    campo.setAttribute('aria-invalid', 'true');
    campo.setAttribute('aria-describedby', idMessaggio);
    return false;
  }
}

// Controlla che il campo non sia vuoto.
// Restituisce il messaggio di errore, oppure "" se va bene.
function controllaObbligatorio(valore) {
  if (valore === '') {
    return 'Questo campo è obbligatorio.';
  } else {
    return '';
  }
}

// Controlla che il campo non sia vuoto e che la lunghezza sia tra minimo e massimo.
// Restituisce il messaggio di errore, oppure "" se va bene.
function controllaLunghezza(valore, minimo, massimo) {
  if (valore === '') {
    return 'Questo campo è obbligatorio.';
  }
  if (valore.length < minimo) {
    return 'Scrivi almeno ' + minimo + ' caratteri (ora sono ' + valore.length + ').';
  }
  if (valore.length > massimo) {
    return 'Scrivi al massimo ' + massimo + ' caratteri (ora sono ' + valore.length + ').';
  }
  return '';
}

// Controlla un campo di un form e mostra o toglie il suo avviso.
// form: il form; controlli: l'elenco { idCampo: funzione }; id: il campo da controllare.
// Cerco il campo solo dentro il form, così più form nella stessa pagina non si confondono.
// Restituisce true se il campo va bene.
function controllaCampo(form, controlli, id) {
  var campo = form.querySelector('#' + id);
  if (!campo) {
    return true; // il campo non c'è in questo form: lo salto
  }
  var testo = campo.value.trim();          // quello che ha scritto l'utente, senza spazi ai lati
  var messaggio = controlli[id](testo);    // chiedo alla funzione di quel campo se va bene
  return mostraErrore(campo, messaggio);   // mostro o tolgo l'avviso
}

// Prepara un form: controlla i campi quando si preme "Invia"
// e aggiorna gli avvisi mentre l'utente corregge.
// controlli è un elenco del tipo { idCampo: funzione che controlla quel campo }.
// Non controllo all'uscita dal campo: l'avviso che compare sposterebbe in basso
// il pulsante e il primo clic su "Invia" andrebbe a vuoto.
function preparaForm(form, controlli) {
  // Spengo i messaggi automatici del browser: uso solo i nostri
  form.setAttribute('novalidate', 'novalidate');

  // Mentre l'utente scrive: se il campo era sbagliato lo ricontrollo,
  // così l'avviso sparisce appena è corretto
  for (var id in controlli) {
    var campo = form.querySelector('#' + id);
    if (campo) {
      campo.addEventListener('input', function (evento) {
        var campoScritto = evento.target; // il campo in cui si sta scrivendo
        if (campoScritto.getAttribute('aria-invalid') === 'true') {
          controllaCampo(form, controlli, campoScritto.id);
        }
      });
    }
  }

  // Quando si preme "Invia": controllo tutti i campi
  form.addEventListener('submit', function (evento) {
    var primoSbagliato = null;

    for (var id in controlli) {
      var corretto = controllaCampo(form, controlli, id);
      if (!corretto && primoSbagliato === null) {
        primoSbagliato = form.querySelector('#' + id); // mi ricordo il primo errore
      }
    }

    // Se c'è almeno un errore blocco l'invio e porto il cursore sul primo
    if (primoSbagliato !== null) {
      evento.preventDefault();
      primoSbagliato.focus();
    }
  });
}
