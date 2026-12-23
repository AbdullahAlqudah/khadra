import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Bell } from 'lucide-react';
import { customerCareService as service } from '../../services/customerCareService';
import { supportLabel } from '../../utils/supportLabels';

export default function SupportInboxPanel({ admin, userKey, ar, onOpen, busy = false }) {
    const t = (en, arabic) => ar ? arabic : en;
    const [page, setPage] = useState(1);
    const [unread, setUnread] = useState(false);
    const client = useQueryClient();
    const query = useQuery({
        queryKey: ['support-inbox', admin, userKey, page, unread],
        queryFn: () => service.inbox(admin, page, unread),
        enabled: Boolean(userKey), retry: false, gcTime: 0,
        refetchInterval: 30000, refetchIntervalInBackground: false,
    });
    const mutation = useMutation({
        mutationFn: id => service.markRead(admin, id),
        onSuccess: () => client.invalidateQueries({ queryKey: ['support-inbox', admin, userKey] }),
    });
    const rows = query.data?.notifications?.data || [];
    const count = query.data?.unread_count || 0;
    if (!userKey) return null;
    return (
        <section className="account-panel account-stack">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="flex items-center gap-2 text-lg font-bold"><Bell size={20} /> {t('Support notifications', 'إشعارات الدعم')}
                    {count > 0 && <span className="rounded-full bg-green-100 px-2 py-1 text-sm text-green-800">{count}</span>}
                </h2>
                <div className="flex flex-wrap gap-2">
                    <button type="button" className="account-secondary" disabled={query.isFetching} onClick={() => query.refetch()}>{t('Refresh', 'تحديث')}</button>
                    <button type="button" className="account-secondary" disabled={mutation.isPending || count === 0} onClick={() => mutation.mutate('all')}>{t('Mark all read', 'تحديد الكل كمقروء')}</button>
                </div>
            </div>
            <label className="flex items-center gap-2"><input type="checkbox" checked={unread} onChange={e => { setUnread(e.target.checked); setPage(1); }} />{t('Unread only', 'غير المقروءة فقط')}</label>
            {query.isPending && <p role="status">{t('Loading…', 'جار التحميل…')}</p>}
            {(query.isError || mutation.isError) && <p role="alert" className="text-red-700">{t('Unable to update notifications. Try again.', 'تعذر تحميل أو تحديث الإشعارات. حاول مجدداً.')}</p>}
            {query.isSuccess && rows.length === 0 && <p className="text-sm opacity-70">{t('No notifications.', 'لا توجد إشعارات.')}</p>}
            {rows.map(row => (
                <article key={row.id} className={`flex flex-wrap items-center justify-between gap-3 rounded-xl border p-3 ${row.read_at ? '' : 'bg-green-50 text-green-950'}`}>
                    <div className="min-w-0">
                        <p className="font-semibold">{supportLabel(row.event, ar)}</p>
                        <p className="text-sm">{supportLabel(row.status, ar)} · {row.created_at}</p>
                    </div>
                    <div className="flex gap-2">
                        {row.ticket && <button type="button" className="account-secondary" disabled={busy} onClick={() => {
                            onOpen(row.ticket);
                            if (!row.read_at && !mutation.isPending) mutation.mutate(row.id);
                        }}>{t('Open ticket', 'فتح التذكرة')}</button>}
                        {!row.read_at && <button type="button" className="account-secondary" disabled={mutation.isPending} onClick={() => mutation.mutate(row.id)}>{t('Mark read', 'تحديد كمقروء')}</button>}
                    </div>
                </article>
            ))}
            <div className="flex items-center justify-between">
                <button type="button" className="account-secondary" disabled={page <= 1} onClick={() => setPage(p => p - 1)}>{t('Previous', 'السابق')}</button>
                <span>{page} / {query.data?.notifications?.last_page || 1}</span>
                <button type="button" className="account-secondary" disabled={page >= (query.data?.notifications?.last_page || 1)} onClick={() => setPage(p => p + 1)}>{t('Next', 'التالي')}</button>
            </div>
        </section>
    );
}
