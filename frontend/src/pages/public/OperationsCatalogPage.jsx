import OperationsPaymentWorkspace from "../../components/OperationsPaymentWorkspace";
import CustomerEquipmentWorkspace from "../../components/CustomerEquipmentWorkspace";
import WalletBalancePanel from "../../components/WalletBalancePanel";
import { useState } from 'react';
import { useAuthStore } from '../../stores/authStore';
import SubscriptionHistoryPanel from '../../components/SubscriptionHistoryPanel';
import SubscriptionEntitlementsPanel from '../../components/SubscriptionEntitlementsPanel';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Tractor, CreditCard } from 'lucide-react';
import { operationsService } from '../../services/operationsService';
import { formatMinor } from '../../utils/invoiceMoney.js';

export default function OperationsCatalogPage({ equipment = false }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const client = useQueryClient();
    const user = useAuthStore(state => state.user);
    const authStatus = useAuthStore(state => state.status);
    const userId = authStatus === 'authenticated'
        ? user?.id
        : null;
    const [page, setPage] = useState(1);
    const [selected, setSelected] = useState(null);
    const [start, setStart] = useState('');
    const [end, setEnd] = useState('');
    const [requestKey, setRequestKey] = useState(null);

    const resource = equipment ? 'equipment' : 'plans';
    const Icon = equipment ? Tractor : CreditCard;

    const catalog = useQuery({
        queryKey: ['operations-catalog', resource, page],
        queryFn: () => operationsService.catalog(resource, page),
    });

    const mutation = useMutation({
        mutationFn: payload => equipment
            ? operationsService.rent(payload)
            : operationsService.subscribe(payload),

        onSuccess: () => {
            client.invalidateQueries({
                queryKey: ['my-operations'],
            });

            if (!equipment && userId) {
                client.invalidateQueries({
                    queryKey: ['subscription-history', userId],
                });

                client.invalidateQueries({
                    queryKey: ['subscription-entitlements', userId],
                });
            }
            setSelected(null);
            setRequestKey(null);
        },
    });

    function select(record) {
        mutation.reset();
        setSelected(record);
        setRequestKey(crypto.randomUUID());
        setStart('');
        setEnd('');
    }

    function submit(event) {
        event.preventDefault();

        mutation.mutate(equipment ? {
            equipment: selected.public_id,
            starts_on: start,
            ends_on: end,
            request_key: requestKey,
        } : {
            plan: selected.public_id,
            request_key: requestKey,
        });
    }

    return (
        <main className="mx-auto max-w-7xl space-y-8 p-6" dir={ar ? 'rtl' : 'ltr'}>
            <header className="rounded-3xl bg-green-950 p-10 text-white">
                <Icon size={48} />

                <h1 className="mt-5 text-4xl font-bold">
                    {equipment
                        ? t('Agricultural equipment', 'المعدات الزراعية')
                        : t('Membership plans', 'خطط الاشتراك')}
                </h1>

                <p className="mt-3 text-green-100">
                    {t(
                        'Explore available options and submit your request.',
                        'استعرض الخيارات المتاحة وأرسل طلبك.'
                    )}
                </p>
            </header>

            {catalog.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}

            {catalog.isError && (
                <p role="alert">{t('Catalog unavailable.', 'تعذر تحميل الخيارات.')}</p>
            )}

            {mutation.isSuccess && (
                <p role="status" className="rounded-xl border p-4 text-green-700">
                    {t(
                        'Request submitted. Activation or confirmation is pending.',
                        'تم إرسال الطلب، وبانتظار التفعيل أو التأكيد.'
                    )}
                </p>
            )}

            <section className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                {(catalog.data?.data || []).map(record => (
                    <article key={record.public_id} className="account-panel account-stack">
                        <Icon size={30} className="text-green-700" />

                        <h2 className="text-xl font-bold">
                            {ar ? record.name_ar : record.name_en}
                        </h2>

                        <p className="text-2xl font-bold text-green-700">
                            {formatMinor(
                                equipment ? record.daily_rate_minor : record.price_minor,
                                record.currency,
                                record.currency_decimals
                            )}
                        </p>

                        <p>
                            {equipment
                                ? t('Per day', 'لكل يوم')
                                : record.billing_interval}
                        </p>

                        <button
                            className="account-primary"
                            disabled={mutation.isPending}
                            onClick={() => select(record)}
                        >
                            {equipment
                                ? t('Request rental', 'طلب استئجار')
                                : t('Request subscription', 'طلب اشتراك')}
                        </button>
                    </article>
                ))}
            </section>

            {catalog.isSuccess && !catalog.data?.data?.length && (
                <p>{t('No options available yet.', 'لا توجد خيارات متاحة حالياً.')}</p>
            )}

            {selected && (
                <form className="account-panel account-stack" onSubmit={submit}>
                    <h2 className="text-xl font-bold">
                        {ar ? selected.name_ar : selected.name_en}
                    </h2>

                    {equipment && (
                        <>
                            <label>
                                {t('Start date', 'تاريخ البداية')}
                                <input
                                    className="account-field"
                                    type="date"
                                    required
                                    value={start}
                                    onChange={event => {
                                        setStart(event.target.value);
                                        setRequestKey(crypto.randomUUID());
                                    }}
                                />
                            </label>

                            <label>
                                {t('End date', 'تاريخ النهاية')}
                                <input
                                    className="account-field"
                                    type="date"
                                    required
                                    min={start}
                                    value={end}
                                    onChange={event => {
                                        setEnd(event.target.value);
                                        setRequestKey(crypto.randomUUID());
                                    }}
                                />
                            </label>
                        </>
                    )}

                    <p className="text-sm opacity-70">
                        {t(
                            'Paid requests cannot be activated until payment integration is available.',
                            'الطلبات المدفوعة لا يمكن تفعيلها قبل استكمال ربط الدفع.'
                        )}
                    </p>

                    {mutation.isError && (
                        <p role="alert" className="text-red-700">
                            {mutation.error?.response?.status === 401
                                ? t('Please sign in first.', 'سجل الدخول أولاً.')
                                : mutation.error?.response?.data?.message ||
                                    t('Request failed.', 'تعذر إرسال الطلب.')}
                        </p>
                    )}

                    <button
                        className="account-primary"
                        disabled={mutation.isPending}
                        type="submit"
                    >
                        {t('Submit request', 'إرسال الطلب')}
                    </button>
                </form>
            )}

            <div className="flex justify-between">
                <button
                    className="account-secondary"
                    disabled={page <= 1}
                    onClick={() => setPage(page - 1)}
                >
                    {t('Previous', 'السابق')}
                </button>

                <span>{page} / {catalog.data?.last_page || 1}</span>

                <button
                    className="account-secondary"
                    disabled={page >= (catalog.data?.last_page || 1)}
                    onClick={() => setPage(page + 1)}
                >
                    {t('Next', 'التالي')}
                </button>
            </div>
            {!equipment && userId && (
                <div
                    key={userId}
                    className="space-y-6"
                >
                    <SubscriptionEntitlementsPanel
                        userId={userId}
                    />
<WalletBalancePanel
    key={userId}
    userId={userId}
    language={i18n.language}
/>

                    <SubscriptionHistoryPanel
                        userId={userId}
                    />
                </div>
            )}
        
            {equipment && userId && (
                <CustomerEquipmentWorkspace
                    key={userId}
                    userId={userId}
                    selectedEquipment={selected?.public_id}
                />
            )}

            {userId && !equipment && (
                <OperationsPaymentWorkspace
                    key={`${userId}:subscriptions`}
                    userId={userId}
                    equipment={false}
                    language={i18n.language}
                />
            )}
</main>
    );
}