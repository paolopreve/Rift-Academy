// menu.js - menu a scomparsa sul telefono.
// Senza JavaScript il menu resta sempre aperto. Lo script aggiunge il
// pulsante "Menu" e la classe "menu-chiuso": il CSS nasconde le voci solo
// sugli schermi piccoli (in desktop.css il pulsante non si vede).

document.addEventListener('DOMContentLoaded', function () {
  var testata = document.querySelector('.header-inner');
  var menu = document.querySelector('.main-nav');
  if (!testata || !menu) {
    return;
  }

  menu.id = 'menu-principale';
  var controllati = 'menu-principale';
  var utente = document.querySelector('.user-nav');
  if (utente) {
    utente.id = 'menu-utente';
    controllati += ' menu-utente';
  }

  var pulsante = document.createElement('button');
  pulsante.type = 'button';
  pulsante.className = 'menu-pulsante';
  pulsante.textContent = 'Menu';
  pulsante.setAttribute('aria-expanded', 'false');
  pulsante.setAttribute('aria-controls', controllati);
  testata.insertBefore(pulsante, menu);
  testata.classList.add('menu-chiuso');

  function chiudi() {
    testata.classList.add('menu-chiuso');
    pulsante.setAttribute('aria-expanded', 'false');
  }

  pulsante.addEventListener('click', function () {
    if (testata.classList.contains('menu-chiuso')) {
      testata.classList.remove('menu-chiuso');
      pulsante.setAttribute('aria-expanded', 'true');
    } else {
      chiudi();
    }
  });

  // il tasto Esc chiude il menu e riporta il focus sul pulsante
  document.addEventListener('keydown', function (evento) {
    if (evento.key === 'Escape' && !testata.classList.contains('menu-chiuso')) {
      chiudi();
      pulsante.focus();
    }
  });
});
