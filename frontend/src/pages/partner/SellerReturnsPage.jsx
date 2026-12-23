import { useRef, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import FormError from "../../components/common/FormError";
import Pagination from "../../components/common/Pagination";
import { marketplaceActivity, marketplaceService } from "../../services/marketplaceService";
import { useWorkspaceStore } from "../../stores/workspaceStore";
import { normalizeApiError } from "../../utils/apiErrors";
import { validateReturnDecision } from "../../utils/marketplaceLifecycle";
import "../../styles/account.css";
import "../../styles/marketplace-lifecycle.css";

export default function SellerReturnsPage() {
    const { i18n } = useTranslation();
    const activity = useWorkspaceStore((state) => marketplaceActivity(state.activeWorkspace));
    if (!activity) return <Navigate to="/forbidden" replace />;
    return <Returns key={activity.public_id} activity={activity.public_id} arabic={i18n.language.startsWith("ar")} />;
}

function Returns({ activity, arabic }) {
    const t = (ar, en) => arabic ? ar : en;
    const client = useQueryClient();
    const [page, setPage] = useState(1);
    const [filter, setFilter] = useState("");
    const [selected, setSelected] = useState(null);
    const [decision, setDecision] = useState("reject");
    const [formError, setFormError] = useState("");
    const [notice, setNotice] = useState("");
    const decisionLock = useRef(false);
    const key = ["seller-returns", activity];
    const query = useQuery({ queryKey: [...key, page, filter], queryFn: () => marketplaceService.sellerReturns(activity, page, filter) });
    const decide = useMutation({
        mutationFn: (fields) => marketplaceService.decideReturn(activity, selected.public_id, fields),
        async onSuccess() {
            setSelected(null);
            setFormError("");

            setNotice(t(
                "تم تسجيل قرار الإرجاع.",
                "Return decision recorded."
            ));

            await Promise.all([
                client.invalidateQueries({ queryKey: key }),
                client.invalidateQueries({ queryKey: ["seller-fulfillment", activity] }),
            ]);
        },
        onSettled() {
            decisionLock.current = false;
        },
    });
    const error = query.error || decide.error;
    const failure = error && normalizeApiError(error);
    const status = { requested: t("قيد المراجعة", "Requested"), rejected: t("مرفوض", "Rejected"), refunded: t("مسترد تجريبياً", "Sandbox refund recorded") };

    return <main className="account-panel account-stack">
        <h1 className="text-xl font-bold">{t("طلبات الإرجاع", "Return requests")}</h1>
        {!selected && <label className="account-field">{t("حالة الإرجاع", "Return status")}
            <select value={filter} onChange={event => { setFilter(event.target.value); setPage(1); }}>
                <option value="">{t("جميع الحالات", "All statuses")}</option>
                {Object.entries(status).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
            </select>
        </label>}
        {notice && (
            <p role="status" className="rounded-lg border border-green-200 bg-green-50 p-3 text-green-800">
                {notice}
            </p>
        )}
        {formError && <FormError message={formError} />}
        {query.isPending && <p role="status">{t("جارٍ التحميل…", "Loading…")}</p>}
        {failure && <FormError message={Object.values(failure.errors ?? {}).flat()[0] || failure.message} />}
        {query.isSuccess && !query.data.data.length && <p>{t("لا توجد طلبات إرجاع.", "No return requests.")}</p>}
        {query.isSuccess && !selected && <ul className="account-stack">{query.data.data.map((item) => <li key={item.public_id} className="account-panel account-stack">
            <strong>{arabic ? item.name_ar : item.name_en} × {item.quantity}</strong>
            <bdi>{item.order_public_id}</bdi>
            <p>{item.reason}</p>
            <p>{status[item.status]}{item.created_at && <> · <bdi>{item.created_at}</bdi></>}</p>
            {item.decision_note && <p>{t("سبب القرار", "Decision note")}: {item.decision_note}</p>}
            {item.status === "requested" && <button type="button" className="account-secondary" onClick={() => {
                decide.reset();
                setFormError("");
                setNotice("");
                setSelected(item);
                setDecision("reject");
            }}>{t("مراجعة الطلب", "Review request")}</button>}
        </li>)}</ul>}
        {selected && <form className="account-form" onSubmit={(event) => {
            event.preventDefault();

            if (decisionLock.current || decide.isPending) {
                return;
            }

            const fields = new FormData(event.currentTarget);

            const result = validateReturnDecision(
                {
                    decision,
                    decision_note: fields.get("note"),
                    restock: fields.has("restock"),
                },
                query.data?.meta?.sandbox_refunds_available
            );

            if (!result.valid) {
                setFormError(t(
                    "تحقق من القرار وسبب الإرجاع.",
                    "Check the decision and its required note."
                ));

                return;
            }

            setFormError("");
            setNotice("");
            decisionLock.current = true;

            decide.mutate(result.data);
        }}>
            <p>{selected.reason}</p>
            <label className="account-field">{t("القرار", "Decision")}
                <select
                    value={decision}
                    disabled={decide.isPending}
                    onChange={(event) => {
                        setDecision(event.target.value);
                        setFormError("");
                    }}
                >
                    <option value="reject">{t("رفض", "Reject")}</option>
                    {query.data.meta?.sandbox_refunds_available && <option value="refund">{t("استرداد تجريبي", "Sandbox refund")}</option>}
                </select>
            </label>
            <label className="account-field">{t("سبب القرار", "Decision note")}<textarea name="note" required maxLength={1000} disabled={decide.isPending} /></label>
            {decision === "refund" && <label><input type="checkbox" name="restock" disabled={decide.isPending} />{" "}
                {t("أُعيدت الكمية وهي صالحة للبيع", "Units were received and inspected for resale")}</label>}
            <div className="onboarding-actions">
                <button type="submit" className="account-primary" disabled={decide.isPending}>{t("حفظ القرار", "Record decision")}</button>
                <button type="button" className="account-secondary" disabled={decide.isPending} onClick={() => setSelected(null)}>{t("إلغاء", "Cancel")}</button>
            </div>
        </form>}
        {!selected && <Pagination meta={query.data?.meta} onChange={setPage} />}
    </main>;
}
