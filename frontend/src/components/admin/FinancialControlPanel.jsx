import { useState } from "react";
import { Link } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import api from "../../services/api";
import Pagination from "../common/Pagination";
import { formatMoney } from "../integration/formatMoney";

const filters = {
    all: ["جميع الذمم", "All payables"],
    open: ["الذمم المفتوحة", "Open payables"],
    pending: ["دفعات قيد المراجعة", "Awaiting payment review"],
    exceptions: ["تعارضات مالية", "Reconciliation exceptions"],
};

const ageLabels = {
    "0_30": "0–30",
    "31_60": "31–60",
    "61_90": "61–90",
    "90_plus": "90+",
    unknown: "—",
};

const statuses = {
    unpaid: ["غير مدفوعة", "Unpaid"],
    partially_paid: ["مدفوعة جزئياً", "Partially paid"],
    paid: ["مدفوعة", "Paid"],
    not_due: ["لا توجد قيمة مستحقة", "No payable amount"],
};

export default function FinancialControlPanel({ user }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");
    const t = (a, e) => ar ? a : e;
    const label = (value) => value?.[ar ? 0 : 1] ?? "—";

    const permissions = user?.permissions ?? [];
    const identity = user?.id ?? user?.public_id;

    const allowed = Boolean(identity)
        && user?.roles?.includes("super_admin")
        && permissions.includes("finance.view");

    const canProcurement = allowed
        && permissions.includes("procurement.view")
        && permissions.includes("procurement.approve")
        && permissions.includes("organizations.view");

    const [expanded, setExpanded] = useState(false);
    const [filter, setFilter] = useState("open");
    const [page, setPage] = useState(1);
    const [currency, setCurrency] = useState("");

    const marketplace = useQuery({
        queryKey: ["finance-control", identity, "marketplace"],
        queryFn: async () => (
            await api.get("/admin/finance/control/marketplace")
        ).data.data,
        enabled: allowed && expanded,
        gcTime: 0,
        retry: false,
    });

    const procurement = useQuery({
        queryKey: [
            "finance-control", identity, "procurement",
            filter, currency, page,
        ],
        queryFn: async () => (
            await api.get("/admin/finance/control/procurement", {
                params: {
                    filter,
                    page,
                    ...(currency ? { currency } : {}),
                },
            })
        ).data.data,
        enabled: canProcurement && expanded,
        gcTime: 0,
        retry: false,
    });

    if (!allowed) return null;

    const money = (row, field) => formatMoney(
        row[field],
        Number(row.decimal_places),
        row.currency
    );

    const amounts = [
        ["accepted_minor", "قيمة المقبول", "Accepted goods value"],
        ["confirmed_paid_minor", "المدفوع المسجل", "Recorded confirmed payments"],
        ["outstanding_minor", "الرصيد المفتوح", "Outstanding balance"],
        ["pending_minor", "قيد المراجعة", "Pending review"],
    ];

    const queues = [
        ["missing_invoices", "مستندات مبيعات ناقصة", "Missing sales documents", "/admin/invoices"],
        ["missing_credit_notes", "إشعارات دائنة ناقصة", "Missing credit notes", "/admin/invoices"],
        ["settlement_review", "شحنات لم تسوّ بعد انتهاء فترة الإرجاع", "Shipments awaiting settlement review", "/admin/settlements"],
        ["transfer_review", "حوالات بانتظار المتابعة", "Transfers awaiting review", "/admin/finance"],
    ];

    const records = procurement.data?.records;

    return (
        <section className="account-panel account-stack"
            dir={ar ? "rtl" : "ltr"}>
            <header className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="text-xl font-bold">
                    {t("مركز الرقابة المالية", "Financial control center")}
                </h2>

                <button type="button"
                    className="account-secondary"
                    aria-expanded={expanded}
                    onClick={() => setExpanded(!expanded)}>
                    {expanded
                        ? t("إخفاء التقرير", "Hide report")
                        : t("عرض التقرير", "View report")}
                </button>
            </header>

            {expanded && <>
                <p className="rounded-xl bg-amber-50 p-4 text-amber-900">
                    {t(
                        "هذه سجلات تشغيلية ورقابية. لا تعني إيرادات محققة أو ترحيلاً مالياً حياً. الدفعات قيد المراجعة لا تخصم من الذمم.",
                        "Operational records only. These are not recognized revenue or live accounting postings. Pending payments do not reduce payables."
                    )}
                </p>

                <button type="button"
                    className="account-secondary"
                    disabled={marketplace.isFetching ||
                        (canProcurement && procurement.isFetching)}
                    onClick={() => {
                        marketplace.refetch();
                        if (canProcurement) procurement.refetch();
                    }}>
                    {t("تحديث التقارير", "Refresh reports")}
                </button>

                {marketplace.isPending &&
                    <p role="status">{t("جارٍ التحميل", "Loading")}</p>}

                {marketplace.isError &&
                    <p role="alert">{t("تعذر تحميل تقرير السوق", "Unable to load marketplace report")}</p>}

                {marketplace.data && <>
                    <h3 className="font-semibold">
                        {t("قوائم المتابعة المالية", "Financial follow-up queues")}
                    </h3>

                    <div className="grid gap-3 sm:grid-cols-2">
                        {queues.map(([key, arabic, english, path]) => (
                            <article key={key} className="rounded-xl border p-4">
                                <strong>{t(arabic, english)}</strong>
                                <p className="my-3 text-2xl font-bold">
                                    {marketplace.data.queues[key]}
                                </p>
                                <Link to={path} className="auth-link">
                                    {t("فتح القسم", "Open workspace")}
                                </Link>
                            </article>
                        ))}
                    </div>

                    <h3 className="font-semibold">
                        {t("المستندات حسب العملة والمزود", "Documents by currency and provider")}
                    </h3>

                    {marketplace.data.documents.length === 0 &&
                        <p>{t("لا توجد مستندات", "No documents")}</p>}

                    {marketplace.data.documents.map(row => (
                        <article
                            key={`${row.currency}:${row.decimal_places}:${row.provider}`}
                            className="account-panel account-stack">
                            <strong>{row.currency} · {row.provider}</strong>
                            <p>
                                {t("عدد المستندات", "Documents")}:{" "}
                                {row.document_count}
                            </p>
                            <p>
                                {t("الفواتير المسجلة", "Documented invoices")}:{" "}
                                <bdi>{money(row, "invoiced_minor")}</bdi>
                            </p>
                            <p>
                                {t("الإشعارات الدائنة", "Credit notes")}:{" "}
                                <bdi>{money(row, "credit_minor")}</bdi>
                            </p>
                        </article>
                    ))}

                    <h3 className="font-semibold">
                        {t("التسويات المسجلة", "Recorded settlements")}
                    </h3>

                    {marketplace.data.settlements.length === 0 &&
                        <p>{t("لا توجد تسويات", "No settlements")}</p>}

                    {marketplace.data.settlements.map(row => (
                        <article
                            key={`${row.currency}:${row.decimal_places}:${row.provider}`}
                            className="account-panel account-stack">
                            <strong>{row.currency} · {row.provider}</strong>

                            {[
                                ["gross_minor", "الإجمالي", "Gross"],
                                ["refund_minor", "المبالغ المستردة", "Refunds"],
                                ["commission_minor", "العمولات", "Commissions"],
                                ["net_minor", "صافي التسوية", "Net settlement"],
                            ].map(([field, arabic, english]) => (
                                <p key={field}>
                                    {t(arabic, english)}:{" "}
                                    <bdi>{money(row, field)}</bdi>
                                </p>
                            ))}
                        </article>
                    ))}
                </>}

                {canProcurement && <>
                    <h3 className="text-lg font-semibold">
                        {t("رقابة ذمم الموردين", "Supplier payable control")}
                    </h3>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <label className="account-field">
                            {t("الحالة", "Status")}
                            <select value={filter} onChange={event => {
                                setFilter(event.target.value);
                                setPage(1);
                            }}>
                                {Object.entries(filters).map(([key, value]) => (
                                    <option key={key} value={key}>
                                        {label(value)}
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label className="account-field">
                            {t("رمز العملة", "Currency code")}
                            <input
                                value={currency}
                                maxLength={3}
                                placeholder="JOD"
                                onChange={event => {
                                    setCurrency(
                                        event.target.value.toUpperCase()
                                            .replace(/[^A-Z]/g, "").slice(0, 3)
                                    );
                                    setPage(1);
                                }}
                            />
                        </label>
                    </div>

                    {procurement.isPending &&
                        <p role="status">{t("جارٍ التحميل", "Loading")}</p>}

                    {procurement.isError &&
                        <p role="alert">
                            {t("تعذر تحميل الذمم", "Unable to load payables")}
                        </p>}

                    {!!procurement.data?.scope_issues && (
                        <p role="alert" className="rounded-xl bg-red-50 p-4 text-red-800">
                            {t("تعارضات في ارتباط الذمم", "Payable scope discrepancies")}:{" "}
                            {procurement.data.scope_issues}
                        </p>
                    )}

                    {procurement.data?.summary.map(row => (
                        <article key={`${row.currency}:${row.decimal_places}`}
                            className="account-panel account-stack">
                            <h4 className="font-bold">{row.currency}</h4>

                            <div className="grid gap-3 sm:grid-cols-2">
                                {amounts.map(([field, arabic, english]) => (
                                    <div key={field} className="rounded-xl border p-3">
                                        <small>{t(arabic, english)}</small>
                                        <strong className="block text-lg">
                                            <bdi>{money(row, field)}</bdi>
                                        </strong>
                                    </div>
                                ))}
                            </div>

                            <p>
                                {t("دفعات بانتظار المراجعة", "Pending payments")}:{" "}
                                {row.pending_count}
                            </p>

                            <p>
                                {t("ذمم تحتاج تسوية", "Payables requiring reconciliation")}:{" "}
                                {row.exception_count}
                            </p>
                        </article>
                    ))}

                    <h4 className="font-semibold">
                        {t("أعمار الذمم المفتوحة", "Open payable aging")}
                    </h4>

                    <small>
                        {t(
                            "العمر محسوب من تاريخ إنشاء الذمة وليس تاريخ الاستحقاق التعاقدي.",
                            "Age is measured from payable creation, not contractual due date."
                        )}
                    </small>

                    <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                        {procurement.data?.aging.map(row => (
                            <div key={`${row.currency}:${row.decimal_places}:${row.age_bucket}`}
                                className="rounded-xl border p-3">
                                <small>
                                    {ageLabels[row.age_bucket]} {t("يوم", "days")}
                                </small>

                                <strong className="block">
                                    <bdi>{money(row, "outstanding_minor")}</bdi>
                                </strong>
                            </div>
                        ))}
                    </div>

                    <h4 className="font-semibold">
                        {t("مستندات الذمم", "Payable documents")}
                    </h4>

                    {records?.data?.length === 0 &&
                        <p>{t("لا توجد سجلات", "No records")}</p>}

                    {records?.data?.map(row => (
                        <article key={row.public_id}
                            className="account-panel account-stack">
                            <strong>{row.organization_name}</strong>
                            <bdi>{row.order_reference}</bdi>
                            <p>{label(statuses[row.status])}</p>

                            {amounts.map(([field, arabic, english]) => (
                                <p key={field}>
                                    {t(arabic, english)}:{" "}
                                    <bdi>{money(row, field)}</bdi>
                                </p>
                            ))}

                            {Number(row.requires_reconciliation) === 1 &&
                                <p role="alert" className="text-red-700">
                                    {t("تحتاج تسوية مالية", "Reconciliation required")}
                                </p>}

                            <Link className="account-secondary"
                                to={`/admin/procurement?organization=${encodeURIComponent(row.organization_public_id)}&order=${encodeURIComponent(row.order_public_id)}`}>
                                {t("فتح أمر الشراء والدفعات", "Open purchase order and payments")}
                            </Link>
                        </article>
                    ))}

                    <Pagination meta={records}
                        onChange={setPage}
                        disabled={procurement.isFetching} />
                </>}
            </>}
        </section>
    );
}