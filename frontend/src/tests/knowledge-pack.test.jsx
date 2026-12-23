import { render, screen, fireEvent } from '@testing-library/react';
import { expect, it, vi } from 'vitest';
import { KnowledgePackRows } from '../components/agriculture/KnowledgePackPanel';

it('shows draft and pending scientific review and navigates to the existing source workflow', () => {
    const browse = vi.fn();
    render(<KnowledgePackRows ar rows={[{
        scientific_name: 'Ocimum basilicum', name_en: 'Basil', name_ar: 'الريحان',
        status: 'existing', publication_status: 'draft', reference_status: 'pending',
        species_public_id: 'fixture', reference_linked: true,
        reference_title: 'Growing basil', reference_url: 'https://extension.umn.edu/fixture',
    }]} onBrowse={browse} />);
    expect(screen.getByText('النشر: مسودة')).toBeInTheDocument();
    expect(screen.getByText('المرجع: بانتظار المراجعة')).toBeInTheDocument();
    expect(screen.getByRole('link')).toHaveAttribute('rel', 'noopener noreferrer');
    fireEvent.click(screen.getByRole('button', { name: 'مراجعة المرجع' }));
    expect(browse).toHaveBeenCalledWith('sources', 'Growing basil');
});
