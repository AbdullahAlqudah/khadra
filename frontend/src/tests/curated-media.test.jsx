import { render, screen } from '@testing-library/react';
import { expect, it } from 'vitest';
import CatalogGallery from '../components/media/CatalogGallery';

const image = {
    public_id: 'fixture',
    alt_ar: 'نبات',
    alt_en: 'Plant',
    url: '/photo',
    thumbnail_url: '/thumb',
    credit: 'Photographer | https://commons.wikimedia.org/wiki/File:Plant.jpg',
    rights: 'CC BY-SA 4.0 | https://creativecommons.org/licenses/by-sa/4.0/ | Resized and converted to WebP',
};

it('shows source and license links in a gallery detail', () => {
    render(<CatalogGallery images={[image]} detail plant ar={false} />);
    expect(screen.getByRole('link', { name: 'Source' })).toHaveAttribute('href', 'https://commons.wikimedia.org/wiki/File:Plant.jpg');
    expect(screen.getByRole('link', { name: 'CC BY-SA 4.0' })).toHaveAttribute('href', 'https://creativecommons.org/licenses/by-sa/4.0/');
});

it('uses textual attribution in a plant card without nested links', () => {
    render(<CatalogGallery images={[image]} plant ar={false} />);
    expect(screen.getByText('Photographer · CC BY-SA 4.0')).toBeInTheDocument();
    expect(screen.queryByRole('link')).not.toBeInTheDocument();
});

it('keeps untrusted URLs as plain text', () => {
    render(<CatalogGallery images={[{ ...image, credit: 'Photographer | javascript:alert(1)' }]} detail ar={false} />);
    expect(screen.queryByRole('link')).not.toBeInTheDocument();
});
