// Offline browser polling regression: no live payment requests.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync(require('node:path').join(__dirname, '../ui/ui/scripts/paychangu-poll.js'), 'utf8');

function fixture() {
    const node = { dataset: { pollUrl: '/order/view/21/poll', orderUrl: '/order/view/21' }, textContent: '' };
    const timers = [], requests = [], redirects = [], events = {};
    let now = 0;
    class Request {
        open(method, url) { this.method = method; this.url = url; }
        setRequestHeader() {}
        send() { requests.push(this); }
    }
    vm.runInNewContext(source, {
        document: { getElementById: () => node }, XMLHttpRequest: Request,
        Date: { now: () => now },
        setTimeout: (fn, delay) => { assert.equal(delay, 5000); timers.push(fn); },
        window: { location: { assign: url => redirects.push(url) }, addEventListener: (name, fn) => { events[name] = fn; } },
    });
    return {
        node, timers, requests, redirects, events,
        advance: () => { assert.ok(timers.length); timers.shift()(); },
        now: value => { now = value; },
        respond: (status, result) => {
            const request = requests.at(-1);
            request.status = status;
            request.responseText = typeof result === 'string' ? result : JSON.stringify(result);
            request.onload();
        },
    };
}

for (const terminal of ['paid', 'failed']) {
    const test = fixture();
    test.advance();
    assert.equal(test.requests[0].method, 'GET');
    assert.equal(test.requests[0].url, '/order/view/21/poll');
    assert.equal(test.timers.length, 0, 'no overlapping requests');
    test.respond(200, { status: 'pending', message: 'Authorize on your phone' });
    assert.equal(test.node.textContent, 'Authorize on your phone');
    test.advance();
    test.respond(200, { status: terminal });
    assert.deepEqual(test.redirects, ['/order/view/21']);
    assert.equal(test.timers.length, 0);
}
for (const kind of ['http', 'json', 'network', 'timeout']) {
    const test = fixture();
    test.advance();
    if (kind === 'network') test.requests[0].onerror();
    else if (kind === 'timeout') test.requests[0].ontimeout();
    else test.respond(kind === 'http' ? 503 : 200, '<html>Login page</html>');
    assert.equal(test.timers.length, 1);
    test.advance();
    test.respond(200, { status: 'pending' });
    assert.equal(test.timers.length, 1);
}
const expired = fixture();
expired.advance();
expired.now(300000);
expired.respond(200, { status: 'pending' });
assert.equal(expired.timers.length, 0);
assert.match(expired.node.textContent, /Do not pay again/);
const activation = fixture();
activation.advance();
activation.respond(200, { status: 'error', message: 'Contact support' });
assert.equal(activation.node.textContent, 'Contact support');
assert.equal(activation.timers.length, 0);
const closed = fixture();
closed.events.pagehide();
closed.advance();
assert.equal(closed.requests.length, 0);
console.log('PASS pending, paid, failed, retries, non-overlap, deadline, errors, and page cleanup');