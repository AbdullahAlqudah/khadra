import FinancialReadinessPanel from "../../components/admin/FinancialReadinessPanel";
import KhadraFinancialMonitorPanel from "../../components/admin/CommerceFinancialMonitorPanel";
import SubscriptionFinancialPanel from "../../components/admin/SubscriptionFinancialPanel";
import MonetizationPanel from "../../components/admin/MonetizationPanel";
import PaymentManagementPanel from "../../components/admin/PaymentManagementPanel";
import { useAuthStore as useKhadraMonitorAuth } from "../../stores/authStore";

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import {
    Wallet,
    ShieldCheck,
    Receipt,
    BookOpen,
    RefreshCw,
    ChartNoAxesCombined,
} from 'lucide-react';
import { financeService } from '../../services/financeService';

function AdminFinancePage() {
    const user = useKhadraMonitorAuth(state => state.user);
    const userId = user?.id || user?.public_id;
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const [tab, setTab] = useState('overview');
    const [from, setFrom] = useState('');
    const [to, setTo] = useState('');
    const [currency, setCurrency] = useState('');
    const [page, setPage] = useState(1);
    const [filters, setFilters] = useState({});
    const [filterError, setFilterError] = useState('');

    const overview = useQuery({
        queryKey: ['finance', userId, 'overview', filters],
        enabled: Boolean(userId),
        gcTime: 0,
        queryFn: () => financeService.get('overview', filters),
        retry: false,
    });

    const report = useQuery({
        queryKey: ['finance', userId, tab, filters, page],
        gcTime: 0,
        queryFn: () => financeService.get(tab, { ...filters, page }),
        enabled: Boolean(userId)
            && !['overview', 'reconciliation'].includes(tab),
        retry: false,
    });

    const reconciliation = useQuery({
        queryKey: ['finance', userId, 'reconciliation'],
        gcTime: 0,
        queryFn: () => financeService.get('reconciliation'),
        enabled: false,
        retry: false,
    });

    const currencies = overview.data?.currencies || [];

    function money(value, code, decimals) {
        if (value === null || value === undefined) return '-';

        const digits = decimals ??
            currencies.find((item) => item.code === code)?.decimal_places;

        if (digits === undefined) {
            return `${value} minor units (${code})`;
        }

        try {
            const amount = BigInt(String(value));
            const negative = amount < 0n;
            const absolute = negative ? -amount : amount;
            const places = Number(digits);
            const divisor = 10n ** BigInt(places);
            const whole = absolute / divisor;
            const fraction = (absolute % divisor)
                .toString()
                .padStart(places, '0');

            return `${negative ? '-' : ''}${whole.toLocaleString(
                ar ? 'ar-JO' : 'en-US'
            )}${places ? `.${fraction}` : ''} ${code}`;
        } catch {
            return `${value} minor units (${code})`;
        }
    }

    function applyFilters(event) {
        event.preventDefault();

        if (from && to && from > to) {
            setFilterError(t(
                'End date must follow start date.',
                'تاريخ النهاية يجب أن يكون بعد البداية.'
            ));
            return;
        }

        setFilterError('');
        setPage(1);

        setFilters({
            ...(from ? { from } : {}),
            ...(to ? { to } : {}),
            ...(currency ? { currency } : {}),
        });
    }

    const tabs = [
        ['overview', 'Overview', 'نظرة عامة', ChartNoAxesCombined],
        ['payments', 'Payments', 'المدفوعات', Wallet],
        ['refunds', 'Refunds', 'المرتجعات', RefreshCw],
        ['sellers', 'Seller settlements', 'تسويات البائعين', Receipt],
        ['trial-balance', 'Journal movements', 'حركات الحسابات', BookOpen],
        ['reconciliation', 'Reconciliation', 'المطابقة المالية', ShieldCheck],
    ];

    const data = overview.data;
    const rows = report.data?.data || report.data?.items || [];
    const lastPage = report.data?.last_page ||
        report.data?.meta?.last_page || 1;

    function table(headers, items) {
        return (
            <div className="overflow-x-auto">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b">
                            {headers.map((header, index) => (
                                <th key={index} className="p-3 text-start">
                                    {header}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {items.map((row, index) => (
                            <tr key={index} className="border-b">
                                {row.map((value, column) => (
                                    <td key={column} className="p-3">
                                        {value ?? '-'}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>

                {items.length === 0 && (
                    <p className="p-4">
                        {t('No records found.', 'لا توجد سجلات.')}
                    </p>
                )}
            </div>
        );
    }

    return (
        <main dir={ar ? 'rtl' : 'ltr'} className="account-stack">
            <section className="rounded-3xl bg-green-950 p-8 text-white">
                <Wallet size={40} />
                <h1 className="mt-4 text-3xl font-bold">
                    {t('Financial Management', 'الإدارة المالية')}
                </h1>
                <p className="mt-2 text-green-100">
                    {t(
                        'Payments, commissions, settlements and financial controls.',
                        'المدفوعات والعمولات والتسويات والرقابة المالية.'
                    )}
                </p>
            </section>

            <div className="rounded-xl border border-amber-300 p-4">
                {t(
                    'Sandbox transactions are simulated. Recorded settlements do not confirm actual payouts.',
                    'عمليات Sandbox تجريبية. تسجيل التسوية لا يعني تحويل الأموال فعلياً.'
                )}
            </div>

            <section className="account-panel account-stack">
                <form
                    className="grid gap-4 md:grid-cols-4"
                    onSubmit={applyFilters}
                >
                    <label className="account-stack">
                        {t('From', 'من تاريخ')}
                        <input
                            type="date"
                            className="account-field"
                            value={from}
                            onChange={(e) => setFrom(e.target.value)}
                        />
                    </label>

                    <label className="account-stack">
                        {t('To', 'إلى تاريخ')}
                        <input
                            type="date"
                            className="account-field"
                            value={to}
                            onChange={(e) => setTo(e.target.value)}
                        />
                    </label>

                    <label className="account-stack">
                        {t('Currency', 'العملة')}
                        <select
                            className="account-field"
                            value={currency}
                            onChange={(e) => setCurrency(e.target.value)}
                        >
                            <option value="">
                                {t('All currencies', 'جميع العملات')}
                            </option>
                            {currencies.map((item) => (
                                <option key={item.code} value={item.code}>
                                    {item.code}
                                </option>
                            ))}
                        </select>
                    </label>

                    <button type="submit" className="account-primary self-end">
                        {t('Apply filters', 'تطبيق الفلاتر')}
                    </button>
                </form>

                {filterError && (
                    <p role="alert" className="text-red-600">
                        {filterError}
                    </p>
                )}

                <div className="flex flex-wrap gap-2">
                    {tabs.map(([key, en, arabic, Icon]) => (
                        <button
                            key={key}
                            className={tab === key
                                ? 'account-primary'
                                : 'account-secondary'}
                            onClick={() => {
                                setTab(key);
                                setPage(1);
                            }}
                        >
                            <Icon size={16} />
                            {t(en, arabic)}
                        </button>
                    ))}
                </div>
            </section>

            {tab === 'overview' && (
                <>
                    {overview.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}

                    {overview.isError && (
                        <p role="alert">
                            {t('Unable to load finance data.', 'تعذر تحميل البيانات المالية.')}
                        </p>
                    )}

                    {data && (
                        <>
                            <section className="account-panel account-stack">
                                <h2 className="text-xl font-bold">
                                    {t('Captured payments', 'المدفوعات المسجلة')}
                                </h2>

                                <div className="grid gap-4 md:grid-cols-3">
                                    {data.payments.map((row) => (
                                        <article
                                            key={`${row.currency}-${row.provider}`}
                                            className="rounded-xl border p-5"
                                        >
                                            <Wallet className="text-green-700" />
                                            <p>{row.provider}</p>
                                            <strong className="text-2xl">
                                                {money(row.captured_minor, row.currency)}
                                            </strong>
                                            <p>{row.payment_count} {t('payments', 'دفعات')}</p>
                                        </article>
                                    ))}
                                </div>

                                {!data.payments.length && (
                                    <p>{t('No captured payments.', 'لا توجد مدفوعات مسجلة.')}</p>
                                )}
                            </section>

                            <section className="account-panel account-stack">
                                <h2 className="text-xl font-bold">
                                    {t('Refund totals', 'إجمالي المرتجعات')}
                                </h2>

                                {table(
                                    [
                                        t('Provider', 'المزود'),
                                        t('Count', 'العدد'),
                                        t('Refunded', 'المبلغ المسترد'),
                                    ],
                                    data.refunds.map((row) => [
                                        row.provider,
                                        row.refund_count,
                                        money(row.refunded_minor, row.currency),
                                    ])
                                )}
                            </section>

                            <section className="account-panel account-stack">
                                <h2 className="text-xl font-bold">
                                    {t('Settlement summary', 'ملخص التسويات')}
                                </h2>

                                {table(
                                    [
                                        t('Provider', 'المزود'),
                                        t('Gross', 'الإجمالي'),
                                        t('Refunds', 'المرتجعات'),
                                        t('Commission', 'العمولة'),
                                        t('Seller net', 'صافي البائع'),
                                    ],
                                    data.settlements.map((row) => [
                                        row.provider,
                                        money(row.gross_minor, row.currency, row.currency_decimals),
                                        money(row.refund_minor, row.currency, row.currency_decimals),
                                        money(row.commission_minor, row.currency, row.currency_decimals),
                                        money(row.net_minor, row.currency, row.currency_decimals),
                                    ])
                                )}
                            </section>
                        </>
                    )}
                </>
            )}

            {!['overview', 'reconciliation'].includes(tab) && (
                <section className="account-panel account-stack">
                    {report.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}
                    {report.isError && <p role="alert">{t('Unable to load report.', 'تعذر تحميل التقرير.')}</p>}

                    {tab === 'payments' && table(
                        [
                            t('Order', 'الطلب'),
                            t('Provider', 'المزود'),
                            t('Status', 'الحالة'),
                            t('Amount', 'المبلغ'),
                            t('Date', 'التاريخ'),
                        ],
                        rows.map((row) => [
                            row.order_public_id,
                            row.provider,
                            row.status,
                            money(row.amount_minor, row.currency),
                            row.created_at,
                        ])
                    )}

                    {tab === 'refunds' && table(
                        [
                            t('Order', 'الطلب'),
                            t('Provider', 'المزود'),
                            t('Quantity', 'الكمية'),
                            t('Refund', 'المبلغ المسترد'),
                            t('Date', 'التاريخ'),
                        ],
                        rows.map((row) => [
                            row.order_public_id,
                            row.provider,
                            row.quantity,
                            money(row.refund_minor, row.currency),
                            row.decided_at,
                        ])
                    )}

                    {tab === 'sellers' && table(
                        [
                            t('Organization', 'المؤسسة'),
                            t('Seller activity', 'نشاط البائع'),
                            t('Provider', 'المزود'),
                            t('Gross', 'الإجمالي'),
                            t('Refunds', 'المرتجعات'),
                            t('Commission', 'العمولة'),
                            t('Net', 'الصافي'),
                        ],
                        rows.map((row) => [
                            row.organization_id,
                            row.seller_activity_id,
                            row.provider,
                            money(row.gross_minor, row.currency, row.currency_decimals),
                            money(row.refund_minor, row.currency, row.currency_decimals),
                            money(row.commission_minor, row.currency, row.currency_decimals),
                            money(row.net_minor, row.currency, row.currency_decimals),
                        ])
                    )}

                    {tab === 'trial-balance' && table(
                        [
                            t('Code', 'الرمز'),
                            t('Account', 'الحساب'),
                            t('Debit', 'مدين'),
                            t('Credit', 'دائن'),
                            t('Net movement', 'صافي الحركة'),
                        ],
                        (report.data?.accounts || []).map((row) => [
                            row.code,
                            ar ? row.name_ar : row.name_en,
                            money(row.debit_minor, row.currency),
                            money(row.credit_minor, row.currency),
                            money(row.movement_minor, row.currency),
                        ])
                    )}

                    {tab !== 'trial-balance' && (
                        <div className="flex justify-between">
                            <button
                                className="account-secondary"
                                disabled={page <= 1}
                                onClick={() => setPage(page - 1)}
                            >
                                {t('Previous', 'السابق')}
                            </button>

                            <span>{page} / {lastPage}</span>

                            <button
                                className="account-secondary"
                                disabled={page >= lastPage}
                                onClick={() => setPage(page + 1)}
                            >
                                {t('Next', 'التالي')}
                            </button>
                        </div>
                    )}
                </section>
            )}

            {tab === 'reconciliation' && (
                <section className="account-panel account-stack">
                    <h2 className="text-xl font-bold">
                        {t('Financial consistency checks', 'فحوصات الاتساق المالي')}
                    </h2>

                    <p>
                        {t(
                            'Checks all marketplace records without modifying them. Date filters do not apply.',
                            'يفحص جميع السجلات المالية دون تعديلها. لا تنطبق فلاتر التاريخ هنا.'
                        )}
                    </p>

                    <button
                        className="account-primary"
                        disabled={reconciliation.isFetching}
                        onClick={() => reconciliation.refetch()}
                    >
                        {reconciliation.isFetching
                            ? t('Checking...', 'جاري الفحص...')
                            : t('Run reconciliation', 'تشغيل المطابقة المالية')}
                    </button>

                    {reconciliation.isError && (
                        <p role="alert">
                            {t('Reconciliation failed.', 'تعذر إجراء المطابقة.')}
                        </p>
                    )}

                    {reconciliation.data && (
                        <>
                            <p className={reconciliation.data.passed
                                ? 'font-bold text-green-700'
                                : 'font-bold text-red-700'}>
                                {reconciliation.data.passed
                                    ? t('All configured checks passed.', 'جميع الفحوصات المحددة ناجحة.')
                                    : t('Financial inconsistencies detected.', 'تم اكتشاف اختلافات مالية.')}
                            </p>

                            {reconciliation.data.checks.map((check) => (
                                <article
                                    key={check.check}
                                    className="rounded-xl border p-4"
                                >
                                    <div className="flex justify-between gap-3">
                                        <strong>
                                            {check.check.replaceAll('_', ' ')}
                                        </strong>
                                        <span className={check.passed
                                            ? 'text-green-700'
                                            : 'text-red-700'}>
                                            {check.passed
                                                ? t('Passed', 'ناجح')
                                                : `${check.issue_count} ${t('issues', 'مشكلات')}`}
                                        </span>
                                    </div>

                                    {!check.passed && (
                                        <pre className="mt-3 overflow-x-auto text-xs">
                                            {JSON.stringify(check.sample, null, 2)}
                                        </pre>
                                    )}
                                </article>
                            ))}

                            <p>{reconciliation.data.checked_at}</p>
                        </>
                    )}
                </section>
            )}
        </main>
    );
}

export default function FinanceWithCommerceMonitor() {
    const user = useKhadraMonitorAuth((state) => state.user);
    const status = useKhadraMonitorAuth((state) => state.status);

    const userId = user?.id || user?.public_id;

    const canMonitor =
        status === "authenticated"
        && Boolean(userId)
        && Array.isArray(user?.roles)
        && user.roles.includes("super_admin");

    return (
        <>
            <AdminFinancePage key={userId || "anonymous"} />

            {canMonitor && (
                <div key={userId} className="space-y-6">
                    <KhadraFinancialMonitorPanel
                        userId={userId}
                    />

                    <SubscriptionFinancialPanel
                        userId={userId}
                    />
            <MonetizationPanel userId={userId} />
<PaymentManagementPanel key={userId} userId={userId} />
<FinancialReadinessPanel
    key={userId}
    userId={userId}
/>
                </div>
            )}
        </>
    );
}