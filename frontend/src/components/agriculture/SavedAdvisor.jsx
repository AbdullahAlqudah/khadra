import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { useAuthStore } from '../../stores/authStore';
import { growingAdvisorService } from '../../services/growingAdvisorService';
import GardenAdoption from './GardenAdoption';

export default function SavedAdvisor({ ar }) {
    const t = (en, arabic) => ar ? arabic : en;
    const auth = useAuthStore(state => state.status);
    const userId = useAuthStore(state => state.user?.id);
    const [open, setOpen] = useState(false);
    const [page, setPage] = useState(1);
    const [selected, setSelected] = useState(null);
    const history = useQuery({
        queryKey: ['advisor-history', userId, page],
        queryFn: () => growingAdvisorService.history(page),
        enabled: open && auth === 'authenticated',
        retry: false,
    });
    if (auth !== 'authenticated') return null;
    const session = history.data?.data?.find(row => row.public_id === selected);
    return (
        <section className="account-panel account-stack">
            <button type="button" className="account-secondary" aria-expanded={open} onClick={() => {
                setOpen(!open);
                if (!open) history.refetch();
            }}>{t('Saved assessments', 'التقييمات المحفوظة')}</button>
            {open && (
                <>
                    {history.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}
                    {history.isError && <p role="alert">{t('History unavailable.', 'السجل غير متاح.')}</p>}
                    {history.isSuccess && !history.data.data?.length && <p>{t('No saved assessments.', 'لا توجد تقييمات محفوظة.')}</p>}
                    {(history.data?.data || []).map(row => (
                        <button type="button" key={row.public_id} aria-pressed={selected === row.public_id}
                            className="account-secondary" onClick={() => setSelected(row.public_id)}>
                            {row.created_at?.slice(0, 10)} — {row.recommendations?.length || 0} {t('suggestions', 'توصيات')}
                        </button>
                    ))}
                    {(history.data?.last_page || 1) > 1 && (
                        <div className="kh-garden-actions">
                            <button type="button" className="account-secondary" disabled={page <= 1}
                                onClick={() => { setSelected(null); setPage(page - 1); }}>{t('Previous', 'السابق')}</button>
                            <button type="button" className="account-secondary" disabled={page >= history.data.last_page}
                                onClick={() => { setSelected(null); setPage(page + 1); }}>{t('Next', 'التالي')}</button>
                        </div>
                    )}
                    {session && (
                        <div className="kh-garden-grid">
                            {(session.recommendations || []).map(row => (
                                <article key={row.public_id} className="kh-garden-card">
                                    <strong>{ar ? row.name_ar : row.name_en}</strong>
                                    <p>{t('Original ranking', 'الترتيب الأصلي')}: {row.ranking_score}</p>
                                    <GardenAdoption key={session.public_id + row.public_id} species={row} session={session} ar={ar} />
                                </article>
                            ))}
                        </div>
                    )}
                </>
            )}
        </section>
    );
}
