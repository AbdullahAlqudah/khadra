import { render, screen } from '@testing-library/react';
import { expect, it } from 'vitest';
import { PlanProgress } from '../components/agriculture/GardenPlanPanel';

const plan = {
    species_currently_published: true,
    species_unchanged: true,
    tasks: [
        { public_id: 'a', step_key: 'baseline', status: 'completed', due_on: '2026-12-16' },
        { public_id: 'b', step_key: 'week_one', status: 'pending', due_on: '2026-12-23' },
        { public_id: 'c', step_key: 'week_two', status: 'cancelled', due_on: '2026-12-30' },
    ],
};

it('counts only completed milestones, not cancelled tasks', () => {
    render(<PlanProgress plan={plan} ar={false} />);
    expect(screen.getByText('1/3')).toBeInTheDocument();
    expect(screen.getByRole('progressbar')).toHaveAttribute('value', '1');
    expect(screen.getByText('Baseline observation')).toBeInTheDocument();
});

it('warns in Arabic when the original scientific evidence is no longer current', () => {
    render(<PlanProgress plan={{ ...plan, advisor_profile_current: false }} ar />);
    expect(screen.getByRole('alert')).toHaveTextContent('راجع الخطة');
    expect(screen.getByText('الملاحظة الأولية')).toBeInTheDocument();
});
