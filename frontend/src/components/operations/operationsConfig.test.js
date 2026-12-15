import { describe, it, expect } from 'vitest';
import { availableActions, resourceFields } from './operationsConfig';

describe('Operations configuration', () => {
    it('allows activation of a free subscription', () => {
        expect(availableActions('subscriptions', {
            status: 'pending',
            price_minor: 0,
        })).toEqual(['active']);
    });

    it('blocks activation of a paid subscription', () => {
        expect(availableActions('subscriptions', {
            status: 'pending',
            price_minor: 1000,
        })).toEqual([]);
    });

    it('blocks confirmation of unpaid paid rentals', () => {
        expect(availableActions('rentals', {
            status: 'requested',
            total_minor: 5000,
        })).toEqual(['cancelled']);
    });

    it('allows return of active rentals', () => {
        expect(availableActions('rentals', {
            status: 'active',
        })).toEqual(['returned']);
    });

    it('prevents transitions from completed maintenance', () => {
        expect(availableActions('maintenance', {
            status: 'completed',
        })).toEqual([]);
    });

    it('provides currency choices from the API', () => {
        const fields = resourceFields('plans', false, [
            { id: 1, code: 'JOD' },
        ]);

        expect(fields.find(f => f.key === 'currency_id').options)
            .toEqual([{ value: 1, label: 'JOD' }]);
    });
});