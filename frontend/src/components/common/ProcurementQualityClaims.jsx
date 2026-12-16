import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { procurementService } from "../../services/procurementService";
import supplierService from "../../services/supplierWorkspaceService";
import { normalizeApiError } from "../../utils/apiErrors";
import { milliQuantity } from "../../utils/procurementQuantity";
import Pagination from "./Pagination";
import FormError from "./FormError";

function ClaimCard({ row, admin, canOpen, canReview, busy, t, ar, submit }) {
    const [notes, setNotes] = useState("");
    const [decision, setDecision] = useState("acknowledged");
    const [resolution, setResolution] = useState("unresolved");
    const [reference, setReference] = useState("");

    const labels = {
        unclaimed: t("بدون مطالبة", "Unclaimed"),
        open: t("بانتظار المورد", "Awaiting supplier"),
        acknowledged: t("أقر المورد", "Acknowledged"),
        disputed: t("اعتراض المورد", "Disputed"),
        closed: t("مغلقة", "Closed"),
    };

    const resolutions = {
        returned: t("إرجاع موثق للمورد", "Documented supplier return"),
        acknowledged_no_return: t("إقرار دون إرجاع", "Acknowledged without return"),
        unresolved: t("إغلاق دون تسوية", "Closed without agreement"),
    };

    const canCreate = admin && canOpen && !row.claim_public_id;
    const canRespond = !admin && row.status === "open";
    const canClose = admin && canReview && Number(row.can_close) === 1;

    function handleSubmit(event) {
        event.preventDefault();

        if (busy || notes.trim().length < 3) return;

        if (canCreate) {
            submit({
                kind: "open",
                fields: {
                    receipt_line_id: row.receipt_line_id,
                    notes: notes.trim(),
                },
            });
        } else if (canRespond) {
            submit({
                kind: "respond",
                claim: row.claim_public_id,
                fields: { decision, notes: notes.trim() },
            });
        } else if (canClose) {
            submit({
                kind: "close",
                claim: row.claim_public_id,
                fields: {
                    resolution,
                    notes: notes.trim(),
                    return_reference: resolution === "returned"
                        ? reference.trim() : null,
                },
            });
        }
    }

    return (
        <article className="account-panel account-stack">
            <strong>
                {ar ? row.name_ar : row.name_en}
                {" · "}<bdi>{row.sku}</bdi>
            </strong>

            <p>{t("الاستلام", "Receipt")}: <bdi>{row.receipt_reference}</bdi></p>
            <p>{t("أمر الشراء", "Purchase order")}: <bdi>{row.order_reference}</bdi></p>

            <p>
                {t("الكمية المرفوضة", "Rejected quantity")}:{" "}
                <strong><bdi>{milliQuantity(row.rejected_milli)} {row.unit}</bdi></strong>
            </p>

            <p>{t("الحالة", "Status")}: {labels[row.status || "unclaimed"]}</p>

            {row.inspection_notes && (
                <p>{t("ملاحظات الفحص", "Inspection")}: {row.inspection_notes}</p>
            )}

            {row.opened_notes && (
                <p>{t("المطالبة", "Claim")}: {row.opened_notes}</p>
            )}

            {row.supplier_notes && (
                <p>{t("رد المورد", "Supplier response")}: {row.supplier_notes}</p>
            )}

            {row.resolution && (
                <p>{t("نتيجة المراجعة", "Resolution")}: {resolutions[row.resolution]}</p>
            )}

            {row.resolution_notes && <p>{row.resolution_notes}</p>}

            {row.return_reference && (
                <p>{t("مرجع الإرجاع", "Return reference")}: <bdi>{row.return_reference}</bdi></p>
            )}

            {(canCreate || canRespond || canClose) && (
                <form className="account-form" onSubmit={handleSubmit}>

                    {canRespond && (
                        <label className="account-field">
                            {t("قرار المورد", "Supplier decision")}
                            <select value={decision} disabled={busy}
                                onChange={event => setDecision(event.target.value)}>
                                <option value="acknowledged">{t("إقرار", "Acknowledge")}</option>
                                <option value="disputed">{t("اعتراض", "Dispute")}</option>
                            </select>
                        </label>
                    )}

                    {canClose && (
                        <label className="account-field">
                            {t("نتيجة المطالبة", "Claim resolution")}
                            <select value={resolution} disabled={busy}
                                onChange={event => setResolution(event.target.value)}>
                                <option value="unresolved">{resolutions.unresolved}</option>

                                {row.status === "acknowledged" && (
                                    <>
                                        <option value="returned">{resolutions.returned}</option>
                                        <option value="acknowledged_no_return">
                                            {resolutions.acknowledged_no_return}
                                        </option>
                                    </>
                                )}
                            </select>
                        </label>
                    )}

                    {canClose && resolution === "returned" && (
                        <label className="account-field">
                            {t("مرجع الإرجاع الفعلي", "Actual return documentation")}
                            <input required minLength={3} maxLength={150}
                                value={reference} disabled={busy}
                                onChange={event => setReference(event.target.value)} />
                        </label>
                    )}

                    <label className="account-field">
                        {t("الملاحظات", "Notes")}
                        <textarea value={notes} required minLength={3}
                            maxLength={2000} disabled={busy}
                            onChange={event => setNotes(event.target.value)} />
                    </label>

                    <button type="submit" className="account-primary" disabled={busy}>
                        {canCreate
                            ? t("فتح مطالبة", "Open claim")
                            : canRespond
                                ? t("إرسال الرد", "Submit response")
                                : t("إغلاق المطالبة", "Close claim")}
                    </button>
                </form>
            )}
        </article>
    );
}

