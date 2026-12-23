import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { useAuthStore } from '../../stores/authStore';
import api from '../../services/api';

export function ExpansionRows({ rows, group, ar, onBrowse }) {
    const t = (en, arabic) => ar ? arabic : en;
    const states = {
        new: t('Candidate', 'مرشح'),
        existing: t('Existing record', 'سجل موجود'),
        possible_existing: t('Possible existing condition — review manually', 'قد تكون الحالة موجودة — راجعها'),
        identity_conflict: t('Identity conflict', 'تعارض في الهوية'),
        inactive_family: t('Inactive family', 'عائلة غير نشطة'),
        reference_conflict: t('Reference conflict', 'تعارض المرجع'),
        host_unavailable: t('Required host missing or inactive', 'النبات المضيف غير متاح أو غير نشط'),
        draft: t('Draft', 'مسودة'),
        pending: t('Pending review', 'بانتظار المراجعة'),
        published: t('Published', 'منشور'),
        verified: t('Verified', 'تم التحقق'),
    };
    const label = value => states[value] || value || t('Not recorded', 'غير مسجل');
    const health = group === 'conditions';
    return (
        <ul className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            {rows.map(row => (
                <li key={row.slug || row.scientific_name} className="rounded-xl border border-current/15 p-4 space-y-2 min-w-0">
                    <h4 className="font-semibold">{ar ? row.name_ar : row.name_en}</h4>
                    {!health && <p className="text-sm italic" dir="ltr">{row.scientific_name}</p>}
                    <p className="text-sm">{label(row.status)} · {label(row.publication_status)}</p>
                    <p className="text-sm">{t('Reference', 'المرجع')}: {label(row.reference_status)} · {row.reference_linked ? t('Linked', 'مرتبط') : t('Not linked', 'غير مرتبط')}</p>
                    {health && <div className="text-sm">
                        <p>{t('Linked hosts', 'النباتات المضيفة المرتبطة')}: {row.linked_hosts}/{row.hosts.length}</p>
                        <p dir="ltr" className="break-words">{row.hosts.join(' · ')}</p>
                        {row.missing_hosts.length > 0 && <p role="status">{t('Missing hosts', 'غير المتاحة')}: {row.missing_hosts.join(' · ')}</p>}
                    </div>}
                    <a href={row.reference_url} target="_blank" rel="noopener noreferrer" className="underline text-sm block break-words" dir="ltr">{row.reference_title}</a>
                    <div className="flex flex-wrap gap-2">
                        {(row.species_public_id || row.condition_public_id) && <button type="button" className="account-secondary" onClick={() => onBrowse(group, health ? row.name_en : row.scientific_name)}>{t('Review record', 'مراجعة السجل')}</button>}
                        {row.reference_status && <button type="button" className="account-secondary" onClick={() => onBrowse('sources', row.reference_title)}>{t('Review reference', 'مراجعة المرجع')}</button>}
                    </div>
                </li>
            ))}
        </ul>
    );
}

export default function AgriculturalExpansionPanel({ ar, onBrowse }) {
    const t = (en, arabic) => ar ? arabic : en;
    const [expanded, setExpanded] = useState(false);
    const [group, setGroup] = useState('conditions');
    const userId = useAuthStore(state => state.user?.id);
    const query = useQuery({
        queryKey: ['agriculture', 'expansion-pack', userId],
        queryFn: async () => (await api.get('/admin/agriculture/expansion-pack')).data.data,
        enabled: expanded && Boolean(userId),
        retry: false,
    });
    return (
        <section className="account-panel account-stack">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="font-bold text-lg">{t('Plant health and crop research', 'أبحاث المحاصيل وصحة النبات')}</h2>
                <button type="button" className="account-secondary" aria-expanded={expanded} onClick={() => setExpanded(!expanded)}>{expanded ? t('Hide review queue', 'إخفاء قائمة المراجعة') : t('Open review queue', 'فتح قائمة المراجعة')}</button>
            </div>
            {expanded && <>
                <p>{t('Confirm the scientific reference, plant identity, host range and local applicability before publishing. Symptoms alone are not a diagnosis.', 'تحقق من المرجع العلمي وهوية النبات والنطاق المضيف والملاءمة المحلية قبل النشر. الأعراض وحدها لا تكفي للتشخيص.')}</p>
                {query.isPending && <p role="status">{t('Loading research queue...', 'جارٍ تحميل قائمة الأبحاث...')}</p>}
                {query.isError && <p role="alert">{t('Research queue unavailable.', 'تعذر تحميل قائمة الأبحاث.')}</p>}
                {query.isSuccess && <>
                    <div className="flex flex-wrap gap-2">
                        {[
                            ['conditions', t('Health conditions', 'حالات صحة النبات'), query.data.health.rows.length],
                            ['species', t('Plant species', 'أنواع النباتات'), query.data.plants.rows.length],
                        ].map(([value, label, count]) => (
                            <button key={value} type="button" className="account-secondary" aria-pressed={group === value} onClick={() => setGroup(value)}>{label} ({count})</button>
                        ))}
                    </div>
                    <ExpansionRows rows={group === 'conditions' ? query.data.health.rows : query.data.plants.rows} group={group} ar={ar} onBrowse={onBrowse} />
                </>}
            </>}
        </section>
    );
}
