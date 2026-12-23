import { useQuery } from "@tanstack/react-query";
import api from "../../services/api";

import { warrantyStatusLabel } from "../../utils/warrantyStatus";

export default function WarrantyClaimHistory({ admin, ar, userKey, claim }) {
    const t = (en, arabic) => ar ? arabic : en;
    const query = useQuery({
        queryKey: ["warranty-claim-history", admin, userKey, claim],
        queryFn: async () => (await api.get(`/${admin ? "admin/customer-care" : "my-customer-care"}/claims/${encodeURIComponent(claim)}/history`)).data.data,
        enabled: Boolean(claim),
        retry: false,
        gcTime: 0,
    });
    return <section className="mt-3 rounded-xl border p-4 account-stack">
        <h4 className="font-semibold">{t("Claim history", "سجل المطالبة")}</h4>
        {query.isPending && <p role="status">{t("Loading…", "جارٍ التحميل…")}</p>}
        {query.isError && <p role="alert">{t("History unavailable.", "تعذر عرض السجل.")}</p>}
        {query.isSuccess && <>
            <p>{t("Submitted", "تاريخ التقديم")}: <bdi>{query.data.submitted_at}</bdi></p>
            <p>{t("Current status", "الحالة الحالية")}: {warrantyStatusLabel(query.data.current_status, ar)}</p>
            {query.data.events.length === 0 && <p>{t("No recorded status events for this historical claim.", "لا يوجد سجل تغييرات لهذه المطالبة السابقة.")}</p>}
            <ol className="space-y-2">{query.data.events.map(event => <li key={event.public_id} className="border-s-2 border-green-700 ps-3">
                <p>{event.from_status ? `${warrantyStatusLabel(event.from_status, ar)} → ` : ""}{warrantyStatusLabel(event.status, ar)}</p>
                <bdi className="text-sm opacity-70">{event.occurred_at}</bdi>
            </li>)}</ol>
        </>}
    </section>;
}
