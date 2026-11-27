// admin_campioni.js - controlli del form per aggiungere o modificare un campione
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('form-campione');
  if (!form) {
    return;
  }
  preparaForm(form, {
    name: function (valore) {
      return controllaLunghezza(valore, 1, 50);
    },
    image_path: function (valore) {
      if (valore === '') {
        return 'Questo campo è obbligatorio.';
      }
      if (!/^[A-Za-z0-9_.\/-]+$/.test(valore) || valore.charAt(0) === '/' || valore.indexOf('..') !== -1) {
        return 'Scrivi un percorso relativo, ad esempio images/champions/ahri.jpg.';
      }
      return '';
    }
  });
});
