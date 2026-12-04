// Adapt the bundled documentation's alerts without modifying TiddlyWiki internals.
(function () {
    'use strict';

    var queue = Promise.resolve();
    var ready = document.readyState === 'loading'
        ? new Promise(function (resolve) {
            document.addEventListener('DOMContentLoaded', resolve, { once: true });
        })
        : Promise.resolve();

    window.alert = function (message) {
        var text = arguments.length ? String(message) : '';
        queue = queue.then(function () {
            return ready;
        }).then(function () {
            return Swal.fire({
                icon: 'info',
                text: text,
                confirmButtonText: 'OK'
            });
        }).catch(function (error) {
            console.error('Unable to display documentation alert:', error);
        });
    };
})();