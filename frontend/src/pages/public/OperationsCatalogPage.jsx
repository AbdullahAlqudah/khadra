import PlanBenefits from '../../components/PlanBenefits';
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
import operationsWorkflowService from '../../services/operationsWorkflowService';
import { validRentalDates } from '../../utils/operationsWorkflow';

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

    const quote = useMutation({
        mutationFn: () => operationsWorkflowService.availability(selected.public_id, start, end),
    });
    const quoteReady = Boolean(quote.data?.available && quote.data?.quote?.quote_revision &&
        quote.data.public_id === selected?.public_id && quote.data.starts_on === start && quote.data.ends_on === end);

    const mutation = useMutation({
        mutationFn: payload => equipment
            ? operationsService.rent(payload)
            : operationsService.subscribe(payload),

        onError: error => {
            if (error?.response?.status === 409 && equipment) {
                quote.reset();
            }
            if (error?.response?.status === 409 && !equipment) {
                setSelected(null);
                setRequestKey(null);
                client.invalidateQueries({ queryKey: ['operations-catalog', 'plans'] });
            }
        },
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
            quote.reset();
        },
    });

    function select(record) {
        mutation.reset();
        quote.reset();
        setSelected(record);
        setRequestKey(crypto.randomUUID());
        setStart('');
        setEnd('');
    }

    function submit(event) {
        event.preventDefault();

        if (mutation.isPending || (equipment && !quoteReady)) return;
        mutation.mutate(equipment ? {
            equipment: selected.public_id,
            starts_on: start,
            ends_on: end,
            quote_revision: quote.data.quote.quote_revision,
            request_key: requestKey,
        } : {
            plan: selected.public_id,
            plan_revision: selected.revision,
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

            {mutation.isError && !selected && mutation.error?.response?.status === 409 && (
                <p role="alert" className="text-red-700">{t('Plan terms changed. Review the updated plan and submit again.', 'تغيرت شروط الباقة. راجع الباقة المحدثة ثم أرسل الطلب مجدداً.')}</p>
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
                                : record.billing_interval === 'yearly' ? t('Yearly', 'سنوي') : t('Monthly', 'شهري')}
                        </p>

                        {!equipment && <PlanBenefits plan={record} ar={ar} />}
                        <button
                            className="account-primary"
                            disabled={mutation.isPending || quote.isPending}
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

                    {!equipment && <PlanBenefits plan={selected} ar={ar} showPrice />}
                    {equipment && (
                        <>
                            <label>
                                {t('Start date', 'تاريخ البداية')}
                                <input
                                    className="account-field"
                                    type="date"
                                    required
                                    value={start}
                                    disabled={quote.isPending || mutation.isPending}
                                    onChange={event => {
                                        quote.reset();
                                        mutation.reset();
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
                                    disabled={quote.isPending || mutation.isPending}
                                    onChange={event => {
                                        quote.reset();
                                        mutation.reset();
                                        setEnd(event.target.value);
                                        setRequestKey(crypto.randomUUID());
                                    }}
                                />
                            </label>
                            <button type="button" className="account-secondary"
                                disabled={!userId || !validRentalDates(start, end) || quote.isPending || mutation.isPending}
                                onClick={() => { mutation.reset(); quote.mutate(); }}>
                                {quote.isPending ? t('Checking…', 'جارٍ التحقق…') : t('Check availability and price', 'تحقق من التوفر والسعر')}
                            </button>
                            {!userId && <p>{t('Sign in to check and request a rental.', 'سجل الدخول للتحقق وطلب التأجير.')}</p>}
                            {quote.isError && <p role="alert">{t('Could not check availability and price. Check the dates and try again.', 'تعذر التحقق من التوفر والسعر. تحقق من التواريخ وحاول مجدداً.')}</p>}
                            {quote.data && <div className="rounded-xl border p-3 account-stack" role="status">
                                <strong>{quote.data.available ? t('Currently available', 'متاحة مبدئياً') : t('Unavailable for these dates', 'غير متاحة لهذه الفترة')}</strong>
                                {quote.data.maintenance_conflict && <p>{t('Maintenance conflict', 'تعارض مع الصيانة')}</p>}
                                {quote.data.rental_conflict && <p>{t('Existing rental conflict', 'تعارض مع حجز قائم')}</p>}
                                {quote.data.quote && <>
                                    <p>{t('Rental days', 'عدد أيام التأجير')}: {quote.data.quote.rental_days}</p>
                                    <strong><bdi>{formatMinor(quote.data.quote.total_minor, quote.data.quote.currency, quote.data.quote.currency_decimals)}</bdi></strong>
                                </>}
                                <p className="text-sm">{t('A request is not a confirmed booking. Availability is checked again when submitted.', 'الطلب لا يعني تأكيد الحجز. يُعاد التحقق من التوفر عند الإرسال.')}</p>
                            </div>}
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
                        disabled={mutation.isPending || (equipment && (!quoteReady || quote.isPending || !userId))}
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