import { describe, it, expect } from 'vitest';
import { actionsFor, fieldsFor, editable } from './platformConfig';

describe('Platform management', () => {
    it('allows publishing draft articles', () => {
        expect(actionsFor('entries', 'draft')).toContain('published');
    });

    it('does not publish archived content directly', () => {
        expect(actionsFor('entries', 'archived')).toEqual(['draft']);
    });

    it('does not change verified measurements', () => {
        expect(actionsFor('records', 'verified')).toEqual([]);
    });

    it('requires drafts for content editing', () => {
        expect(editable('entries', { status: 'published' })).toBe(false);
    });

    it('allows editing draft content', () => {
        expect(editable('entries', { status: 'draft' })).toBe(true);
    });

    it('loads organization choices from the API', () => {
        const fields = fieldsFor('records', false, {
            organizations: [{ id: 1, legal_name: 'Farm A' }],
        });

        expect(fields.find(f => f.key === 'organization_id').options)
            .toEqual([{ value: 1, label: 'Farm A' }]);
    });
});