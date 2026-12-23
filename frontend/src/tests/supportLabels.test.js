import { describe, expect, it } from 'vitest';
import { supportLabel } from '../utils/supportLabels';

describe('support status and notification labels', () => {
    it('distinguishes the customer and staff events in both languages', () => {
        expect(supportLabel('customer_replied', false)).toContain('assigned ticket');
        expect(supportLabel('staff_replied', true)).toBe('رد فريق الدعم على تذكرتك.');
        expect(supportLabel('waiting_customer', true)).toBe('بانتظار العميل');
    });
    it('handles missing or unknown statuses without inventing an event', () => {
        expect(supportLabel(null, false)).toBe('—');
        expect(supportLabel('future_status', false)).toBe('future_status');
    });
});
