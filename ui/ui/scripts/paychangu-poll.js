(function () {
    'use strict';
    var status = document.getElementById('paychangu-payment-status');
    if (!status) return;
    var deadline = Date.now() + 5 * 60 * 1000;
    var stopped = false;

    function schedule() {
        if (stopped) return;
        if (Date.now() >= deadline) {
            status.textContent = 'Automatic checking paused. You can still use Check for Payment or reopen this order. Do not pay again while confirmation is pending.';
            return;
        }
        setTimeout(poll, 5000);
    }

    function poll() {
        if (stopped) return;
        // Schedule after completion so slow requests never overlap.
        var request = new XMLHttpRequest();
        request.open('GET', status.dataset.pollUrl, true);
        request.timeout = 75000;
        request.setRequestHeader('Accept', 'application/json');
        request.onload = function () {
            if (stopped) return;
            try {
                if (request.status < 200 || request.status >= 300) throw new Error('Request failed');
                var result = JSON.parse(request.responseText);
                if (!result || !result.status) throw new Error('Invalid response');
                status.textContent = result.message || 'Waiting for payment confirmation.';
                if (result.status === 'paid' || result.status === 'failed') {
                    stopped = true;
                    window.location.assign(status.dataset.orderUrl);
                    return;
                }
                if (result.status === 'error') {
                    stopped = true;
                    return;
                }
            } catch (error) {
                status.textContent = 'Unable to check payment right now. Retrying shortly.';
            }
            schedule();
        };
        request.onerror = request.ontimeout = function () {
            if (stopped) return;
            status.textContent = 'Unable to check payment right now. Retrying shortly.';
            schedule();
        };
        request.send();
    }

    window.addEventListener('pagehide', function () { stopped = true; });
    schedule();
}());