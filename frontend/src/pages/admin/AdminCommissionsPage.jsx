import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Award, Percent } from 'lucide-react';
import { commissionService } from '../../services/commissionService';

export default function AdminCommissionsPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;
    const client = useQueryClient();

    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [selected, setSelected] = useState(null);
    const [action, setAction] = useState('set_rate');
    const [rate, setRate] = useState('');
    const [reason, setReason] = useState('');
    const [historyPage, setHistoryPage] = useState(1);

    const partners = useQuery({
        queryKey: ['commissions', search, page],
        queryFn: () => commissionService.list({ search, page }),
        retry: false,
    });

    const history = useQuery({
        queryKey: ['commission-history', selected, historyPage],
        queryFn: () => commissionService.history(selected, historyPage),
        enabled: Boolean(selected),
        retry: false,
    });

    const mutation = useMutation({
        mutationFn: (payload) => commissionService.change(selected, payload),
        onSuccess: () => {
            client.invalidateQueries({ queryKey: ['commissions'] });
            client.invalidateQueries({
                queryKey: ['commission-history', selected],
            });
            setReason('');
            setRate('');
        },
    });

    function status(partner) {
        return ({
            not_enrolled: t('Not enrolled', 'غير مسجل'), revoked: t('Revoked', 'ملغى'),
            active: t('Active', 'فعال'), expired: t('Expired', 'منتهي'),
            scheduled: t('Scheduled', 'مجدول'), invalid: t('Needs review', 'تحتاج مراجعة'),
        })[partner.founding_state] || t('Unavailable', 'غير متاح');
    }

    function submit(event) {
        event.preventDefault();

        if (!selected || !reason.trim()) return;

        const bps = Math.round(Number(rate) * 100);

        if (action === 'set_rate' &&
            (rate === '' || !Number.isFinite(bps) || bps < 0 || bps > 10000)) {
            return;
        }

        mutation.mutate({
            action,
            reason,
            ...(action === 'set_rate' ? { commission_bps: bps } : {}),
        });
    }

    return (
        <main className="account-stack" dir={ar ? 'rtl' : 'ltr'}>
            <section className="rounded-3xl bg-green-950 p-8 text-white">
                <Award size={40} />
                <h1 className="mt-4 text-3xl font-bold">
                    {t('Commission Management', 'إدارة العمولات')}
                </h1>
                <p className="mt-2 text-green-100">
                    {t(
                        'Founding partners and individual commission policies.',
                        'الشركاء المؤسسون وسياسات العمولات الخاصة.'
                    )}
                </p>
            </section>

            <section className="account-panel account-stack">
                <h2 className="text-xl font-bold">
                    {t('Founding Partners Program', 'برنامج الشركاء المؤسسين')}
                </h2>
                <p>
                    {t(
                        '90 days of marketplace commission exemption after activation.',
                        'إعفاء من عمولة السوق لمدة 90 يوماً بعد التفعيل.'
                    )}
                </p>
                <p>
                    {t(
                        'Previously recorded shipment policies are unchanged.',
                        'لا تتغير سياسات الشحنات المسجلة سابقاً.'
                    )}
                </p>
            </section>

            <section className="account-panel account-stack">
                <input
                    className="account-field"
                    placeholder={t('Search partner number', 'البحث برقم الشريك')}
                    value={search}
                    onChange={(e) => {
                        setSearch(e.target.value);
                        setPage(1);
                    }}
                />

                {partners.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}
                {partners.isError && <p role="alert">{t('Unable to load partners.', 'تعذر تحميل الشركاء.')}</p>}

                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b">
                                {[
                                    t('Partner', 'الشريك'),
                                    t('Custom rate', 'العمولة الخاصة'),
                                    t('Effective sandbox rate', 'العمولة الفعلية التجريبية'),
                                    t('Founding status', 'حالة الإعفاء'),
                                    t('Expires', 'الانتهاء'),
                                    t('Actions', 'الإجراءات'),
                                ].map((header) => (
                                    <th key={header} className="p-3 text-start">
                                        {header}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {(partners.data?.data || []).map((partner) => (
                                <tr key={partner.public_id} className="border-b">
                                    <td className="p-3">{partner.partner_number}</td>
                                    <td className="p-3">
                                        {partner.custom_commission_bps == null
                                            ? t('Default', 'الافتراضية')
                                            : `${partner.custom_commission_bps / 100}%`}
                                    </td>
                                    <td className="p-3">{partner.effective_sandbox_bps == null ? '—' : `${partner.effective_sandbox_bps / 100}%`}</td>
                                    <td className="p-3">{status(partner)}</td>
                                    <td className="p-3">{partner.founding_expires_at || '-'}</td>
                                    <td className="p-3">
                                        <button
                                            className="account-secondary"
                                            disabled={mutation.isPending}
                                            onClick={() => {
                                                setSelected(partner.public_id);
                                                setHistoryPage(1);
                                                setReason('');
                                                setRate('');
                                                setAction('set_rate');
                                                mutation.reset();
                                            }}
                                        >
                                            {t('Manage', 'إدارة')}
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <div className="flex justify-between">
                    <button className="account-secondary"
                        disabled={page <= 1}
                        onClick={() => setPage(page - 1)}>
                        {t('Previous', 'السابق')}
                    </button>
                    <span>{page} / {partners.data?.last_page || 1}</span>
                    <button className="account-secondary"
                        disabled={page >= (partners.data?.last_page || 1)}
                        onClick={() => setPage(page + 1)}>
                        {t('Next', 'التالي')}
                    </button>
                </div>
            </section>

            {selected && (
                <section className="account-panel account-stack">
                    <Percent className="text-green-700" />
                    <h2 className="text-xl font-bold">
                        {t('Update policy', 'تعديل السياسة')}
                    </h2>

                    <form className="account-stack" onSubmit={submit}>
                        <select
                            className="account-field"
                            value={action}
                            disabled={mutation.isPending}
                            onChange={(e) => setAction(e.target.value)}
                        >
                            <option value="set_rate">{t('Set custom commission', 'تحديد عمولة خاصة')}</option>
                            <option value="reset_rate">{t('Restore default commission', 'استعادة العمولة الافتراضية')}</option>
                            <option value="activate_founding">{t('Activate 90-day exemption', 'تفعيل إعفاء 90 يوماً')}</option>
                            <option value="revoke_founding">{t('Revoke exemption', 'إلغاء الإعفاء')}</option>
                        </select>

                        {action === 'set_rate' && (
                            <input
                                className="account-field"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                required
                                value={rate}
                                onChange={(e) => setRate(e.target.value)}
                                placeholder={t('Commission percentage', 'نسبة العمولة %')}
                            />
                        )}

                        <textarea
                            className="account-field"
                            required
                            maxLength={500}
                            value={reason}
                            onChange={(e) => setReason(e.target.value)}
                            placeholder={t('Reason for change', 'سبب التعديل')}
                        />

                        {mutation.isError && (
                            <p role="alert" className="text-red-600">
                                {mutation.error?.response?.data?.message ||
                                    t('Unable to update policy.', 'تعذر تعديل السياسة.')}
                            </p>
                        )}

                        {mutation.isSuccess && (
                            <p role="status" className="text-green-700">
                                {t('Policy updated.', 'تم تعديل السياسة.')}
                            </p>
                        )}

                        <button className="account-primary"
                            disabled={mutation.isPending}>
                            {t('Save policy', 'حفظ السياسة')}
                        </button>
                    </form>

                    <h3 className="font-bold">{t('Audit history', 'سجل التعديلات')}</h3>

                    {history.isError && <p role="alert">{t('Unable to load history.', 'تعذر تحميل السجل.')}</p>}

                    {(history.data?.data || []).map((event) => (
                        <article key={event.id} className="rounded-xl border p-4">
                            <strong>{event.event_type}</strong>
                            <p>{event.reason}</p>
                            <p>{event.created_at}</p>
                        </article>
                    ))}

                    <div className="flex justify-between">
                        <button className="account-secondary"
                            disabled={historyPage <= 1}
                            onClick={() => setHistoryPage(historyPage - 1)}>
                            {t('Previous', 'السابق')}
                        </button>
                        <button className="account-secondary"
                            disabled={historyPage >= (history.data?.last_page || 1)}
                            onClick={() => setHistoryPage(historyPage + 1)}>
                            {t('Next', 'التالي')}
                        </button>
                    </div>
                </section>
            )}
        </main>
    );
}
