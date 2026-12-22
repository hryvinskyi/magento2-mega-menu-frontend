/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { it } from 'node:test';
import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { editing } from './editing.ts';
import { startReporting } from './reporting.ts';

it('blocks direct header search submission only in a preview, even without a submit event', (context) => {
    GlobalRegistrator.register({ url: 'https://shop.test/' });
    context.after(() => GlobalRegistrator.unregister());
    document.body.innerHTML = `<header><form action="/results">
        <input type="text" role="combobox" name="q" value="bags"><button type="submit">Search</button>
    </form></header>`;
    const form = document.querySelector('form');
    assert.ok(form);
    let submissions = 0;
    form.submit = () => { submissions++; };
    const start = () => startReporting(document, { postMessage() {} }, (reports) =>
        editing(window, { fragmentAddress: null, expired: false, addBlock: '' }, reports));
    start();
    form.submit();
    assert.equal(submissions, 1);
    const editor = document.createElement('script');
    editor.setAttribute('data-mm-editor', 'https://editor.test');
    document.body.append(editor);
    start();
    form.submit();
    assert.equal(submissions, 1);
});
