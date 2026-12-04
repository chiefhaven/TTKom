(function () {
    'use strict';
    var active = false;
    var initializing = false;
    var poller = null;
    var orderHistoryUrl = null;
    function node(id) { return document.getElementById(id); }
    function show() { $('#payment-confirmation-modal').modal('show'); }

    function finish(result) {
        var paid = result.status === 'paid';
        // Activation errors still require support; never offer another payment.
        active = result.status === 'error';
        node('payment-confirmation-title').textContent = paid ? 'Payment Confirmed' : (active ? 'Payment Needs Attention' : 'Payment Failed');
        node('payment-confirmation-icon').className = 'payment-confirmation-icon ' + (paid ? 'is-paid' : 'is-failed');
        node('payment-modal-status').textContent = result.message || (paid ? 'Your payment has been confirmed.' : 'Payment was not completed.');
        node('payment-confirmation-help').textContent = paid ? 'Your payment is complete. You can continue to your dashboard.' : 'View your order for details. Contact support if your account was charged.';
        node('payment-confirmation-check').disabled = true;
        node('payment-confirmation-dashboard').style.display = paid ? '' : 'none';
    }

    window.PayChanguPayment = {
        reopen: function () { if (!active) return false; show(); return true; },
        submit: function (form, phone) {
            if (active) { show(); return; }
            active = true;
            initializing = true;
            if (!orderHistoryUrl) orderHistoryUrl = node('payment-confirmation-order').href;
            node('payment-confirmation-order').href = orderHistoryUrl;
            if (poller) poller.stop();
            poller = null;
            node('payment-confirmation-title').textContent = 'Sending Payment Request';
            node('payment-confirmation-icon').className = 'payment-confirmation-icon';
            node('payment-confirmation-phone').textContent = phone;
            node('payment-modal-status').textContent = 'Please wait. Sending your Mobile Money request…';
            node('payment-confirmation-reference').textContent = '';
            node('payment-confirmation-help').textContent = 'Authorize the request on your phone. Do not pay again while confirmation is pending.';
            node('payment-confirmation-check').disabled = true;
            node('payment-confirmation-dashboard').style.display = 'none';
            var body = new FormData(form);
            body.set('payment_modal', '1');
            // Wait until the phone modal finishes closing to avoid stacked backdrops.
            var phoneModal = $('#mobile-money-modal');
            phoneModal.one('hidden.bs.modal', show);
            phoneModal.modal('hide');
            fetch(form.action, {
                method: 'POST', body: body, credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) {
                if (!response.ok || response.redirected) throw new Error('Unexpected payment response');
                return response.json();
            }).then(function (result) {
                if (!result || !result.poll_url || !result.order_url || !['pending', 'failed'].includes(result.status)) {
                    throw new Error('Invalid payment response');
                }
                node('payment-confirmation-order').href = result.order_url;
                node('payment-confirmation-reference').textContent = result.reference ? 'Payment Reference: ' + result.reference : '';
                node('payment-confirmation-phone').textContent = result.phone || phone;
                node('payment-modal-status').textContent = result.message || 'Waiting for confirmation.';
                if (result.status === 'failed') { finish(result); return; }
                node('payment-confirmation-title').textContent = 'Payment Request Sent';
                var status = node('payment-modal-status');
                status.dataset.pollUrl = result.poll_url;
                status.dataset.orderUrl = result.order_url;
                poller = window.PayChanguPoll.start(status, finish);
                node('payment-confirmation-check').disabled = false;
            }).catch(function () {
                // A lost response may still mean a request was sent: do not auto-retry POST.
                node('payment-confirmation-title').textContent = 'Payment Status Unavailable';
                node('payment-modal-status').textContent = 'Unable to confirm whether the request was sent. View your order history before trying again; do not pay twice.';
            }).then(function () { initializing = false; });
        }
    };
    document.addEventListener('DOMContentLoaded', function () {
        $('#payment-confirmation-modal').on('hide.bs.modal', function (event) {
            if (initializing) event.preventDefault();
        });
        node('payment-confirmation-check').addEventListener('click', function () {
            if (poller) poller.check();
        });
    });
}());