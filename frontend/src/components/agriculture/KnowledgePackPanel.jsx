import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { useAuthStore } from '../../stores/authStore';
import api from '../../services/api';

export function KnowledgePackRows({ rows, ar, onBrowse }) {
    const t = (en, arabic) => ar ? arabic : en;
    const state = {
        new: t('Not imported', 'لم يستورد'),
        existing: t('Record present', 'السجل موجود'),
        identity_conflict: t('Existing identity differs', 'تعارض في الهوية'),
        inactive_family: t('Inactive family', 'العائلة غير نشطة'),
        reference_conflict: t('Reference conflict', 'تعارض في المرجع'),
        draft: t('Draft', 'مسودة'),
        pending: t('Pending review', 'بانتظار المراجعة'),
        verified: t('Verified', 'تم التحقق'),
        published: t('Published', 'منشور'),
    };
    const label = value => state[value] || value || t('Not recorded', 'غير مسجل');
    return (
        <ul className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            {rows.map(row => (
                <li key={row.scientific_name} className="rounded-xl border border-current/15 p-4 space-y-2">
                    <h3 className="font-semibold">{ar ? row.name_ar : row.name_en}</h3>
                    <p className="text-sm opacity-75" dir="ltr">{row.scientific_name}</p>
                    <p className="text-sm">{t('Inventory', 'السجل')}: {label(row.status)}</p>
                    <p className="text-sm">{t('Publication', 'النشر')}: {label(row.publication_status)}</p>
                    <p className="text-sm">{t('Reference', 'المرجع')}: {label(row.reference_status)}</p>
                    <p className="text-sm">{row.reference_linked ? t('Citation attached', 'المرجع مرتبط') : t('Citation not attached', 'المرجع غير مرتبط')}</p>
                    <a href={row.reference_url} target="_blank" rel="noopener noreferrer" className="text-green-700 underline block break-words" dir="ltr">{row.reference_title}</a>
                    <div className="flex flex-wrap gap-2">
                        {row.species_public_id && <button type="button" className="account-secondary" onClick={() => onBrowse('species', row.scientific_name)}>{t('Review species', 'مراجعة النبات')}</button>}
                        {row.reference_status && <button type="button" className="account-secondary" onClick={() => onBrowse('sources', row.reference_title)}>{t('Review reference', 'مراجعة المرجع')}</button>}
                    </div>
                </li>
            ))}
        </ul>
    );
}

export default function KnowledgePackPanel({ ar, onBrowse }) {
    const t = (en, arabic) => ar ? arabic : en;
    const [expanded, setExpanded] = useState(false);
    const userId = useAuthStore(state => state.user?.id);
    const query = useQuery({
        queryKey: ['agriculture', 'knowledge-pack', userId],
        queryFn: async () => (await api.get('/admin/agriculture/knowledge-pack')).data.data,
        enabled: expanded && Boolean(userId),
        retry: false,
    });
    const rows = query.data?.rows || [];
    return (
        <section className="account-panel account-stack">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="font-bold text-lg">{t('Curated plant knowledge', 'حزمة المعرفة النباتية')}</h2>
                <button type="button" aria-expanded={expanded} className="account-secondary" onClick={() => setExpanded(!expanded)}>
                    {expanded ? t('Hide review queue', 'إخفاء قائمة المراجعة') : t('Open review queue', 'فتح قائمة المراجعة')}
                </button>
            </div>
            {expanded && (
                <>
                    <p>{t('Review references first, then verify species and growing profiles. Existing records are not overwritten. Outdoor reference conditions require local specialist review before publication.', 'راجع المراجع أولاً ثم الأنواع النباتية وملفات النمو. لا تستبدل السجلات الحالية، وتحتاج ظروف الزراعة الخارجية إلى مراجعة اختصاصي محلي قبل النشر.')}</p>
                    {query.isPending && <p>{t('Loading review status...', 'جارٍ تحميل حالة المراجعة...')}</p>}
                    {query.isError && <p role="alert">{t('Review queue is unavailable.', 'تعذر تحميل قائمة المراجعة.')}</p>}
                    {query.isSuccess && <>
                        <p>{t('Candidates', 'الأنواع المرشحة')}: <strong>{rows.length}</strong> · {t('Linked citations', 'المراجع المرتبطة')}: <strong>{rows.filter(row => row.reference_linked).length}</strong></p>
                        <KnowledgePackRows rows={rows} ar={ar} onBrowse={onBrowse} />
                    </>}
                </>
            )}
        </section>
    );
}
