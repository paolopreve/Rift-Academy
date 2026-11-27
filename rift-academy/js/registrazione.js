// registrazione.js - controlli del form di registrazione
// (gli stessi controlli sono ripetuti in registrazione.php)
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('form-registrazione');
  if (!form) {
    return;
  }
  preparaForm(form, {
    username: function (valore) {
      if (valore === '') {
        return 'Questo campo è obbligatorio.';
      }
      if (!/^[A-Za-z0-9_]{3,30}$/.test(valore)) {
        return 'Usa da 3 a 30 caratteri: lettere, numeri o trattino basso (_).';
      }
      return '';
    },
    email: function (valore) {
      if (valore === '') {
        return 'Questo campo è obbligatorio.';
      }
      if (!/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i.test(valore)) {
        return 'Scrivi un indirizzo email valido, ad esempio nome@dominio.it.';
      }
      return '';
    },
    password: function (valore) {
      return controllaLunghezza(valore, 8, 100);
    },
    password2: function (valore) {
      if (valore === '') {
        return 'Questo campo è obbligatorio.';
      }
      if (valore !== document.getElementById('password').value.trim()) {
        return 'Le due password non coincidono.';
      }
      return '';
    }
  });
});
