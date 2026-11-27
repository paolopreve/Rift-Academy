// form_guida.js - controlli del form per scrivere o modificare una guida
// (usato da nuova_guida.php e modifica_guida.php)
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('form-guida');
  if (!form) {
    return;
  }

  function sceltaObbligatoria(valore) {
    return valore === '' ? 'Scegli una voce dall\'elenco.' : '';
  }
  function parteStrategia(valore) {
    return controllaLunghezza(valore, 10, 5000);
  }

  preparaForm(form, {
    title: function (valore) {
      return controllaLunghezza(valore, 5, 120);
    },
    champion_id: sceltaObbligatoria,
    role_id: sceltaObbligatoria,
    patch: function (valore) {
      if (valore === '') {
        return 'Questo campo è obbligatorio.';
      }
      if (!/^[0-9]{1,2}\.[0-9]{1,2}$/.test(valore)) {
        return 'Scrivi la patch nel formato 14.10.';
      }
      return '';
    },
    early_game: parteStrategia,
    mid_game: parteStrategia,
    teamfights: parteStrategia,
    mistakes: parteStrategia
  });
});
