import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../../assets/js/sirus-bootstrap.js', import.meta.url), 'utf8');

for (const root of ['/wp-json/', '/?rest_route=/']) {
    test('telemetry failures do not report themselves at ' + root, async () => {
        const sent = [];
        class XHR {
            open() {}
            send() {
                this.status = 500;
                this.readyState = 4;
                this.onreadystatechange();
            }
        }
        const window = {
            SirusContext: { device_id: 'device', session_id: 'session', rest_url: root },
            navigator: {},
            location: { pathname: '/' },
            document: { addEventListener() {} },
            addEventListener() {},
            XMLHttpRequest: XHR,
            async fetch(url, options) {
                if (options?.body) sent.push(options.body);
                return { ok: false, status: 500 };
            },
        };
        window.window = window;
        vm.runInNewContext(source, window);
        assert.equal(sent.length, 1); // Initial session event.
        sent.length = 0;
        const endpoint = root + 'sirus/v1/event';
        await window.fetch(endpoint);
        const xhr = new XHR();
        xhr.open('POST', endpoint);
        xhr.send();
        assert.equal(sent.length, 0);
        await window.fetch('/other?nonce=private');
        const other = new XHR();
        other.open('POST', '/other?nonce=private');
        other.send();
        assert.equal(sent.length, 2);
        assert.ok(sent.every((body) => !body.includes('private')));
    });
}
