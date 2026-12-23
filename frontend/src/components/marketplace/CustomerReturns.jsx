import { useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import FormError from "../common/FormError";
import { marketplaceService } from "../../services/marketplaceService";
import { normalizeApiError } from "../../utils/apiErrors";

export default function CustomerReturns({ customer, order, lines, returns, arabic }) {
    const t = (ar, en) => arabic ? ar : en;
    const client = useQueryClient();
    const [draft, setDraft] = useState(null);
    const states = { requested: t("قيد المراجعة", "Requested"), rejected: t("مرفوض", "Rejected"), refunded: t("مسترد تجريبياً", "Sandbox refund recorded") };
    const send = useMutation({
        mutationFn: (fields) => marketplaceService.requestReturn(customer, order, draft.line_id, fields),
        async onSuccess() {
            setDraft(null);
            await client.invalidateQueries({ queryKey: ["marketplace-order", customer, order] });
        },
    });
    const eligible = lines.filter((line) => line.return_eligible);
    if (!eligible.length && !returns.length) return null;
    const failure = send.error && normalizeApiError(send.error);
    const remaining = (line) => line.quantity - returns.filter((item) =>
        String(item.line_id) === String(line.line_id) && ["requested", "refunded"].includes(item.status)).reduce((total, item) => total + Number(item.quantity), 0);

    return <section className="account-stack">
        <h2 className="font-semibold">{t("الإرجاع", "Returns")}</h2>
        {returns.map((item) => <p key={item.public_id}>{arabic ? item.name_ar : item.name_en} × {item.quantity} · {states[item.status]}
            {item.decision_note ? ` · ${item.decision_note}` : ""}{item.created_at && <> · <bdi>{item.created_at}</bdi></>}</p>)}
        {!draft && eligible.filter((line) => remaining(line) > 0).map((line) => (
            <button key={line.line_id} type="button" className="account-secondary" onClick={() => {
                send.reset();
                setDraft({ ...line, key: crypto.randomUUID() });
            }}>{t("طلب إرجاع", "Request return")} · {arabic ? line.name_ar : line.name_en}</button>
        ))}
        {draft && <form className="account-form" onSubmit={(event) => {
            event.preventDefault();
            const fields = new FormData(event.currentTarget);
            send.mutate({ quantity: Number(fields.get("quantity")), reason: fields.get("reason"), request_key: draft.key });
        }}>
            <label className="account-field">{t("الكمية", "Quantity")}<input name="quantity" type="number" min="1" max={remaining(draft)} defaultValue="1" required /></label>
            <label className="account-field">{t("سبب الإرجاع", "Return reason")}<textarea name="reason" required maxLength={1000} /></label>
            {failure && <FormError message={Object.values(failure.errors).flat()[0] || failure.message} />}
            <div className="onboarding-actions">
                <button type="submit" className="account-primary" disabled={send.isPending}>{t("إرسال الطلب", "Submit request")}</button>
                <button type="button" className="account-secondary" disabled={send.isPending} onClick={() => setDraft(null)}>{t("إلغاء", "Cancel")}</button>
            </div>
        </form>}
    </section>;
}
