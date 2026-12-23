import { useQuery } from '@tanstack/react-query';
import FinancialControlPanel from '../../components/admin/FinancialControlPanel';
import { useTranslation } from 'react-i18next';
import { Wallet } from 'lucide-react';
import { useAuthStore } from '../../stores/authStore';
import { getUnifiedFinance } from '../../services/unifiedFinanceService';
import { formatMoney } from '../../components/integration/formatMoney';

export default function UnifiedFinancePage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const user = useAuthStore(state => state.user);
    const allowed = user?.roles?.includes('super_admin');

    const query = useQuery({
        queryKey: ['unified-finance', user?.id],
        queryFn: getUnifiedFinance,
        enabled: Boolean(allowed),
        gcTime: 0,
        retry: false,
    });

    if (!allowed) {
        return <p>{t('Access denied.', 'غير مصرح بالوصول.')}</p>;
    }

    const groups = [
        ['marketplace_payments', 'Marketplace payment attempts', 'محاولات دفع المتجر'],
        ['subscriptions', 'Subscription values', 'قيم الاشتراكات'],
        ['rentals', 'Rental values', 'قيم التأجير'],
        ['service_quotes', 'Service quotations', 'عروض أسعار الخدمات'],
        ['invoices', 'Issued invoices', 'الفواتير الصادرة'],
    ];

    const currencyDecimals = Object.fromEntries(
        (query.data?.currencies || []).map(currency => [
            currency.code,
            Number(currency.decimal_places),
        ])
    );

    return (
        <main className="account-stack" dir={ar ? 'rtl' : 'ltr'}>
            <header className="rounded-3xl bg-green-950 p-8 text-white">
                <Wallet size={40} />
                <h1 className="mt-4 text-3xl font-bold">
                    {t('Unified financial overview', 'المتابعة المالية الموحدة')}
                </h1>
                <p className="mt-3 text-green-100">
                    {t(
                        'Financial records grouped by module, currency and status.',
                        'السجلات المالية حسب النظام والعملة والحالة.'
                    )}
                </p>
            </header>

            <div className="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-900">
                {t(
                    'Quotes, subscriptions, rental values and payment attempts are not recognized revenue. Do not add these groups together.',
                    'عروض الأسعار والاشتراكات والتأجير ومحاولات الدفع ليست إيرادات محققة. لا تجمع قيم هذه الأقسام معاً.'
                )}
            </div>

            <FinancialControlPanel key={user?.id ?? user?.public_id} user={user} />

            {query.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}

            {query.isError && (
                <p role="alert">
                    {t('Unable to load financial records.', 'تعذر تحميل السجلات المالية.')}
                </p>
            )}

            {query.isSuccess && groups.map(([key, en, arabic]) => (
                <section key={key} className="account-panel account-stack">
                    <h2 className="text-xl font-bold">{t(en, arabic)}</h2>

                    {!query.data[key]?.length && (
                        <p>{t('No records.', 'لا توجد سجلات.')}</p>
                    )}

                    <div className="grid gap-4 md:grid-cols-3">
                        {(query.data[key] || []).map((record, index) => (
                            <article key={index} className="rounded-xl border p-5">
                                <p className="text-sm opacity-70">
                                    {record.status || t('Issued', 'صادرة')}
                                </p>

                                <p className="mt-3 text-xl font-bold">
                                    {record.amount_minor !== undefined
                                        ? formatMoney(
                                            record.amount_minor,
                                            Number(record.currency_decimals ??
                                                currencyDecimals[record.currency]),
                                            record.currency
                                        )
                                        : `${record.amount} ${record.currency}`}
                                </p>

                                <p className="mt-2 text-sm">
                                    {record.record_count} {t('records', 'سجلات')}
                                </p>
                            </article>
                        ))}
                    </div>
                </section>
            ))}
        </main>
    );
}