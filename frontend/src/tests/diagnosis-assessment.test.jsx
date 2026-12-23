import { render, screen } from '@testing-library/react';
import { it, expect } from 'vitest';
import { DiagnosisAssessment } from '../components/ai/DiagnosisAnalysisPanel';

const result = {
    assessment: 'possible_issue',
    observations: ['Yellow areas'],
    possible_causes: ['Water stress'],
    next_steps: ['Check moisture'],
    missing_information: [],
    knowledge_references: [{ title: 'Verified related reference' }],
};

it('presents preliminary evidence and clearly distinguishes references from diagnosis', () => {
    render(<DiagnosisAssessment result={result} ar={false} />);
    expect(screen.getByText('Possible plant issue')).toBeInTheDocument();
    expect(screen.getByText('Water stress')).toBeInTheDocument();
    expect(screen.getByRole('note')).toHaveTextContent('not a confirmed diagnosis');
    expect(screen.getByText('Verified related reference')).toBeInTheDocument();
});

it('presents the same assessment and warning in Arabic', () => {
    render(<DiagnosisAssessment result={result} ar />);
    expect(screen.getByText('مشكلة نباتية محتملة')).toBeInTheDocument();
    expect(screen.getByRole('note')).toHaveTextContent('ليس تشخيصاً مؤكداً');
});
