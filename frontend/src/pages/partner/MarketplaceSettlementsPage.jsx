import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import FormError from "../../components/common/FormError";
import Pagination from "../../components/common/Pagination";
import { formatMinor, marketplaceActivity, marketplaceService } from "../../services/marketplaceService";
import { useAuthStore } from "../../stores/authStore";
import { useWorkspaceStore } from "../../stores/workspaceStore";
import { normalizeApiError } from "../../utils/apiErrors";
import { reconcileSettlement } from "../../utils/marketplaceLifecycle";
import "../../styles/account.css";
import "../../styles/marketplace-lifecycle.css";

export default function MarketplaceSettlementsPage({ finance = false }) {
    const { i18n } = useTranslation();
    const actor = useAuthStore((state) => state.user);
    const activity = useWorkspaceStore((state) => marketplaceActivity(state.activeWorkspace));
    if (finance ? !actor?.permissions?.includes("finance.view") : !activity) return <Navigate to="/forbidden" replace />;

    return <Settlements key={finance ? "finance" : activity.public_id}
        activity={finance ? null : activity.public_id}
        canRecord={finance && actor.permissions.includes("finance.approve")} language={i18n.language} />;
}

function Settlements({ activity, canRecord, language }) {
    const client = useQueryClient();
    const [page, setPage] = useState(1);
    const [selected, setSelected] = useState(null);
    const arabic = language.startsWith("ar");
    const t = (ar, en) => arabic ? ar : en;
    const key = ["marketplace-settlements", activity];
    const query = useQuery({ queryKey: [...key, page], queryFn: () => marketplaceService.settlements(activity, page) });
    const record = useMutation({
        mutationFn: (shipment) => marketplaceService.recordSettlement(shipment),
        async onSuccess() {
            setSelected(null);
            await client.invalidateQueries({ queryKey: ["marketplace-settlements"] });
        },
    });
    const error = record.error || query.error;
    const failure = error && normalizeApiError(error);
    const money = (entry, amount) => formatMinor(amount, entry.currency, entry.currency_decimals, language);

    return <main className="account-panel account-stack">
        <h1 className="text-xl font-bold">{t("تسويات البائعين", "Seller settlements")}</h1>
        <p>{t("هذه سجلات تسوية تجريبية ولا تتضمن تحويلاً مالياً.", "These are sandbox settlement records. No funds are transferred.")}</p>
        {query.isPending && <p role="status">{t("جارٍ التحميل…", "Loading…")}</p>}
        {failure && <FormError message={Object.values(failure.errors).flat()[0] || failure.message} />}
        {query.isSuccess && !query.data.data.length && <p>{t("لا توجد تسويات.", "No settlements.")}</p>}
        {query.isSuccess && <ul className="account-stack">{query.data.data.map((entry) => <li key={entry.shipment_public_id} className="account-panel account-stack">
            <div>{t("الطلب", "Order")} <bdi>{entry.order_public_id}</bdi></div>
            <div>{t("الشحنة", "Shipment")} <bdi>{entry.shipment_public_id}</bdi></div>
            {entry.public_id && (
                reconcileSettlement(entry)
                    ? <div className="kh-lifecycle-success" role="status">
                        {t(
                            "المبالغ متطابقة حسابيا.",
                            "Amounts reconcile arithmetically."
                        )}
                    </div>
                    : <div className="kh-lifecycle-warning" role="alert">
                        {t(
                            "يوجد اختلاف في المبالغ المسجلة. تحتاج التسوية إلى مراجعة مالية.",
                            "Recorded amounts are inconsistent. Financial review is required."
                        )}
                    </div>
            )}

            {entry.public_id ? <dl className="grid grid-cols-2 gap-2 kh-settlement-amounts">
                <dt>{t("الإجمالي", "Gross")}</dt><dd>{money(entry, entry.gross_minor)}</dd>
                <dt>{t("الاستردادات", "Refunds")}</dt><dd>{money(entry, entry.refund_minor)}</dd>
                <dt>{t("العمولة", "Commission")}</dt><dd>{money(entry, entry.commission_minor)}</dd>
                <dt>{t("صافي المستحق", "Seller net")}</dt><dd>{money(entry, entry.net_minor)}</dd>
            </dl> : <p>{t("بانتظار التسوية", "Awaiting settlement")}</p>}
            {!entry.public_id && canRecord && query.data.meta?.sandbox_available && (
                selected === entry.shipment_public_id ? <div className="onboarding-actions">
                    <button type="button" className="account-primary" disabled={record.isPending} onClick={() => record.mutate(entry.shipment_public_id)}>
                        {t("تأكيد التسوية التجريبية", "Confirm sandbox settlement")}
                    </button>
                    <button type="button" className="account-secondary" disabled={record.isPending} onClick={() => setSelected(null)}>
                        {t("إلغاء", "Cancel")}
                    </button>
                </div> : <button type="button" className="account-secondary" disabled={record.isPending}
                    onClick={() => { record.reset(); setSelected(entry.shipment_public_id); }}>{t("مطابقة وتسجيل", "Reconcile and record")}</button>
            )}
        </li>)}</ul>}
        <Pagination meta={query.data?.meta} onChange={(value) => { setSelected(null); setPage(value); }} disabled={record.isPending} />
    </main>;
}
