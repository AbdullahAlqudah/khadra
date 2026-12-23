import { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useAuthStore } from '../../stores/authStore';
import api from '../../services/api';
import { initializeCsrf } from '../../services/csrfService';

const endpoint = '/admin/catalog-media/curated-plants';

export default function CuratedPlantMediaPanel({ ar, onBrowse }) {
    const t = (en, arabic) => ar ? arabic : en;
    const userId = useAuthStore(state => state.user?.id);
    const [expanded, setExpanded] = useState(false);
    const [confirmed, setConfirmed] = useState(false);
    const [busy, setBusy] = useState(false);
    const [notice, setNotice] = useState('');
    const client = useQueryClient();
    const key = ['curated-plant-media', userId];
    const query = useQuery({
        queryKey: key, enabled: expanded && Boolean(userId), retry: false,
        queryFn: async () => (await api.get(endpoint)).data.data,
    });
    const rows = query.data?.rows || [];
    const ready = rows.filter(row => row.status === 'available' && row.cached);
    const status = {
        available: t('Ready to import', 'جاهزة للاستيراد'),
        draft: t('Draft', 'مسودة'),
        published: t('Published image', 'صورة منشورة'),
        hidden: t('Hidden image', 'صورة مخفية'),
        identity_unavailable: t('Plant identity unavailable', 'هوية النبات غير متاحة'),
    };

    async function runImport(items) {
        if (!confirmed || busy || !items.length) return;
        setBusy(true);
        setNotice('');
        let created = 0;
        let skipped = 0;
        let failed = 0;
        try {
            await initializeCsrf();
            for (const row of items) {
                try {
                    const { data } = await api.post(`${endpoint}/${row.key}`, { confirmed: true });
                    if (data.data?.created) created += 1;
                    else skipped += 1;
                    await client.invalidateQueries({ queryKey: ['catalog-media', 'plant', row.plant_public_id] });
                } catch {
                    failed += 1;
                }
                setNotice(t(
                    `Imported: ${created} · Existing: ${skipped} · Failed: ${failed}`,
                    `استوردت: ${created} · موجودة: ${skipped} · تعذرت: ${failed}`,
                ));
            }
        } catch {
            setNotice(t('Unable to initialize the secure session. Sign in again if required.', 'تعذر تهيئة الجلسة الآمنة. سجل الدخول مجدداً عند الحاجة.'));
        } finally {
            await query.refetch();
            setBusy(false);
            setConfirmed(false);
        }
    }

    return (
        <section className="account-panel account-stack">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="font-bold text-lg">{t('Botanical image collection', 'مجموعة الصور النباتية')}</h2>
                <button type="button" className="account-secondary" aria-expanded={expanded} disabled={busy} onClick={() => setExpanded(!expanded)}>
                    {expanded ? t('Hide collection', 'إخفاء المجموعة') : t('Open image collection', 'فتح مجموعة الصور')}
                </button>
            </div>
            {expanded && <>
                <p>{t('Import photographs as private drafts. Verify the plant identity and license in the image manager before publishing.', 'استورد الصور كمسودات خاصة. تحقق من هوية النبات والترخيص في إدارة الصور قبل النشر.')}</p>
                {query.isPending && <p role="status">{t('Loading images...', 'جارٍ تحميل الصور...')}</p>}
                {query.isError && <p role="alert">{t('Image collection could not be loaded.', 'تعذر تحميل مجموعة الصور.')}</p>}
                {query.isSuccess && <>
                    <div className="flex flex-wrap items-center gap-3">
                        <span>{t('Cached candidates', 'صور جاهزة محلياً')}: <strong>{ready.length}</strong></span>
                        <label className="flex items-center gap-2">
                            <input type="checkbox" checked={confirmed} disabled={busy} onChange={event => setConfirmed(event.target.checked)} />
                            {t('Import drafts only', 'استيراد مسودات فقط')}
                        </label>
                        <button type="button" className="account-secondary" disabled={!confirmed || busy || !ready.length} onClick={() => runImport(ready)}>
                            {busy ? t('Importing...', 'جارٍ الاستيراد...') : t('Import cached drafts', 'استيراد المسودات الجاهزة')}
                        </button>
                    </div>
                    {notice && <p role="status">{notice}</p>}
                    <ul className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        {rows.map(row => (
                            <li key={row.key} className="rounded-xl border border-current/15 p-4 space-y-2 min-w-0">
                                <h3 className="font-semibold">{ar ? row.alt_ar : row.alt_en}</h3>
                                <p className="text-sm italic" dir="ltr">{row.scientific_name}</p>
                                <p className="text-sm break-words">{row.author} · {row.license}</p>
                                <p className="text-sm">{row.status === 'available' && !row.cached ? t('Download required', 'تحتاج إلى تنزيل') : status[row.status] || row.status}</p>
                                <div className="flex flex-wrap gap-3 text-sm">
                                    <a href={row.source_url} target="_blank" rel="noopener noreferrer" className="underline">{t('Source photo', 'الصورة الأصلية')}</a>
                                    <a href={row.license_url} target="_blank" rel="noopener noreferrer" className="underline">{t('License', 'الترخيص')}</a>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    {row.status === 'available' && <button type="button" className="account-secondary" disabled={!confirmed || busy} onClick={() => runImport([row])}>{row.cached ? t('Import draft', 'استيراد مسودة') : t('Download and import draft', 'تنزيل واستيراد مسودة')}</button>}
                                    {row.plant_public_id && <button type="button" className="account-secondary" disabled={busy} onClick={() => onBrowse('species', row.scientific_name)}>{t('Review plant', 'مراجعة النبات')}</button>}
                                </div>
                            </li>
                        ))}
                    </ul>
                </>}
            </>}
        </section>
    );
}
