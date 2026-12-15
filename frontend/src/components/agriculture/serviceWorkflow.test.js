import { describe, it, expect } from 'vitest';
import {
    requestActions,
    nextStage,
    nurseryActions,
} from './serviceWorkflow';

describe('Agricultural services workflow', () => {
    it('allows customer cancellation before acceptance', () => {
        expect(requestActions('requested')).toEqual(['cancel']);
    });

    it('allows accepting a quotation', () => {
        expect(requestActions('quoted')).toContain('accept');
    });

    it('prevents cancellation after acceptance', () => {
        expect(requestActions('accepted')).toEqual([]);
    });

    it('allows scheduling accepted requests', () => {
        expect(requestActions('accepted', true)).toEqual(['schedule']);
    });

    it('allows starting scheduled requests', () => {
        expect(requestActions('scheduled', true)).toEqual(['start']);
    });

    it('allows completing active requests', () => {
        expect(requestActions('in_progress', true)).toEqual(['complete']);
    });
});

describe('Nursery workflow', () => {
    it('follows the correct stage sequence', () => {
        expect(nextStage('propagation')).toBe('establishment');
        expect(nextStage('hardening')).toBe('ready');
    });

    it('has no stage after ready', () => {
        expect(nextStage('ready')).toBeNull();
    });

    it('prevents modifications to closed batches', () => {
        expect(nurseryActions({ status: 'closed' })).toEqual([]);
    });

    it('prevents closing immature batches with remaining plants', () => {
        expect(nurseryActions({
            status: 'active',
            stage: 'growing',
            initial_quantity: 100,
            lost_quantity: 5,
        })).not.toContain('close');
    });

    it('allows closing ready batches', () => {
        expect(nurseryActions({
            status: 'active',
            stage: 'ready',
            initial_quantity: 100,
            lost_quantity: 5,
        })).toContain('close');
    });

    it('allows closing fully lost batches without advancing', () => {
        expect(nurseryActions({
            status: 'active',
            stage: 'growing',
            initial_quantity: 100,
            lost_quantity: 100,
        })).toEqual(['observation', 'close']);
    });
});