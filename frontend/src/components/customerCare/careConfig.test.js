import { describe, it, expect } from 'vitest';
import { actionsFor, fieldsFor, customerResources } from './careConfig';

describe('Customer care configuration', () => {
    it('does not allow customers to create inspections', () => {
        expect(fieldsFor('inspections', false, false)).toEqual([]);
    });

    it('allows customer complaints', () => {
        expect(
            fieldsFor('tickets', false, false)
                .find(field => field.key === 'category')
                .options.some(option => option.value === 'complaint')
        ).toBe(true);
    });

    it('does not expose CRM to customers', () => {
        expect(customerResources).not.toContain('interactions');
    });

    it('requires inspection to start', () => {
        expect(actionsFor('inspections', 'scheduled'))
            .not.toContain('passed');
    });

    it('requires claim review before approval', () => {
        expect(actionsFor('claims', 'submitted'))
            .not.toContain('approved');
    });

    it('does not reopen closed tickets', () => {
        expect(actionsFor('tickets', 'closed')).toEqual([]);
    });
});