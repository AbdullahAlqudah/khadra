import { useQuery } from "@tanstack/react-query";
import paymentManagementService from "../../services/paymentManagementService";

const labels = {
    unverified_customer_binding: [
        "Unverified customer binding",
        "ملكية عميل غير موثقة",
    ],
    customer_ownership_mismatch: [
        "Customer ownership mismatch",
        "عدم تطابق ملكية العميل",
    ],
    order_amount_mismatch: [
        "Order amount mismatch",
        "عدم تطابق مبلغ الطلب",
    ],
    order_currency_mismatch: [
        "Currency mismatch",
        "عدم تطابق العملة",
    ],
    self_review: [
        "Self review",
        "مراجعة ذاتية",
    ],
    missing_statement_details: [
        "Missing statement details",
        "بيانات كشف حساب ناقصة",
    ],
    duplicate_active_transfers: [
        "Duplicate active transfers",
        "تحويلات نشطة مكررة",
    ],
    conflicting_payment_attempts: [
        "Conflicting payment attempts",
        "محاولات دفع متعارضة",
    ],
};

export default function TransferIntegrityPanel({
    userId,
    language,
}) {
    const ar = language === "ar";

    const audit = useQuery({
        queryKey: [
            "payment-management",
            userId,
            "integrity",
        ],
        queryFn: paymentManagementService.integrity,
        enabled: Boolean(userId),
        retry: false,
        refetchOnWindowFocus: false,
        gcTime: 300000,
        staleTime: 60000,
    });

    return (
        <section className="kpm-form">
            <div className="kpm-header">
                <h3>
                    {ar ? "سلامة التحويلات المالية" : "Transfer integrity"}
                </h3>

                <button
                    type="button"
                    disabled={audit.isFetching}
                    onClick={() => audit.refetch()}
                >
                    {ar ? "إعادة الفحص" : "Run audit"}
                </button>
            </div>

            {audit.isPending && (
                <p>{ar ? "جاري الفحص..." : "Checking..."}</p>
            )}

            {audit.isError && (
                <p role="alert" className="kpm-error">
                    {ar ? "تعذر إجراء الفحص." : "Audit failed."}
                </p>
            )}

            {audit.data && (
                <>
                    <p className={
                        audit.data.healthy
                            ? "kpm-muted"
                            : "kpm-error"
                    }>
                        {audit.data.healthy
                            ? (ar
                                ? "لم يرصد الفحص مخالفات ضمن القواعد الحالية."
                                : "No violations detected by current audit rules.")
                            : (ar
                                ? "توجد مخالفات تتطلب المراجعة."
                                : "Violations require investigation.")}
                    </p>

                    <div className="kpm-grid">
                        {Object.entries(
                            audit.data.violations ?? {}
                        ).map(([key, count]) => (
                            <article
                                className="kpm-metric"
                                key={key}
                            >
                                <span>
                                    {labels[key]?.[ar ? 1 : 0] ?? key}
                                </span>

                                <strong className={
                                    count > 0 ? "kpm-error" : ""
                                }>
                                    {count}
                                </strong>
                            </article>
                        ))}
                    </div>

                    <p className="kpm-muted">
                        {ar ? "آخر فحص: " : "Last checked: "}
                        {audit.data.checked_at}
                    </p>
                </>
            )}
        </section>
    );
}