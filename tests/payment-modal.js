// No real charges: exercise modal initialization and polling with fake responses.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const path = require('node:path');
const read = file => fs.readFileSync(path.join(__dirname, '..', file), 'utf8');
const tick = () => new Promise(resolve => setImmediate(resolve));

function fixture() {
    const ids = ['payment-confirmation-title', 'payment-confirmation-icon', 'payment-confirmation-phone',
        'payment-modal-status', 'payment-confirmation-reference', 'payment-confirmation-help',
        'payment-confirmation-check', 'payment-confirmation-dashboard', 'payment-confirmation-order'];
    const nodes = Object.fromEntries(ids.map(id => [id, { dataset: {}, style: {}, listeners: {},
        addEventListener(name, fn) { this.listeners[name] = fn; } }]));
    const responses = [], requests = [], timers = [], events = {}, modalEvents = {}, shown = [];
    class FormDataStub { set(name, value) { this[name] = value; } }
    const window = { addEventListener(name, fn) { events[name] = fn; }, location: { assign() { throw new Error('Modal must not redirect'); } } };
    const context = vm.createContext({
        window, FormData: FormDataStub, Date,
        document: { getElementById: id => nodes[id] || null, addEventListener: (name, fn) => fn() },
        $: selector => ({
            one(name, fn) { modalEvents[name] = fn; },
            on(name, fn) { modalEvents[name] = fn; },
            modal(action) { shown.push([selector, action]); if (selector === '#mobile-money-modal' && action === 'hide') modalEvents['hidden.bs.modal'](); }
        }),
        setTimeout(fn) { timers.push(fn); return fn; }, clearTimeout(fn) { const i = timers.indexOf(fn); if (i >= 0) timers.splice(i, 1); },
        fetch(url, options) { requests.push({ url, options }); const r = responses.shift(); return r instanceof Error ? Promise.reject(r) : Promise.resolve({ ok: true, json: async () => r }); }
    });
    vm.runInContext(read('ui/ui/scripts/paychangu-poll.js'), context);
    vm.runInContext(read('ui/ui/scripts/payment-modal.js'), context);
    return { nodes, window, responses, requests, timers, events, modalEvents, shown };
}

(async () => {
    for (const terminal of ['paid', 'failed', 'error']) {
        const f = fixture();
        f.responses.push({ status: 'pending', phone: '0999123456', reference: 'ref-21', poll_url: '/order/view/21/poll', order_url: '/order/view/21' });
        f.window.PayChanguPayment.submit({ action: '/order/buy/0/2' }, '0999123456');
        f.window.PayChanguPayment.submit({ action: '/order/buy/0/2' }, '0999123456');
        assert.equal(f.requests.length, 1, 'duplicate POST blocked');
        let prevented = false;
        f.modalEvents['hide.bs.modal']({ preventDefault() { prevented = true; } });
        assert.equal(prevented, true, 'initialization cannot be dismissed');
        await tick();
        assert.equal(f.nodes['payment-confirmation-title'].textContent, 'Payment Request Sent');
        assert.equal(f.nodes['payment-confirmation-order'].href, '/order/view/21');
        assert.equal(f.requests[0].options.body.payment_modal, '1');
        assert.equal(f.requests[0].options.headers['X-Requested-With'], 'XMLHttpRequest');
        f.responses.push({ status: 'pending', message: 'Waiting' });
        f.nodes['payment-confirmation-check'].listeners.click();
        assert.equal(f.requests.length, 2);
        f.nodes['payment-confirmation-check'].listeners.click();
        assert.equal(f.requests.length, 2, 'manual checks cannot overlap');
        await tick();
        assert.equal(f.timers.length, 1);
        f.responses.push({ status: terminal, message: 'Verified on server' });
        f.timers.shift()();
        await tick();
        assert.equal(f.nodes['payment-modal-status'].textContent, 'Verified on server');
        assert.equal(f.nodes['payment-confirmation-check'].disabled, true);
        assert.equal(f.nodes['payment-confirmation-dashboard'].style.display, terminal === 'paid' ? '' : 'none');
        assert.equal(f.timers.length, 0);
        assert.equal(f.window.PayChanguPayment.reopen(), terminal === 'error');
    }
    const lost = fixture();
    lost.responses.push(new Error('Network failure'));
    lost.window.PayChanguPayment.submit({ action: '/buy' }, '0888123456');
    await tick();
    assert.match(lost.nodes['payment-modal-status'].textContent, /do not pay twice/);
    lost.window.PayChanguPayment.submit({ action: '/buy' }, '0888123456');
    assert.equal(lost.requests.length, 1, 'uncertain initialization never resubmits');

    const rejected = fixture();
    rejected.responses.push({ status: 'failed', message: 'Provider rejected request', poll_url: '/poll', order_url: '/order' });
    rejected.window.PayChanguPayment.submit({ action: '/buy' }, '0999123456');
    await tick();
    assert.equal(rejected.nodes['payment-confirmation-title'].textContent, 'Payment Failed');
    assert.equal(rejected.timers.length, 0);
    const template = read('ui/ui/customer/selectGateway.tpl');
    assert.match(template, /<svg viewBox="0 0 48 48"/);
    assert.doesNotMatch(template, /fa-wallet/);
    assert.doesNotMatch(read('system/paymentgateway/payChangu.php'), /ðŸ/);
    console.log('PASS modal initiation, confirmation, failure, manual polling, duplicate protection and icons');
})();