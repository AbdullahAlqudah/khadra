import { render, screen, fireEvent } from '@testing-library/react';
import { expect, it, vi } from 'vitest';
import { ExpansionRows } from '../components/agriculture/AgriculturalExpansionPanel';

const row = {
    slug: 'fixture', name_en: 'Fungal example', name_ar: 'حالة تجريبية',
    status: 'existing', publication_status: 'draft', condition_public_id: 'fixture',
    reference_status: 'pending', reference_linked: true, reference_title: 'Reference',
    reference_url: 'https://extension.umn.edu/example',
    hosts: ['Cucumis sativus', 'Cucumis melo'], linked_hosts: 1, missing_hosts: ['Cucumis melo'],
};

it('shows host coverage and routes the reviewer to health conditions and references', () => {
    const browse = vi.fn();
    render(<ExpansionRows rows={[row]} group="conditions" ar={false} onBrowse={browse} />);
    expect(screen.getByText('Linked hosts: 1/2')).toBeInTheDocument();
    expect(screen.getByText('Missing hosts: Cucumis melo')).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: 'Review record' }));
    expect(browse).toHaveBeenCalledWith('conditions', 'Fungal example');
    fireEvent.click(screen.getByRole('button', { name: 'Review reference' }));
    expect(browse).toHaveBeenCalledWith('sources', 'Reference');
});

it('renders localized pending review information without a publish action', () => {
    render(<ExpansionRows rows={[row]} group="conditions" ar onBrowse={vi.fn()} />);
    expect(screen.getByText('حالة تجريبية')).toBeInTheDocument();
    expect(screen.getByText('النباتات المضيفة المرتبطة: 1/2')).toBeInTheDocument();
    expect(screen.queryByRole('button', { name: 'نشر' })).not.toBeInTheDocument();
});
