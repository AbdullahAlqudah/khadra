import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import PlanBenefits from '../components/PlanBenefits';

const plan = {
    price_minor: '1250', currency: 'JOD', currency_decimals: 3, billing_interval: 'monthly',
    features: [
        { feature_code: 'ai_chat', feature_limit: 0 },
        { feature_code: 'reports', feature_limit: null },
    ],
};

describe('plan offer benefits', () => {
    it('does not present disabled features as unlimited and displays exact minor units', () => {
        render(<PlanBenefits plan={plan} ar={false} showPrice />);
        expect(screen.getByText('1.250 JOD / month')).toBeInTheDocument();
        expect(screen.getByText('Not included')).toBeInTheDocument();
        expect(screen.getByText('Unlimited')).toBeInTheDocument();
    });

    it('renders the Arabic benefit names and limits', () => {
        render(<PlanBenefits plan={plan} ar />);
        expect(screen.getByText('محادثات الذكاء الاصطناعي')).toBeInTheDocument();
        expect(screen.getByText('غير مشمول')).toBeInTheDocument();
        expect(screen.getByText('غير محدود')).toBeInTheDocument();
    });
});
