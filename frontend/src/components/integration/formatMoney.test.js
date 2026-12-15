import { describe, it, expect } from 'vitest';
import { formatMoney } from './formatMoney';

describe('Unified finance money formatting', () => {
    it('formats Jordanian dinars', () => {
        expect(formatMoney('1250', 3, 'JOD')).toBe('1.250 JOD');
    });

    it('formats two decimal currencies', () => {
        expect(formatMoney('1250', 2, 'USD')).toBe('12.50 USD');
    });

    it('preserves large integer values', () => {
        expect(formatMoney('9007199254740993', 2, 'USD'))
            .toBe('90071992547409.93 USD');
    });

    it('formats zero decimal currencies', () => {
        expect(formatMoney('500', 0, 'JPY')).toBe('500 JPY');
    });

    it('does not invent missing amounts', () => {
        expect(formatMoney(null, 3, 'JOD')).toBe('—');
    });

    it('rejects invalid currency precision', () => {
        expect(formatMoney('500', -1, 'JOD')).toBe('—');
    });
});