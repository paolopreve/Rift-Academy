// commenti.js - controlli dei form nella pagina di una guida:
// il commento e le segnalazioni (ce n'è una per la guida e una per ogni commento)
document.addEventListener('DOMContentLoaded', function () {
  var formCommento = document.getElementById('form-commento');
  if (formCommento) {
    preparaForm(formCommento, {
      body: function (valore) {
        return controllaLunghezza(valore, 1, 2000);
      }
    });
  }

  var segnalazioni = document.querySelectorAll('.form-segnala');
  for (var i = 0; i < segnalazioni.length; i++) {
    var campo = segnalazioni[i].querySelector('input[name="reason"]');
    var controlli = {};
    controlli[campo.id] = function (valore) {
      return controllaLunghezza(valore, 5, 255);
    };
    preparaForm(segnalazioni[i], controlli);
  }
});
