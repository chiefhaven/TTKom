(function () {
    'use strict';
    function start(status, onResult) {
    var pollUrl = status.dataset.pollUrl || status.getAttribute('data-poll-url');
    var orderUrl = status.dataset.orderUrl || status.getAttribute('data-order-url');
    if (!pollUrl || !orderUrl) return;

    var deadline = Date.now() + 5 * 60 * 1000;
    var stopped = false;
    var timer = null;
    var inFlight = false;

    function setMessage(message) {
        if (status) {
            status.textContent = message;
        }
    }

    function schedule() {
        if (stopped) return;
        if (Date.now() >= deadline) {
            setMessage('Automatic checking paused. You can still use Check for Payment or reopen this order. Do not pay again while confirmation is pending.');
            return;
        }
        clearTimeout(timer);
        timer = setTimeout(poll, 5000);
    }

    function poll() {
        if (stopped || inFlight) return;
        clearTimeout(timer);
        inFlight = true;

        fetch(pollUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        })
            .then(function (response) {
                if (!response || !response.ok) {
                    throw new Error('Request failed');
                }
                return response.json();
            })
            .then(function (result) {
                if (stopped) return;
                if (!result || !result.status) {
                    throw new Error('Invalid response');
                }

                setMessage(result.message || 'Waiting for payment confirmation.');

                if (result.status === 'paid' || result.status === 'failed') {
                    stopped = true;
                    if (onResult) onResult(result);
                    else window.location.assign(orderUrl);
                    return;
                }

                if (result.status === 'error') {
                    stopped = true;
                    if (onResult) onResult(result);
                    return;
                }

                schedule();
            })
            .catch(function () {
                if (stopped) return;
                setMessage('Unable to check payment right now. Retrying shortly.');
                schedule();
            }).then(function () { inFlight = false; });
    }

    function stop() { stopped = true; clearTimeout(timer); }
    window.addEventListener('pagehide', stop);
    schedule();
    return { stop: stop, check: poll };
    }
    window.PayChanguPoll = { start: start };
    var status = document.getElementById('paychangu-payment-status') || document.getElementById('PayChangu-payment-status');
    if (status) start(status);
}());