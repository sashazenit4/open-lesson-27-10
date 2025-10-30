BX.namespace('Otus.Helpers');

BX.Otus.Helpers = {
    redirectToExcel: function() {
        var url = window.location.href;
        if (url.indexOf('?') === -1) {
            // нет гет параметров, добавляем ?EXPORT_MODE=Y
            window.open(url + '?EXPORT_MODE=Y', '_self');
        } else {
            // параметры уже есть, добавляем &EXPORT_MODE=Y
            window.open(url + '&EXPORT_MODE=Y', '_self');
        }
    }
}
