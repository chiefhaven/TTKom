// Offline DOM fixture for the script embedded in the Smarty selection template.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const template = fs.readFileSync(require('node:path').join(__dirname, '../ui/ui/customer/selectGateway.tpl'), 'utf8');
const script = template.match(/<script>([\s\S]*?)<\/script>/)[1];

function fixture(customerPhone) {
    const nodes = {};
    for (const id of ['payment-method-form', 'gateway', 'payment-phone', 'paychangu-phone', 'mobile-money-title', 'mobile-money-form']) {
        nodes[id] = { value: '', dataset: {}, handlers: {}, addEventListener(name, handler) { this.handlers[name] = handler; } };
    }
    nodes['paychangu-phone'].dataset.customerPhone = customerPhone;
    nodes['paychangu-phone'].focus = () => {};
    nodes['payment-method-form'].requestSubmit = () => { nodes.submitted = true; };
    nodes['mobile-money-form'].reportValidity = () => true;
    const cards = ['airtel', 'mpamba', 'other'].map(method => ({
        dataset: { gateway: method === 'other' ? 'other' : 'payChangu_' + method, label: method === 'airtel' ? 'Airtel money' : 'TNM Mpamba' },
        addEventListener(name, handler) { this.click = handler; },
    }));
    let modalOpened = false;
    vm.runInNewContext(script, {
        window: { PayChanguPayment: { reopen: () => false, submit: () => { nodes.submitted = true; } } },
        document: {
            getElementById: id => nodes[id], querySelectorAll: () => cards,
            addEventListener: (name, handler) => handler(),
        },
        $: () => ({ modal() { modalOpened = true; }, on() {} }),
    });
    return { nodes, cards, opened: () => modalOpened };
}

for (const [number, airtel, tnm] of [
    ['265888123456', '', '265888123456'],
    ['+265999123456', '+265999123456', ''],
    ['265999123456', '265999123456', ''],
    ['', '', ''], ['0999123456', '', ''], ['26588123', '', ''],
]) {
    const test = fixture(number);
    test.cards[0].click();
    assert.equal(test.nodes['paychangu-phone'].value, airtel);
    assert.equal(test.nodes['mobile-money-title'].textContent, 'Airtel money');
    assert.equal(test.opened(), true);
    test.nodes['paychangu-phone'].value = '0999123456';
    test.nodes['mobile-money-form'].handlers.submit.call(test.nodes['mobile-money-form'], { preventDefault() {} });
    assert.equal(test.nodes['payment-phone'].value, '0999123456');
    assert.equal(test.nodes.gateway.value, 'payChangu_airtel');
    assert.equal(test.nodes.submitted, true);
    test.cards[1].click();
    assert.equal(test.nodes['paychangu-phone'].value, tnm);
    assert.equal(test.nodes['payment-phone'].value, '');
    assert.equal(test.nodes['mobile-money-title'].textContent, 'TNM Mpamba');
}
const other = fixture('265888123456');
other.cards[2].click();
assert.equal(other.nodes.submitted, true);
assert.equal(other.opened(), false);
console.log('PASS provider cards, modal, prefix prefilling, switching, and submission');