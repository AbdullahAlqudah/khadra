import { useRef, useState } from "react";
import { Link } from "react-router-dom";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import api from "../../services/api";
import { initializeCsrf } from "../../services/csrfService";

export default function ServiceExecutionPanel({
    data,
    ar,
    admin = false,
    user,
}) {
    const client = useQueryClient();
    const execution = data.execution;
    const request = data.request;
    const latest = execution?.latest_report;
    const requestKey = useRef(null);

    const t = (a, e) => ar ? a : e;
    const permissions = user?.permissions ?? [];

    const [budget, setBudget] = useState("");
    const [start, setStart] = useState("");
    const [end, setEnd] = useState("");
    const [summary, setSummary] = useState("");
    const [comment, setComment] = useState("");

    const acceptedQuote = data.quotes?.find(
        quote => quote.status === "accepted"
    );

    const canCreate = admin
        && permissions.includes("services.update")
        && permissions.includes("projects.create")
        && !execution
        && acceptedQuote
        && ["accepted", "scheduled", "in_progress"].includes(request.status);

    const canReport = admin
        && permissions.includes("services.update")
        && permissions.includes("projects.view")
        && execution?.project_status === "completed"
        && request.status === "in_progress"
        && (!latest || latest.status === "changes_requested");

    const canDecide = !admin
        && request.status === "in_progress"
        && latest?.status === "submitted";

    const save = useMutation({
        mutationFn: async ({ path, payload }) => {
            await initializeCsrf();
            return (await api.post(path, payload)).data.data;
        },
        onSuccess: async () => {
            requestKey.current = null;
            setSummary("");
            setComment("");

            await client.invalidateQueries({
                queryKey: ["admin-agricultural-operations"],
            });

            await client.invalidateQueries({
                queryKey: ["my-agricultural-details"],
            });

            await client.invalidateQueries({
                queryKey: ["my-agricultural-requests"],
            });

            await client.invalidateQueries({
                queryKey: ["projects"],
            });
        },
    });

    if (!canCreate && !execution) return null;

    const adminPath = `/admin/agricultural-services/requests/${request.public_id}/execution`;
    const customerPath = `/customer/agricultural-services/requests/${request.public_id}/execution`;

    const labels = {
        draft: ["مسودة", "Draft"],
        active: ["قيد التنفيذ", "Active"],
        on_hold: ["متوقف مؤقتاً", "On hold"],
        completed: ["مكتمل", "Completed"],
        submitted: ["بانتظار مراجعة العميل", "Awaiting customer review"],
        accepted: ["مقبول من العميل", "Accepted by customer"],
        changes_requested: ["طلب تصحيح", "Changes requested"],
    };

    const status = (value) => labels[value]?.[ar ? 0 : 1] ?? value;

    return (
        <section className="account-panel account-stack"
            dir={ar ? "rtl" : "ltr"}>
            <h3 className="font-bold text-lg">
                {t("تنفيذ الخدمة وتسليمها", "Service execution and delivery")}
            </h3>

            {save.isError && <p role="alert" className="text-red-700">
                {Object.values(save.error?.response?.data?.errors ?? {})
                    .flat().join(" · ")
                    || save.error?.response?.data?.message
                    || t("تعذر الحفظ", "Unable to save")}
            </p>}

            {canCreate && (
                <form className="account-stack" onSubmit={event => {
                    event.preventDefault();

                    save.mutate({
                        path: adminPath,
                        payload: {
                            budget,
                            starts_on: start,
                            ends_on: end,
                        },
                    });
                }}>
                    <p>
                        {t("عرض السعر المقبول", "Accepted quotation")}:{" "}
                        <bdi>{acceptedQuote.amount} {acceptedQuote.currency_code}</bdi>
                    </p>

                    <label className="account-field">
                        {t("ميزانية التنفيذ الداخلية", "Internal execution budget")}

                        <input type="number" min="0" step="0.001"
                            required value={budget}
                            onChange={event => setBudget(event.target.value)} />
                    </label>

                    <label className="account-field">
                        {t("تاريخ البداية", "Start date")}
                        <input type="date" required value={start}
                            onChange={event => setStart(event.target.value)} />
                    </label>

                    <label className="account-field">
                        {t("تاريخ النهاية", "End date")}
                        <input type="date" required min={start || undefined}
                            value={end} onChange={event => setEnd(event.target.value)} />
                    </label>

                    <button className="account-primary" disabled={save.isPending}>
                        {t("إنشاء مشروع تنفيذ", "Create execution project")}
                    </button>
                </form>
            )}

            {execution && <>
                <p>
                    {t("حالة مشروع التنفيذ", "Execution project status")}:{" "}
                    <strong>{status(execution.project_status)}</strong>
                </p>

                {admin && execution.project_public_id &&
                    permissions.includes("projects.view") && (
                        <Link className="account-secondary"
                            to={`/admin/projects?project=${encodeURIComponent(execution.project_public_id)}`}>
                            {t("فتح مشروع التنفيذ", "Open execution project")}
                        </Link>
                    )}

                {execution.reports?.map(report => (
                    <article key={report.public_id}
                        className="rounded-xl border p-4 space-y-2">
                        <strong>
                            {t("تقرير التسليم", "Delivery report")} #{report.version}
                        </strong>

                        <p className="whitespace-pre-wrap">{report.summary}</p>
                        <p>{status(report.status)}</p>

                        {report.customer_comment &&
                            <p>{report.customer_comment}</p>}
                    </article>
                ))}

                {canReport && (
                    <form className="account-stack" onSubmit={event => {
                        event.preventDefault();

                        if (!requestKey.current) {
                            requestKey.current = crypto.randomUUID();
                        }

                        save.mutate({
                            path: `${adminPath}/reports`,
                            payload: {
                                summary,
                                request_key: requestKey.current,
                            },
                        });
                    }}>
                        <label className="account-field">
                            {t("تقرير الأعمال المنفذة للعميل", "Customer delivery report")}
                            <textarea required minLength={10} maxLength={10000}
                                value={summary} onChange={event => {
                                    setSummary(event.target.value);
                                    requestKey.current = null;
                                }} />
                        </label>

                        <button type="submit" className="account-primary"
                            disabled={save.isPending}>
                            {t("إرسال تقرير التسليم", "Submit delivery report")}
                        </button>
                    </form>
                )}

                {canDecide && (
                    <div className="account-stack">
                        <label className="account-field">
                            {t("ملاحظاتك على الأعمال المنفذة", "Your delivery feedback")}
                            <textarea maxLength={3000} value={comment}
                                onChange={event => setComment(event.target.value)} />
                        </label>

                        <p>
                            {t(
                                "قبول التقرير يؤكد قبول الأعمال، ولا ينشئ دفعة مالية.",
                                "Acceptance confirms the delivered work and does not create a payment."
                            )}
                        </p>

                        <div className="onboarding-actions">
                            {[
                                ["accepted", t("قبول الأعمال", "Accept delivery")],
                                ["changes_requested", t("طلب تصحيح التقرير", "Request report correction")],
                            ].map(([decision, title]) => (
                                <button key={decision} type="button"
                                    className="account-secondary"
                                    disabled={save.isPending ||
                                        (decision === "changes_requested" && !comment.trim())}
                                    onClick={() => save.mutate({
                                        path: `${customerPath}/reports/${latest.public_id}/decision`,
                                        payload: { decision, comment },
                                    })}>
                                    {title}
                                </button>
                            ))}
                        </div>
                    </div>
                )}

                {latest?.status === "accepted" &&
                    <p role="status" className="text-green-700">
                        {t("تم قبول تقرير التسليم", "Delivery report accepted")}
                    </p>}
            </>}
        </section>
    );
}