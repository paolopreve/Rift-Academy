// login.js - controlli del form di accesso
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('form-login');
  if (!form) {
    return;
  }
  preparaForm(form, {
    username: controllaObbligatorio,
    password: controllaObbligatorio
  });
});
