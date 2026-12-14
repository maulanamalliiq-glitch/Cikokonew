const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../cpanel/assets/cikoko-home-data.js'), 'utf8');
const origin = 'https://cikoko.test';

function node() {
    return {
        children: [],
        hidden: true,
        append(...children) { this.children.push(...children); },
        replaceChildren(...children) { this.children = children; },
        setAttribute() {},
        addEventListener() {},
    };
}

async function render(responses, endpoint = '/api/services') {
    const values = node();
    const status = node();
    const services = node();
    services.dataset = {csServices: endpoint};
    services.children = [{textContent: 'Katalog lokal'}];
    const bank = {
        dataset: {csBank: '/api/bank'},
        querySelector: selector => selector.startsWith('[') ? status : values,
    };
    const requested = [];
    vm.runInNewContext(script, {
        URL, AbortController, Intl, setTimeout, clearTimeout,
        location: {href: origin + '/', origin},
        document: {
            querySelector: selector => selector === '[data-cs-bank]' ? bank : services,
            createElement: () => node(),
        },
        fetch: async url => {
            requested.push(url.href);
            const result = responses[url.pathname];
            return {ok: Boolean(result), json: async () => result};
        },
    });
    await new Promise(resolve => setImmediate(resolve));
    return {values, status, services, requested};
}

(async () => {
    const result = await render({
        '/api/bank': {ok: true, year: 2026, totals: {
            weight_kg: '12.500', amount_rp: 25000, entries: 2,
        }},
        '/api/services': {ok: true, items: [
            {title: 'Pengantar RT/RW', url: 'https://cikoko.test/surat', active: true},
            {title: 'Draf', url: 'https://cikoko.test/draf', active: false},
            {title: 'Informasi', url: 'javascript:void(0)', active: true},
        ]},
    });
    assert.equal(result.values.hidden, false);
    assert.equal(result.values.children[0].children[1].textContent, '12,5 kg');
    assert.equal(result.values.children[1].children[1].textContent, 'Rp 25.000');
    assert.equal(result.services.children.length, 2);
    assert.equal(result.services.children[0].href, origin + '/surat');
    assert.equal(result.services.children[1].href, undefined);
    const fail = await render({}, 'https://other.test/api/services');
    assert.equal(fail.values.hidden, true);
    assert.match(fail.status.textContent, /belum tersedia/);
    assert.equal(fail.services.children[0].textContent, 'Katalog lokal');
    assert.deepEqual(fail.requested, [origin + '/api/bank']);
    console.log('PASS: shared homepage APIs, Indonesian formatting, and safe website fallback.');
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
