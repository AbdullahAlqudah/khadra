import { useState } from "react";
import {
    useMutation,
    useQuery,
    useQueryClient,
} from "@tanstack/react-query";
import Pagination from "../common/Pagination";
import { procurementService } from "../../services/procurementService";
import { formatMilli } from "../../utils/erpActionCenter";

const labels = {
    submitted_requests: ["طلبات بانتظار الاعتماد", "Requests awaiting approval"],
    approved_requests: ["طلبات غير مستكملة", "Requests awaiting allocation"],
    draft_orders: ["أوامر غير صادرة", "Draft orders"],
    overdue_orders: ["أوامر متأخرة", "Overdue orders"],
    declined_orders: ["أوامر مرفوضة من المورد", "Supplier-declined orders"],
    unclaimed_rejections: ["رفض دون مطالبة", "Rejections without claims"],
    open_quality_claims: ["مطالبات جودة مفتوحة", "Open quality claims"],
    pending_payments: ["دفعات بانتظار المراجعة", "Payments awaiting review"],
};

const statuses = {
    submitted: ["مقدّم", "Submitted"],
    approved: ["معتمد", "Approved"],
    draft: ["مسودة", "Draft"],
    ordered: ["صادر", "Issued"],
    partially_received: ["استلام جزئي", "Partially received"],
    received: ["مستلم", "Received"],
    open: ["مفتوحة", "Open"],
    unclaimed: ["دون مطالبة", "Unclaimed"],
    acknowledged: ["تم الإقرار", "Acknowledged"],
    disputed: ["متنازع عليها", "Disputed"],
    pending_review: ["بانتظار المراجعة", "Pending review"],
};

const reasons = {
    replenishment_required: ["إعادة التوريد مطلوبة", "Replenishment required"],
    sufficient_stock: ["المخزون المتوقع كافٍ", "Projected stock is sufficient"],
    open_purchase_requests: ["يوجد طلب شراء مفتوح", "Open purchase request exists"],
    draft_purchase_orders: ["يوجد أمر شراء مسودة", "Draft purchase order exists"],
    inventory_inconsistent: ["يلزم مراجعة المخزون", "Inventory review required"],
    policy_unavailable: ["السياسة غير متاحة أو تغيّرت", "Policy unavailable or changed"],
};

