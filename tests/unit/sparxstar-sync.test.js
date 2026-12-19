import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../../src/js/sparxstar-sync.js', import.meta.url), 'utf8');

function createSync(requests) {
    const window = {
        SirusContext: { rest_url: '/wp-json', nonce: 'nonce' },
    };
    const fetch = async (_url, options) => {
        requests.push(JSON.parse(options.body));
        return {
            ok: true,
            json: async () => ({
                device_id: 'server-device',
                device_secret: 'server-secret',
                context_token: 'context-token',
            }),
        };
    };
    vm.runInNewContext(source, { window, fetch, console });
    return window.SPARXSTAR.Sync;
}

test('registration retains and resends server-issued credentials in the page', async () => {
    const requests = [];
    const sync = createSync(requests);
    await sync.sendIdentifyingSnapshot('visitor', null, null, {});
    await sync.sendIdentifyingSnapshot('changed-visitor', null, null, {});

    assert.equal(requests[0].device_id, '');
    assert.equal(requests[0].device_secret, '');
    assert.equal(requests[1].device_id, 'server-device');
    assert.equal(requests[1].device_secret, 'server-secret');
});

test('registration after a reload leaves credential recovery to the server session', async () => {
    const requests = [];
    await createSync(requests).sendIdentifyingSnapshot('visitor', null, null, {});
    await createSync(requests).sendIdentifyingSnapshot('changed-visitor', null, null, {});

    assert.equal(requests[1].device_id, '');
    assert.equal(requests[1].device_secret, '');
});
