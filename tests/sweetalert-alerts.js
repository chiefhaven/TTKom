'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');

async function main() {
    const calls = [];
    const Swal = { fire: options => { calls.push(options); return Promise.resolve({ isConfirmed: true }); } };
    const editor = read('ui/ui/scripts/nicEdit.js');
    new vm.Script(editor);
    const context = vm.createContext({
        Swal,
        nicEditorAdvancedButton: { extend: definition => definition },
        nicEditors: { registerPlugin() {} }, nicPlugin: {},
        nicLinkOptions: {}, nicImageOptions: {}, nicUploadOptions: {}
    });
    for (const name of ['nicLinkButton', 'nicImageButton', 'nicUploadButton']) {
        const line = editor.split(/\r?\n/).find(line => line.startsWith('var ' + name + '='));
        vm.runInContext(line, context);
    }
    let removed = 0;
    assert.equal(context.nicLinkButton.submit.call({ inputs: { href: { value: '' } }, removePane() { removed++; } }), false);
    assert.equal(context.nicImageButton.submit.call({ inputs: { src: { value: 'http://' } }, removePane() { removed++; } }), false);
    assert.equal(removed, 0, 'Invalid URLs must not proceed with editing');
    context.nicUploadButton.onError.call({ removePane() { removed++; } }, '<b>Upload failed</b>');
    assert.equal(calls[2].text, '<b>Upload failed</b>');
    assert.equal(calls[2].icon, 'error');
    assert.equal(removed, 1);

    const scanner = read('scan/index.php');
    assert(scanner.indexOf('sweetalert2.all.min.js') < scanner.indexOf('src="qrcode.min.js"'));
    let success;
    const elements = {};
    const scanContext = vm.createContext({
        Swal, window: { location: { search: '' } }, escape, unescape,
        setTimeout: fn => fn(),
        document: {
            readyState: 'complete',
            getElementById: id => elements[id] || (elements[id] = { addEventListener(type, callback) { this[type] = callback; } })
        },
        Html5QrcodeScanner: function () { this.render = callback => { success = callback; }; }
    });
    vm.runInContext(scanner.match(/<script>\s*([\s\S]*?)<\/script>/)[1], scanContext);
    elements['camera-button'].click();
    success('<img src=x onerror=bad()>');
    assert.equal(calls[3].text, '<img src=x onerror=bad()>');
    assert.equal(calls[3].html, undefined, 'Scanned text must not be interpreted as HTML');
    success('<img src=x onerror=bad()>');
    assert.equal(calls.length, 4, 'Duplicate scan results must remain suppressed');
    success('https://example.test/');
    assert.equal(scanContext.window.location, 'https://example.test/');

    const pending = [];
    const shown = [];
    let ready;
    const docs = vm.createContext({
        window: {}, console,
        document: { readyState: 'loading', addEventListener(event, fn) { ready = fn; } },
        Swal: { fire(options) { shown.push(options); return new Promise(resolve => pending.push(resolve)); } }
    });
    vm.runInContext(read('ui/ui/scripts/docs-alerts.js'), docs);
    docs.window.alert('First');
    docs.window.alert('Second');
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(shown.length, 0, 'Documentation alerts must wait for the body');
    ready();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(shown.length, 1);
    assert.equal(shown[0].text, 'First');
    pending.shift()({ isConfirmed: true });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(shown.length, 2, 'Documentation alerts must be queued, not overwritten');
    assert.equal(shown[1].text, 'Second');
    pending.shift()({ isConfirmed: true });
    const footer = read('ui/ui/customer/footer.tpl');
    const customerScript = footer.match(/\{literal\}\s*<script>([\s\S]*?)<\/script>\s*\{\/literal\}/)[1];
    const confirmations = [];
    const resolutions = [];
    const timers = [];
    const submitButton = { innerHTML: 'Buy', disabled: false, addEventListener(type, fn) { this.listener = fn; } };
    const jquery = element => ({
        ready: fn => fn(),
        html: value => { element.innerHTML = value; },
        prop: (name, value) => { element[name] = value; }
    });
    const customer = vm.createContext({
        $: jquery,
        document: { querySelectorAll: selector => selector === 'button[type="submit"]' ? [submitButton] : [] },
        setTimeout: (fn, delay) => timers.push({ fn, delay }),
        Swal: { fire(options) { confirmations.push(options); return new Promise(resolve => resolutions.push(resolve)); } }
    });
    vm.runInContext(customerScript, customer);
    let purchases = 0;
    const message = 'Buy this? your active package will be overwrite';
    const link = {
        innerHTML: 'Buy',
        click() { if (customer.ask(this, message)) purchases++; },
        removeAttribute() {}
    };
    assert.equal(customer.ask(link, message), false);
    assert.equal(customer.ask(link, message), false);
    assert.equal(confirmations.length, 1, 'Repeated clicks must not duplicate the confirmation');
    assert.equal(confirmations[0].text, message);
    assert.equal(confirmations[0].showCancelButton, true);
    resolutions.shift()({ isDismissed: true });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(purchases, 0, 'Cancel must not buy a package');
    assert.equal(customer.ask(link, message), false);
    resolutions.shift()({ isConfirmed: true });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(purchases, 1, 'Continue must replay the purchase exactly once');
    assert.equal(confirmations.length, 2, 'Confirmed replay must not prompt again');

    let submissions = 0;
    submitButton.name = 'send';
    submitButton.value = 'balance';
    submitButton.removeAttribute = name => { submitButton[name] = false; };
    submitButton.click = function () {
        const allowed = customer.ask(this, message);
        this.listener.call(this, { defaultPrevented: !allowed });
        if (allowed) {
            assert.equal(this.name, 'send');
            assert.equal(this.value, 'balance');
            submissions++;
        }
    };
    submitButton.click();
    assert.equal(submitButton.innerHTML, 'Buy', 'Pending confirmation must not show a spinner');
    assert.equal(timers.filter(timer => timer.delay === 100).length, 0, 'Pending button must not be disabled');
    resolutions.shift()({ isConfirmed: true });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(submissions, 1, 'Confirmed form click must preserve the submitter');
    assert.equal(submitButton.innerHTML, '<span class="loading"></span>');
    console.log('PASS: Purchase cancellation, confirmation, duplicate prevention and form submitter preservation');
    console.log('PASS: SweetAlert2 editor validation, scanner results/redirects, documentation readiness and queue');
}

main().catch(error => { console.error(error); process.exitCode = 1; });