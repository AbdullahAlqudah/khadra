import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import walletService from "../../services/walletService";
import { formatWalletMoney } from "../../utils/walletMoney";
import "../WalletWorkspace.css";

const violationLabels = {
    wallet_integrity: [
        "Wallet integrity",
        "سلامة المحفظة",
    ],
    transfer_integrity: [
        "Transfer integrity",
        "سلامة التحويلات",
    ],
    invalid_subscription_periods: [
        "Invalid subscription periods",
        "فترات اشتراك غير صحيحة",
    ],
    duplicate_active_subscriptions: [
        "Duplicate active subscriptions",
        "اشتراكات نشطة مكررة",
    ],
    paid_subscriptions_requiring_verification: [
        "Unverified paid subscriptions",
        "اشتراكات مدفوعة غير موثقة",
    ],
};

export default function FinancialReadinessPanel({ userId }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");

    const query = useQuery({
        queryKey: ["financial-readiness", userId],
        queryFn: walletService.financialReadiness,
        enabled: Boolean(userId),
        retry: false,
        refetchOnWindowFocus: false,
        gcTime: 300000,
        staleTime: 60000,
    });

    const report = query.data;

    const metrics = report ? [
        [
            ar ? "المحافظ" : "Wallet accounts",
            report.wallet.accounts,
        ],
        [
            ar ? "العمليات المحاسبية" : "Ledger transactions",
            report.wallet.transactions,
        ],
        [
            ar ? "اشتراكات مجانية نشطة" : "Active free subscriptions",
            report.subscriptions.active_free,
        ],
        [
            ar ? "اشتراكات بانتظار الدفع" : "Awaiting payment",
            report.subscriptions.pending_paid,
        ],
    ] : [];

    return (
        <section
            className="kw-workspace"
            dir={ar ? "rtl" : "ltr"}
        >
            <header className="kw-header">
                <div>
                    <span className="kw-eyebrow">
                        {ar ? "الرقابة المالية" : "Financial control"}
                    </span>

                    <h2>
                        {ar ? "جاهزية النظام المالي" : "Financial readiness"}
                    </h2>
                </div>

                <button
                    type="button"
                    className="kw-button"
                    disabled={query.isFetching}
                    onClick={() => query.refetch()}
                >
                    {ar ? "تحديث" : "Refresh"}
                </button>
            </header>

            <div className="kw-notice">
                {ar
                    ? "التحصيل المالي الحقيقي غير مفعل. البيانات التالية لأغراض الرقابة والتدقيق."
                    : "Live financial posting is disabled. This dashboard is for financial control and auditing."}
            </div>

            {query.isPending && (
                <p>{ar ? "جاري التحميل..." : "Loading..."}</p>
            )}

            {query.isError && (
                <p role="alert" className="kw-error">
                    {ar ? "تعذر تحميل التقرير." : "Unable to load report."}
                </p>
            )}

            {report && (
                <>
                    <div className="kw-grid">
                        {metrics.map(([label, value]) => (
                            <article className="kw-card" key={label}>
                                <span>{label}</span>
                                <strong>{value}</strong>
                            </article>
                        ))}
                    </div>

                    <h3>
                        {ar ? "مزودو الدفع" : "Payment providers"}
                    </h3>

                    <div className="kw-grid">
                        {report.providers.map((provider) => (
                            <article
                                className="kw-card"
                                key={provider.provider}
                            >
                                <b>{provider.provider.replaceAll("_", " ")}</b>

                                <span className={
                                    provider.enabled
                                        ? "kw-status-active"
                                        : "kw-status-disabled"
                                }>
                                    {provider.enabled
                                        ? (provider.simulation
                                            ? (ar ? "تجريبي" : "Sandbox")
                                            : (ar ? "مفعل" : "Enabled"))
                                        : (ar ? "غير مفعل" : "Disabled")}
                                </span>
                            </article>
                        ))}
                    </div>

                    <h3>
                        {ar ? "نتائج التدقيق" : "Audit findings"}
                    </h3>

                    <div className="kw-list">
                        {Object.entries(report.violations).map(
                            ([key, value]) => (
                                <div className="kw-list-row" key={key}>
                                    <span>
                                        {violationLabels[key]?.[ar ? 1 : 0] ?? key}
                                    </span>

                                    <strong className={
                                        value > 0 ? "kw-error" : ""
                                    }>
                                        {value}
                                    </strong>
                                </div>
                            )
                        )}
                    </div>

                    <h3>
                        {ar
                            ? "مبالغ الاشتراكات المعلقة"
                            : "Pending subscription amounts"}
                    </h3>

                    <div className="kw-grid">
                        {report.subscriptions.pending_amounts.map(
                            (record) => (
                                <article
                                    className="kw-card"
                                    key={`${record.currency}-${record.decimal_places}`}
                                >
                                    <strong>
                                        {formatWalletMoney(
                                            record.amount_minor,
                                            record.decimal_places,
                                            record.currency
                                        )}
                                    </strong>

                                    <span>
                                        {record.subscriptions}{" "}
                                        {ar ? "اشتراك" : "subscriptions"}
                                    </span>
                                </article>
                            )
                        )}
                    </div>

                    <small>
                        {ar
                            ? "المبالغ المعلقة ليست إيرادات محصلة."
                            : "Pending amounts are not collected revenue."}
                    </small>
                </>
            )}
        </section>
    );
}