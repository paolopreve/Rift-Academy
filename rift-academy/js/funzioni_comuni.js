// funzioni_comuni.js - funzioni usate dai controlli dei form di tutte le pagine.
// Ogni pagina con un form carica anche il suo script (login.js, registrazione.js, ...)
// che dice quali controlli fare su ogni campo.

// Mostra il messaggio di errore sotto il campo, oppure lo toglie se il messaggio è vuoto.
// Restituisce true se il campo è corretto.
function mostraErrore(campo, messaggio) {
  var idErrore = campo.id + '-errore';
  var box = document.getElementById(idErrore);

  if (messaggio === '') {
    if (box) {
      box.parentNode.removeChild(box);
    }
    campo.removeAttribute('aria-invalid');
    campo.removeAttribute('aria-describedby');
    return true;
  }

  if (!box) {
    box = document.createElement('p');
    box.id = idErrore;
    box.className = 'field-error';
    campo.parentNode.appendChild(box);
  }
  box.textContent = messaggio;
  campo.setAttribute('aria-invalid', 'true');
  campo.setAttribute('aria-describedby', idErrore);
  return false;
}

// Controlli ricorrenti: restituiscono il messaggio di errore oppure ""
function controllaObbligatorio(valore) {
  return valore === '' ? 'Questo campo è obbligatorio.' : '';
}

function controllaLunghezza(valore, minimo, massimo) {
  if (valore === '') {
    return 'Questo campo è obbligatorio.';
  }
  if (valore.length < minimo) {
    return 'Scrivi almeno ' + minimo + ' caratteri (ora sono ' + valore.length + ').';
  }
  if (valore.length > massimo) {
    return 'Scrivi al massimo ' + massimo + ' caratteri.';
  }
  return '';
}

// Collega i controlli a un form.
// controlli = { idCampo: funzione che riceve il valore e restituisce il messaggio }
// All'invio si controllano tutti i campi: se ce n'è uno sbagliato l'invio viene
// bloccato. Mentre l'utente corregge un campo sbagliato il messaggio si aggiorna.
// (Non si controlla all'uscita dal campo: il messaggio che compare sposterebbe il
// pulsante e il primo clic su "Invia" andrebbe perso.)
function preparaForm(form, controlli) {
  form.setAttribute('novalidate', 'novalidate');

  function controlla(id) {
    var campo = form.querySelector('#' + id);
    if (!campo) {
      return true;
    }
    return mostraErrore(campo, controlli[id](campo.value.trim()));
  }

  for (var id in controlli) {
    var campo = form.querySelector('#' + id);
    if (campo) {
      campo.addEventListener('input', function (evento) {
        if (evento.target.getAttribute('aria-invalid') === 'true') {
          controlla(evento.target.id);
        }
      });
    }
  }

  form.addEventListener('submit', function (evento) {
    var primoSbagliato = null;
    for (var id in controlli) {
      if (!controlla(id) && primoSbagliato === null) {
        primoSbagliato = form.querySelector('#' + id);
      }
    }
    if (primoSbagliato !== null) {
      evento.preventDefault();
      primoSbagliato.focus();
    }
  });
}
