// Controlli del form della guida (nuova e modifica)
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('form-guida');
  if (!form) {
    return;
  }

  function controllaPatch(valore) {
    if (valore === '') {
      return 'Questo campo è obbligatorio.';
    }
    if (!/^[0-9]{1,2}\.[0-9]{1,2}$/.test(valore)) {
      return 'Scrivi la patch nel formato 14.10.';
    }
    return '';
  }

  function controllaStrategia(valore) {
    return controllaLunghezza(valore, 10, 5000);
  }

  preparaForm(form, {
    title: function (valore) { return controllaLunghezza(valore, 5, 120); },
    champion_id: controllaObbligatorio,
    role_id: controllaObbligatorio,
    patch: controllaPatch,
    early_game: controllaStrategia,
    mid_game: controllaStrategia,
    teamfights: controllaStrategia,
    mistakes: controllaStrategia
  });
});