export default function ProcurementOperationsPanel({
    organization,
    ar,
    canPlan,
    onOpen,
}) {
    const client = useQueryClient();
    const [expanded, setExpanded] = useState(false);
    const [type, setType] = useState("");
    const [page, setPage] = useState(1);

    const t = (arabic, english) => ar ? arabic : english;
    const label = (entry) => entry?.[ar ? 0 : 1] ?? "—";
    const key = ["procurement", organization];

    const overview = useQuery({
        queryKey: [...key, "operations-overview"],
        queryFn: () => procurementService.read(
            organization,
            "operations-overview"
        ),
        enabled: expanded,
        retry: false,
        staleTime: 15000,
    });

    const isPolicies = type === "policies";

    const queue = useQuery({
        queryKey: [...key, "operations-queue", type, page],
        queryFn: () => procurementService.read(
            organization,
            isPolicies ? "operations-policies" : "operations-queue",
            isPolicies ? { page } : { type, page }
        ),
        enabled: expanded && Boolean(type) && (!isPolicies || canPlan),
        retry: false,
    });

    const create = useMutation({
        mutationFn: (row) => procurementService.write(
            organization,
            "replenishment-drafts",
            {
                ...row.fields,
                expected_quantity_milli: row.plan.recommended_milli,
            }
        ),
        onSuccess: (result) => {
            client.invalidateQueries({ queryKey: key });
            client.invalidateQueries({
                queryKey: ["erp-action-center"],
            });
            onOpen("requests", result.request.public_id);
        },
        onError: () => {
            client.invalidateQueries({
                queryKey: [...key, "operations-queue"],
            });
        },
    });

    function select(next) {
        setType(next);
        setPage(1);
        create.reset();
    }

    return (
        <section className="account-panel account-stack"
            dir={ar ? "rtl" : "ltr"}>
            <header className="flex flex-wrap items-center justify-between gap-3">
                <h3 className="text-lg font-semibold">
                    {t("مركز متابعة المشتريات", "Procurement control center")}
                </h3>

                <button type="button"
                    className="account-secondary"
                    aria-expanded={expanded}
                    onClick={() => setExpanded(!expanded)}>
                    {expanded
                        ? t("إخفاء المتابعة", "Hide operations")
                        : t("عرض المتابعة", "View operations")}
                </button>
            </header>

            {expanded && <>
                <div className="onboarding-actions">
                    <button type="button"
                        className="account-secondary"
                        disabled={overview.isFetching || queue.isFetching}
                        onClick={() => {
                            overview.refetch();
                            if (type) queue.refetch();
                        }}>
                        {t("تحديث", "Refresh")}
                    </button>
                </div>

                {overview.isPending &&
                    <p role="status">{t("جارٍ التحميل…", "Loading…")}</p>}

                {overview.isError &&
                    <p role="alert">
                        {t("تعذر تحميل تقرير المتابعة.", "Unable to load operations.")}
                    </p>}

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    {Object.entries(overview.data?.counts ?? {}).map(
                        ([code, count]) => (
                            <button type="button" key={code}
                                aria-pressed={type === code}
                                onClick={() => select(code)}
                                className={`account-panel text-start ${type === code
                                    ? "ring-2 ring-green-600"
                                    : ""}`}>
                                <span className="block text-sm">{label(labels[code])}</span>
                                <strong className="block text-2xl">
                                    {Number(count).toLocaleString(ar ? "ar-JO" : "en")}
                                </strong>
                            </button>
                        )
                    )}
                </div>

                {canPlan &&
                    <button type="button"
                        className="account-secondary"
                        aria-pressed={isPolicies}
                        onClick={() => select("policies")}>
                        {t("فحص سياسات إعادة التوريد", "Review replenishment policies")}
                    </button>}

                {type && <>
                    <h4 className="font-semibold">
                        {isPolicies
                            ? t("حالة سياسات التوريد", "Replenishment policy status")
                            : label(labels[type])}
                    </h4>

                    {queue.isPending &&
                        <p role="status">{t("جارٍ التحميل…", "Loading…")}</p>}

                    {queue.isError &&
                        <p role="alert">
                            {t("تعذر تحميل السجلات.", "Unable to load records.")}
                        </p>}

                    {create.isError &&
                        <p role="alert">
                            {t(
                                "تعذر إنشاء المسودة. راجع التوصية المحدثة قبل المحاولة.",
                                "Draft could not be created. Review the refreshed recommendation."
                            )}
                        </p>}

                    {queue.isSuccess && queue.data?.data?.length === 0 &&
                        <p>{t("لا توجد سجلات.", "No records found.")}</p>}

                    {queue.data?.data?.map((row) => isPolicies
                        ? (
                            <article key={row.policy_public_id}
                                className="account-panel account-stack">
                                <strong>
                                    {row.plan.variant?.[ar ? "name_ar" : "name_en"]
                                        || row.plan.variant?.sku
                                        || row.policy_public_id}
                                </strong>

                                <p>
                                    {t("المستودع", "Warehouse")}:{" "}
                                    {row.plan.warehouse?.code ?? row.fields.warehouse_id}
                                </p>

                                {row.plan.projected_milli != null && <p>
                                    {t("المخزون المتوقع", "Projected stock")}:{" "}
                                    <bdi>{formatMilli(row.plan.projected_milli)} {row.plan.variant?.unit}</bdi>
                                </p>}

                                <p>
                                    {t("الكمية المقترحة", "Recommended quantity")}:{" "}
                                    <bdi>{formatMilli(row.plan.recommended_milli)} {row.plan.variant?.unit}</bdi>
                                </p>

                                <p>{label(reasons[row.plan.reason])}</p>

                                {row.plan.can_create_draft &&
                                    <button type="button"
                                        className="account-primary"
                                        disabled={create.isPending || queue.isFetching}
                                        onClick={() => create.mutate(row)}>
                                        {t("إنشاء مسودة من السياسة", "Create draft from policy")}
                                    </button>}
                            </article>
                        ) : (
                            <article key={row.record_id}
                                className="account-panel account-stack">
                                <strong><bdi>{row.reference}</bdi></strong>

                                <span>{label(statuses[row.status])}</span>

                                {row.detail && <small><bdi>{row.detail}</bdi></small>}

                                {row.due_date && <small>
                                    {t("التاريخ المطلوب", "Due date")}:{" "}
                                    <bdi>{row.due_date}</bdi>
                                </small>}

                                <button type="button"
                                    className="account-secondary"
                                    onClick={() => onOpen(
                                        row.target_tab,
                                        row.target_public_id
                                    )}>
                                    {t("فتح المستند المرتبط", "Open related document")}
                                </button>
                            </article>
                        ))}

                    <Pagination meta={queue.data}
                        onChange={setPage}
                        disabled={queue.isFetching || create.isPending} />
                </>}
            </>}
        </section>
    );
}