export default function ProcurementQualityClaims({
    organization,
    workspaceKey,
    orderId,
    canOpen = false,
    canReview = false,
    ar = false,
}) {
    const t = (a, e) => ar ? a : e;
    const admin = Boolean(organization);

    const [expanded, setExpanded] = useState(false);
    const [page, setPage] = useState(1);
    const [status, setStatus] = useState("all");

    const client = useQueryClient();

    const key = admin
        ? ["procurement-quality", organization]
        : ["supplier-quality", workspaceKey, orderId];

    const query = useQuery({
        queryKey: [...key, status, page],
        enabled: expanded,
        retry: false,
        queryFn: () => admin
            ? procurementService.read(organization, "quality-claims", { status, page })
            : supplierService.qualityClaims(workspaceKey, orderId, page),
    });

    const mutation = useMutation({
        mutationFn: ({ kind, claim, fields }) => {
            if (kind === "open") {
                return procurementService.write(
                    organization, "quality-claims", fields
                );
            }

            if (kind === "close") {
                return procurementService.write(
                    organization, `quality-claims/${claim}/close`, fields
                );
            }

            return supplierService.respondToClaim(
                workspaceKey, orderId, claim, fields
            );
        },
        onSuccess: () => client.invalidateQueries({ queryKey: key }),
    });

    const error = mutation.error || query.error;

    return (
        <section className="account-panel account-stack" dir={ar ? "rtl" : "ltr"}>
            <h3>{t("مطالبات الجودة والإرجاع", "Quality claims and returns")}</h3>

            <button type="button" className="account-secondary"
                aria-expanded={expanded}
                disabled={mutation.isPending}
                onClick={() => setExpanded(value => !value)}>
                {expanded ? t("إخفاء المطالبات", "Hide claims") : t("عرض المطالبات", "View claims")}
            </button>

            {expanded && (
                <>
                    <p>{t(
                        "المطالبة توثق البضائع المرفوضة دون ترحيل مالي أو تعديل المخزون.",
                        "Claims document rejected goods without financial posting or stock movement."
                    )}</p>

                    {admin && (
                        <label className="account-field">
                            {t("تصفية حسب الحالة", "Filter by status")}
                            <select value={status} disabled={mutation.isPending}
                                onChange={event => {
                                    setStatus(event.target.value);
                                    setPage(1);
                                }}>
                                <option value="all">{t("الكل", "All")}</option>
                                <option value="unclaimed">{t("بدون مطالبة", "Unclaimed")}</option>
                                <option value="open">{t("مفتوحة", "Open")}</option>
                                <option value="acknowledged">{t("تم الإقرار", "Acknowledged")}</option>
                                <option value="disputed">{t("معترض عليها", "Disputed")}</option>
                                <option value="closed">{t("مغلقة", "Closed")}</option>
                            </select>
                        </label>
                    )}

                    {query.isLoading && <p role="status">{t("جار التحميل", "Loading")}</p>}

                    {error && (
                        <FormError message={
                            Object.values(normalizeApiError(error).errors).flat()[0] ||
                            normalizeApiError(error).message
                        } />
                    )}

                    {query.isSuccess && !query.data?.data?.length && (
                        <p>{t("لا توجد مطالبات مطابقة.", "No matching claims.")}</p>
                    )}

                    {(query.data?.data ?? []).map(row => (
                        <ClaimCard
                            key={`${row.claim_public_id ?? row.receipt_line_id}:${row.status}`}
                            row={row}
                            admin={admin}
                            canOpen={canOpen}
                            canReview={canReview}
                            busy={mutation.isPending}
                            ar={ar}
                            t={t}
                            submit={mutation.mutate}
                        />
                    ))}

                    <Pagination meta={query.data} onChange={setPage}
                        disabled={mutation.isPending} />
                </>
            )}
        </section>
    );
}
