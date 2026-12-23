import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { customerCareService as service } from '../../services/customerCareService';
import { supportLabel } from '../../utils/supportLabels';

export function SupportQueueFilters({ admin, userKey, ar, filters, onChange }) {
    const t = (en, arabic) => ar ? arabic : en;
    const summary = useQuery({
        queryKey: ['support-queue', userKey],
        queryFn: service.summary, enabled: admin && Boolean(userKey), retry: false, gcTime: 0,
    });
    const controls = [
        ['status', t('Status', 'الحالة'), ['open','in_progress','waiting_customer','resolved','closed']],
        ['priority', t('Priority', 'الأولوية'), ['low','normal','high','urgent']],
        ['category', t('Category', 'الفئة'), ['technical','order','payment','service','complaint','other']],
    ];
    return (
        <div className="space-y-3">
            {admin && summary.isSuccess && (
                <div className="grid grid-cols-2 gap-2 md:grid-cols-4">
                    {[
                        ['open', t('Open', 'مفتوحة')], ['in_progress', t('In progress', 'قيد المعالجة')],
                        ['waiting_customer', t('Waiting', 'بانتظار العميل')], ['urgent', t('Urgent active', 'عاجلة مفتوحة')],
                        ['unassigned', t('Unassigned active', 'نشطة غير مسندة')], ['mine', t('Assigned to me', 'مسندة إلي')],
                        ['resolved', t('Resolved', 'تم الحل')],
                    ].map(([key,label]) => <article key={key} className="rounded-xl border p-3"><p className="text-sm">{label}</p><strong className="text-xl">{summary.data[key]}</strong></article>)}
                </div>
            )}
            {admin && summary.isError && <p role="alert">{t('Queue summary unavailable.', 'تعذر تحميل ملخص قائمة الدعم.')}</p>}
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {controls.map(([key,label,values]) => (
                    <label key={key}>{label}
                        <select className="account-field" value={filters[key] || ''} onChange={e => onChange({ ...filters, [key]: e.target.value })}>
                            <option value="">{t('All', 'الكل')}</option>
                            {values.map(value => <option key={value} value={value}>{supportLabel(value, ar)}</option>)}
                        </select>
                    </label>
                ))}
                {admin && <label>{t('Assignment', 'الإسناد')}
                    <select className="account-field" value={filters.assignment || ''} onChange={e => onChange({ ...filters, assignment: e.target.value })}>
                        <option value="">{t('All', 'الكل')}</option><option value="mine">{t('Assigned to me', 'مسندة إلي')}</option><option value="unassigned">{t('Unassigned', 'غير مسندة')}</option>
                    </select>
                </label>}
                <form key={filters.search || ""} className="flex items-end gap-2 sm:col-span-2" onSubmit={e => {
                    e.preventDefault();
                    onChange({ ...filters, search: String(new FormData(e.currentTarget).get('search') || '').trim() });
                }}>
                    <label className="flex-1">{t('Search subject or reference', 'ابحث بالعنوان أو المرجع')}
                        <input className="account-field" name="search" defaultValue={filters.search || ''} maxLength={100} />
                    </label>
                    <button className="account-secondary" type="submit">{t('Search', 'بحث')}</button>
                </form>
                <button type="button" className="account-secondary self-end" onClick={() => onChange({})}>{t('Clear filters', 'مسح الفلاتر')}</button>
            </div>
        </div>
    );
}

export function TicketTriage({ ticket, userKey, ar }) {
    const t = (en, arabic) => ar ? arabic : en;
    const client = useQueryClient();
    const [action, setAction] = useState('priority');
    const [priority, setPriority] = useState(ticket.priority);
    const [reason, setReason] = useState('');
    const mutation = useMutation({
        mutationFn: payload => service.triage(ticket.public_id, payload),
        onSuccess: () => {
            setReason('');
            client.invalidateQueries({ queryKey: ['customer-care'] });
            client.invalidateQueries({ queryKey: ['customer-care-ticket'] });
            client.invalidateQueries({ queryKey: ['support-queue', userKey] });
        },
        onError: error => {
            if (error?.response?.status === 409) client.invalidateQueries({ queryKey: ['customer-care-ticket'] });
        },
    });
    if (ticket.status === 'closed') return null;
    return (
        <form className="grid gap-3 rounded-xl border p-3 sm:grid-cols-2" onSubmit={e => {
            e.preventDefault();
            mutation.mutate({ revision: ticket.revision, action, ...(action === 'priority' ? { priority } : {}), reason: reason.trim() });
        }}>
            <h3 className="font-semibold sm:col-span-2">{t('Ticket triage', 'فرز التذكرة وإسنادها')}</h3>
            <p className="text-sm sm:col-span-2">{t('Current priority', 'الأولوية الحالية')}: {supportLabel(ticket.priority, ar)} · {ticket.assigned_to == null ? t('Unassigned', 'غير مسندة') : t('Assigned', 'مسندة')}</p>
            <label>{t('Action', 'الإجراء')}
                <select className="account-field" value={action} onChange={e => setAction(e.target.value)}>
                    <option value="priority">{t('Change priority', 'تغيير الأولوية')}</option>
                    <option value="claim">{t('Assign to myself', 'إسناد إلي')}</option>
                    <option value="release">{t('Release my assignment', 'إلغاء إسنادي')}</option>
                </select>
            </label>
            {action === 'priority' && <label>{t('Priority', 'الأولوية')}
                <select className="account-field" value={priority} onChange={e => setPriority(e.target.value)}>
                    {['low','normal','high','urgent'].map(value => <option key={value} value={value}>{supportLabel(value, ar)}</option>)}
                </select>
            </label>}
            <label className="sm:col-span-2">{t('Reason (internal)', 'السبب (داخلي)')}
                <textarea className="account-field" required maxLength={500} value={reason} onChange={e => setReason(e.target.value)} />
            </label>
            {mutation.isError && <p role="alert" className="text-red-700 sm:col-span-2">{mutation.error?.response?.status === 409
                ? t('Ticket changed or assignment is unavailable. Review its current state.', 'تغيرت التذكرة أو الإسناد غير متاح. راجع حالتها الحالية.')
                : mutation.error?.response?.data?.message || t('Unable to save.', 'تعذر الحفظ.')}</p>}
            {mutation.isSuccess && <p role="status" className="text-green-700">{t('Saved.', 'تم الحفظ.')}</p>}
            <button className="account-primary" type="submit" disabled={mutation.isPending || !reason.trim() || !ticket.revision}>{t('Apply', 'تطبيق')}</button>
        </form>
    );
}
