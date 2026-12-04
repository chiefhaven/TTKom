// Offline browser polling regression: no live payment requests.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync(require('node:path').join(__dirname, '../ui/ui/scripts/paychangu-poll.js'), 'utf8');
const gatewaySource = fs.readFileSync(require('node:path').join(__dirname, '../system/paymentgateway/payChangu.php'), 'utf8');
assert.match(gatewaySource, /ui\/ui\/scripts\/paychangu-poll\.js/);
assert.doesNotMatch(gatewaySource, /ui\/ui\/scripts\/PayChangu-poll\.js/);
assert.match(gatewaySource, /id="paychangu-payment-status"/);
assert.doesNotMatch(gatewaySource, /id="PayChangu-payment-status"/);

function fixture() {
    const node = { dataset: { pollUrl: '/order/view/21/poll', orderUrl: '/order/view/21' }, textContent: '' };
    const timers = [], redirects = [], events = {};
    const responses = [];
    let now = 0;

    const fetchImpl = async () => {
        const next = responses.shift();
        if (!next) {
            return { ok: true, json: async () => ({ status: 'pending', message: 'Authorize on your phone' }) };
        }
        if (next instanceof Error) {
            throw next;
        }
        if (next.ok === false) {
            return { ok: false, json: async () => ({}) };
        }
        return {
            ok: true,
            json: async () => next.result,
        };
    };

    vm.runInNewContext(source, {
        document: { getElementById: () => node },
        fetch: fetchImpl,
        Date: { now: () => now },
        setTimeout: (fn, delay) => { assert.equal(delay, 5000); timers.push(fn); return fn; },
        clearTimeout: () => {},
        window: { location: { assign: url => redirects.push(url) }, addEventListener: (name, fn) => { events[name] = fn; } },
    });

    return {
        node,
        timers,
        redirects,
        events,
        now: value => { now = value; },
        queue: response => responses.push(response),
        advance: async () => {
            assert.ok(timers.length, 'pending timer is scheduled');
            const fn = timers.shift();
            fn();
            await new Promise(resolve => setImmediate(resolve));
            await Promise.resolve();
        },
    };
}

(async () => {
    for (const terminal of ['paid', 'failed']) {
        const test = fixture();
        test.queue({ result: { status: 'pending', message: 'Authorize on your phone' } });
        await test.advance();
        assert.equal(test.node.textContent, 'Authorize on your phone');
        test.queue({ result: { status: terminal } });
        await test.advance();
        assert.deepEqual(test.redirects, ['/order/view/21']);
        assert.equal(test.timers.length, 0);
    }

    for (const kind of ['http', 'json', 'network', 'timeout']) {
        const test = fixture();
        if (kind === 'network') {
            test.queue(new Error('network'));
        } else if (kind === 'timeout') {
            test.queue(new Error('timeout'));
        } else if (kind === 'http') {
            test.queue({ ok: false, result: { status: 'pending' } });
        } else {
            test.queue({ result: { status: 'pending', message: 'Authorize on your phone' } });
        }
        await test.advance();
        assert.equal(test.timers.length, 1);
        test.queue({ result: { status: 'pending', message: 'Still waiting' } });
        await test.advance();
        assert.equal(test.timers.length, 1);
    }

    const expired = fixture();
    expired.queue({ result: { status: 'pending', message: 'Authorize on your phone' } });
    await expired.advance();
    expired.now(300000);
    expired.queue({ result: { status: 'pending', message: 'Authorize on your phone' } });
    await expired.advance();
    assert.equal(expired.timers.length, 0);
    assert.match(expired.node.textContent, /Do not pay again/);

    const activation = fixture();
    activation.queue({ result: { status: 'error', message: 'Contact support' } });
    await activation.advance();
    assert.equal(activation.node.textContent, 'Contact support');
    assert.equal(activation.timers.length, 0);

    const closed = fixture();
    closed.events.pagehide();
    assert.equal(closed.timers.length, 1);
    console.log('PASS pending, paid, failed, retries, non-overlap, deadline, errors, and page cleanup');
})();