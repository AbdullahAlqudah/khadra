import test from 'node:test';
import assert from 'node:assert/strict';

import {
    normalizeMonth,
    monthWindow,
    monthName,
    safeReferenceUrl,
    normalizePlantSlug,
    normalizePage,
} from '../src/utils/encyclopediaRules.js';

test('normalizes valid calendar months', () => {
    assert.equal(normalizeMonth(1), 1);
    assert.equal(normalizeMonth('12'), 12);
    assert.equal(normalizeMonth('03'), 3);
});

test('rejects invalid months', () => {
    for (const value of [
        null, undefined, true, false, 0, 13,
        -1, 1.5, '', '1e1', [], {},
    ]) {
        assert.equal(normalizeMonth(value), null);
    }
});

test('supports ordinary seasonal windows', () => {
    assert.deepEqual(monthWindow(3, 6), [3, 4, 5, 6]);
});

test('supports seasons crossing the end of the year', () => {
    assert.deepEqual(monthWindow(11, 2), [11, 12, 1, 2]);
});

test('supports a single documented month', () => {
    assert.deepEqual(monthWindow(4, 4), [4]);
});

test('does not invent missing season data', () => {
    assert.deepEqual(monthWindow(null, 5), []);
    assert.deepEqual(monthWindow(5, null), []);
    assert.deepEqual(monthWindow(0, 15), []);
});

test('formats localized month names', () => {
    assert.equal(monthName(1, 'en'), 'Jan');
    assert.ok(monthName(1, 'ar-JO'));
    assert.equal(monthName(15), null);
});

test('accepts valid scientific source links', () => {
    assert.equal(
        safeReferenceUrl('https://example.org/paper'),
        'https://example.org/paper'
    );
});

test('rejects unsafe and malformed reference links', () => {
    for (const value of [
        'javascript:alert(1)',
        'data:text/html,test',
        'ftp://example.org',
        '//example.org',
        'https://user:password@example.org',
        'invalid',
        null,
        {},
    ]) {
        assert.equal(safeReferenceUrl(value), null);
    }
});

test('validates shareable plant slugs', () => {
    assert.equal(normalizePlantSlug('olive-tree'), 'olive-tree');

    for (const value of [
        '../admin',
        'plant/test',
        '<script>',
        '',
        null,
        'a'.repeat(151),
    ]) {
        assert.equal(normalizePlantSlug(value), null);
    }
});

test('normalizes invalid pagination', () => {
    assert.equal(normalizePage('3'), 3);
    assert.equal(normalizePage(null), 1);
    assert.equal(normalizePage(-1), 1);
    assert.equal(normalizePage('invalid'), 1);
    assert.equal(normalizePage(2.5), 1);
});