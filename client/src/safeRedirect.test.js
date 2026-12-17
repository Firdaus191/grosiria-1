import assert from 'node:assert/strict';
import test from 'node:test';
import { getSafeRedirectPath } from './safeRedirect.js';

const origin = 'http://localhost:5173';

test('allows same-origin paths with query and hash', () => {
    assert.equal(getSafeRedirectPath('/orders?page=2#latest', origin), '/orders?page=2#latest');
});

test('rejects protocol-relative and normalized external URLs', () => {
    assert.equal(getSafeRedirectPath('//attacker.example', origin), '/');
    assert.equal(getSafeRedirectPath('///attacker.example', origin), '/');
    assert.equal(getSafeRedirectPath('/\\attacker.example', origin), '/');
});

test('rejects absolute URLs and non-path values', () => {
    assert.equal(getSafeRedirectPath('https://attacker.example', origin), '/');
    assert.equal(getSafeRedirectPath(null, origin), '/');
});
