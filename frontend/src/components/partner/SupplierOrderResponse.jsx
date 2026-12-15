import { useState } from "react";
import { useTranslation } from "react-i18next";
import { useQuery, useQueryClient } from "@tanstack/react-query";

import service from "../../services/supplierWorkspaceService";
import { normalizeApiError } from "../../utils/apiErrors";

export default function SupplierOrderResponse({
    workspaceKey,
    publicId,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const client = useQueryClient();

    const key = [
        "supplier-workspace",
        workspaceKey,
        "order-response",
        publicId,
    ];

    const query = useQuery({
        queryKey: key,
        queryFn: () => service.orderResponse(
            workspaceKey,
            publicId
        ),
        retry: false,
    });

    const [action, setAction] = useState("");
    const [notes, setNotes] = useState("");
    const [tracking, setTracking] = useState("");
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");

    const labels = {
        accepted: t("قبول الطلب", "Accept order"),
        declined: t("رفض الطلب", "Decline order"),
        preparing: t("بدء التجهيز", "Start preparation"),
        dispatched: t("تم الإرسال", "Confirm dispatch"),
    };

    const statuses = {
        accepted: t("مقبول", "Accepted"),
        declined: t("مرفوض من المورد", "Supplier declined"),
        preparing: t("قيد التجهيز", "Preparing"),
        dispatched: t("تم الإرسال", "Dispatched"),
    };

    const allowed = query.data?.allowed_actions ?? [];

    const valid = allowed.includes(action)
        && (action !== "declined" || notes.trim().length > 0)
        && notes.length <= 2000
        && tracking.length <= 100;

    async function submit(event) {
        event.preventDefault();

        if (busy || !valid) return;

        setBusy(true);
        setError("");
        setSuccess("");

        try {
            const result = await service.respondToOrder(
                workspaceKey,
                publicId,
                {
                    status: action,
                    notes: notes.trim() || null,
                    tracking_reference:
                        action === "dispatched"
                            ? tracking.trim() || null
                            : null,
                }
            );

            client.setQueryData(key, result);

            setAction("");
            setNotes("");
            setTracking("");

            setSuccess(t(
                "تم تسجيل استجابتك بنجاح.",
                "Your response has been recorded."
            ));
        } catch (failure) {
            setError(normalizeApiError(failure).message);
            await query.refetch();
        } finally {
            setBusy(false);
        }
    }

    if (query.isPending) {
        return (
            <p role="status">
                {t("جاري تحميل حالة التوريد...", "Loading supplier response...")}
            </p>
        );
    }

    if (query.isError) {
        return (
            <div role="alert" className="account-error">
                <p>{normalizeApiError(query.error).message}</p>
                <button
                    type="button"
                    className="account-secondary"
                    onClick={() => query.refetch()}
                >
                    {t("إعادة المحاولة", "Retry")}
                </button>
            </div>
        );
    }

    return (
        <section className="supplier-response-panel">
            <header>
                <h3>{t("استجابة المورد", "Supplier response")}</h3>

                <p className="supplier-response-status">
                    {statuses[query.data?.status] ??
                        t("بانتظار الاستجابة", "Awaiting response")}
                </p>
            </header>

            <p className="supplier-movement-note">
                {t(
                    "استجابة المورد لا تعني استلام البضاعة أو تسجيل دفعة مالية.",
                    "A supplier response does not confirm goods receipt or payment."
                )}
            </p>

            {error && (
                <p role="alert" className="account-error">
                    {error}
                </p>
            )}

            {success && (
                <p role="status" className="supplier-response-success">
                    {success}
                </p>
            )}

            {allowed.length > 0 && (
                <form onSubmit={submit}>
                    <fieldset disabled={busy}>
                        <legend>
                            {t("الإجراء التالي", "Next action")}
                        </legend>

                        <div className="supplier-actions">
                            {allowed.map(item => (
                                <button
                                    key={item}
                                    type="button"
                                    className="supplier-catalog-option"
                                    aria-pressed={action === item}
                                    onClick={() => {
                                        setAction(item);
                                        setError("");
                                        setSuccess("");
                                    }}
                                >
                                    {labels[item]}
                                </button>
                            ))}
                        </div>

                        {action && (
                            <>
                                <label>
                                    {action === "declined"
                                        ? t("سبب الرفض", "Decline reason")
                                        : t("ملاحظات اختيارية", "Optional notes")}

                                    <textarea
                                        rows={3}
                                        maxLength={2000}
                                        required={action === "declined"}
                                        value={notes}
                                        onChange={event =>
                                            setNotes(event.target.value)
                                        }
                                    />
                                </label>

                                {action === "dispatched" && (
                                    <label>
                                        {t("رقم التتبع الاختياري", "Optional tracking reference")}

                                        <input
                                            maxLength={100}
                                            value={tracking}
                                            onChange={event =>
                                                setTracking(event.target.value)
                                            }
                                        />
                                    </label>
                                )}

                                <button
                                    type="submit"
                                    className="account-primary"
                                    disabled={!valid || busy}
                                >
                                    {busy
                                        ? t("جاري الحفظ...", "Saving...")
                                        : t("تأكيد الإجراء", "Confirm action")}
                                </button>
                            </>
                        )}
                    </fieldset>
                </form>
            )}

            {allowed.length === 0 && (
                <p>{t(
                    "لا توجد إجراءات إضافية متاحة حاليا.",
                    "No further actions are currently available."
                )}</p>
            )}

            <h4>{t("سجل الاستجابات", "Response history")}</h4>

            {(query.data?.history ?? []).length === 0 && (
                <p>{t("لا توجد استجابات سابقة.", "No previous responses.")}</p>
            )}

            <ol className="supplier-response-timeline">
                {(query.data?.history ?? []).map(item => (
                    <li key={item.public_id}>
                        <strong>
                            {statuses[item.status] ?? item.status}
                        </strong>

                        <small>{item.created_at}</small>

                        {item.notes && <p>{item.notes}</p>}

                        {item.tracking_reference && (
                            <p>
                                {t("رقم التتبع", "Tracking")}:{" "}
                                {item.tracking_reference}
                            </p>
                        )}
                    </li>
                ))}
            </ol>
        </section>
    );
}