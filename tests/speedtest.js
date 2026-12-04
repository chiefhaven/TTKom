const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const root = path.join(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const workers = [];
class WorkerStub {
    constructor(url) { this.url = url; this.messages = []; workers.push(this); }
    postMessage(message) { this.messages.push(message); }
    terminate() { this.terminated = true; }
}
const context = vm.createContext({
    document: { currentScript: { src: 'https://example.test/billing/system/plugin/speedtest.js' } },
    location: { href: 'https://example.test/billing/plugin/speedtest_clients' },
    URL, Worker: WorkerStub, console, setInterval: () => 1, clearInterval() {}
});
vm.runInContext(read('system/plugin/speedtest.js'), context);
const test = new context.Speedtest();
test.start();
assert.match(workers[0].url, /^https:\/\/example\.test\/billing\/system\/plugin\/speedtest_worker\.js\?r=/);
assert.equal(test.getState(), 3);
test.abort();
assert.equal(workers[0].messages.at(-1), 'abort');
workers[0].onmessage({ data: JSON.stringify({ testState: 5 }) });
assert.equal(test.getState(), 4);
assert.equal(workers[0].terminated, true);
test.start();
assert.equal(workers.length, 2);
workers[1].onmessage({ data: JSON.stringify({ testState: 4 }) });
assert.equal(test.getState(), 4);
assert.equal(workers[1].terminated, true);

const workerContext = vm.createContext({ addEventListener() {} });
vm.runInContext(read('system/plugin/speedtest_worker.js'), workerContext);
for (const parameter of ['url_dl', 'url_ul', 'url_ping', 'url_getIp']) {
    assert.match(workerContext.settings[parameter], /^speedtest_backend\.php\?action=/);
}
assert.equal(workerContext.settings.getIp_ispInfo, false);

for (const suffix of ['', '_b', '_c', '_d']) {
    const template = read(`system/plugin/ui/speedtest_clients${suffix}.tpl`);
    assert.ok(template.includes('src="{$app_url}/system/plugin/speedtest.js"'));
    // Execute all inline scripts against only elements actually in this template.
    const elements = {};
    const canvasContext = new Proxy({}, { get: () => () => {} });
    for (const match of template.matchAll(/id="([^"]+)"/g)) {
        elements[match[1]] = { style: {}, clientWidth: 200, clientHeight: 200, getContext: () => canvasContext };
    }
    const templateContext = vm.createContext({
        Speedtest: context.Speedtest, document: { getElementById: id => elements[id] || null },
        navigator: { userAgent: 'test' }, window: { requestAnimationFrame() {} },
        requestAnimationFrame() {}, setTimeout: callback => callback(), console
    });
    for (const script of template.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/g)) {
        vm.runInContext(script[1], templateContext);
    }
}
console.log('PASS: worker URLs, start/abort/restart, measurement endpoints and all template initialization');