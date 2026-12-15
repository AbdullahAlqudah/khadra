import { describe, it, expect } from 'vitest';
import { formatMinor } from '../../utils/invoiceMoney.js';

describe('Invoice money formatting', () => {
    it('formats Jordanian dinar with three decimals', () => {
        expect(formatMinor('12500', 'JOD', 3)).toBe('12.500 JOD');
    });

    it('formats USD with two decimals', () => {
        expect(formatMinor('1250', 'USD', 2)).toBe('12.50 USD');
    });

    it('supports zero decimal currencies', () => {
        expect(formatMinor('1500', 'JPY', 0)).toBe('1,500 JPY');
    });

    it('preserves large integer amounts provided as strings', () => {
        expect(formatMinor('9007199254740993', 'JOD', 3))
            .toBe('9,007,199,254,740.993 JOD');
    });
});