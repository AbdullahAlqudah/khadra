import { useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import FormError from "../common/FormError";
import { marketplaceService } from "../../services/marketplaceService";
import { normalizeApiError } from "../../utils/apiErrors";

export default function CustomerShipping({ customer, order, shipping, arabic }) {
    const t = (ar, en) => arabic ? ar : en;
    const client = useQueryClient();
    const [editing, setEditing] = useState(!shipping.destination_saved);
    const [confirming, setConfirming] = useState(null);
    const update = (result) => client.setQueryData(["marketplace-order", customer, order], (data) => ({ ...data, shipping: result }));
    const save = useMutation({
        mutationFn: (fields) => marketplaceService.destination(customer, order, fields),
        onSuccess(result) { update(result); setEditing(false); },
    });
    const receive = useMutation({
        mutationFn: (id) => marketplaceService.receive(customer, order, id),
        onSuccess(result) {
            update(result);
            setConfirming(null);
            client.invalidateQueries({ queryKey: ["marketplace-order", customer, order] });
        },
    });
    const failure = (save.error || receive.error) && normalizeApiError(save.error || receive.error);

    return <section className="account-stack">
        <h2 className="font-semibold">{t("الشحن", "Shipping")}</h2>
        {failure && <FormError message={Object.values(failure.errors).flat()[0] || failure.message} />}
        {editing && !shipping.shipments.length && <form className="account-form" onSubmit={(event) => {
            event.preventDefault();
            save.mutate(Object.fromEntries(new FormData(event.currentTarget)));
        }}>
            <p>{t("سيُشارَك عنوان التسليم مع بائعي هذا الطلب.", "Your delivery address will be shared with the sellers on this order.")}</p>
            <label className="account-field">{t("اسم المستلم", "Recipient")}<input name="recipient" required maxLength={150} /></label>
            <label className="account-field">{t("هاتف المستلم", "Phone")}<input name="phone" type="tel" required maxLength={28} /></label>
            <label className="account-field">{t("المحافظة", "Governorate")}<input name="governorate" required maxLength={100} /></label>
            <label className="account-field">{t("عنوان التسليم", "Delivery address")}<textarea name="address" required maxLength={500} /></label>
            <button type="submit" className="account-primary" disabled={save.isPending}>{t("حفظ عنوان التسليم", "Save delivery address")}</button>
        </form>}
        {shipping.destination_saved && !shipping.shipments.length && !editing && <>
            <p>{t("حُفظ العنوان. بانتظار الشحن.", "Address saved. Awaiting dispatch.")}</p>
            <button type="button" className="account-secondary" onClick={() => setEditing(true)}>{t("تعديل العنوان", "Change address")}</button>
        </>}
        {Number.isInteger(shipping.seller_count) && shipping.seller_count > 0 && <dl className="grid grid-cols-1 gap-2 sm:grid-cols-3">
            {[
                [t("بانتظار الشحن", "Awaiting dispatch"), shipping.awaiting_dispatch],
                [t("بانتظار الاستلام", "Awaiting receipt"), shipping.awaiting_receipt],
                [t("تم تأكيد الاستلام", "Receipt confirmed"), shipping.received],
            ].map(([label, count]) => <div key={label} className="rounded-lg border border-slate-200 p-3">
                <dt className="text-sm">{label}</dt><dd className="font-semibold">{count}</dd>
            </div>)}
        </dl>}
        {shipping.shipments.length > 0 && <ul className="account-stack">{shipping.shipments.map((shipment) => (
            <li key={shipment.public_id} className="account-panel account-stack">
                <strong>{shipment.seller_name}</strong>
                <span>{shipment.carrier} · <bdi>{shipment.tracking_code}</bdi></span>
                {shipment.dispatched_at && <p>{t("وقت الإرسال", "Dispatched at")}: <bdi>{shipment.dispatched_at}</bdi></p>}
                {shipment.delivered_at ? <>
                    <p>{t("تم تأكيد الاستلام", "Delivery confirmed")}: <bdi>{shipment.delivered_at}</bdi></p>
                    {shipment.return_deadline && <p>{t("آخر موعد للإرجاع (UTC)", "Return deadline (UTC)")}: <bdi>{shipment.return_deadline}</bdi></p>}
                </> : confirming === shipment.public_id ? <div className="account-stack" role="group" aria-label={t("تأكيد الاستلام الفعلي", "Confirm actual receipt")}>
                    <p>{t("أكد فقط بعد استلام كامل شحنة هذا البائع. يبدأ احتساب فترة الإرجاع من الاستلام.", "Confirm only after receiving this seller's entire shipment. The return window starts at receipt.")}</p>
                    <button type="button" className="account-primary" disabled={receive.isPending} onClick={() => receive.mutate(shipment.public_id)}>{t("نعم، استلمت الشحنة", "Yes, I received the shipment")}</button>
                    <button type="button" className="account-secondary" disabled={receive.isPending} onClick={() => setConfirming(null)}>{t("ليس الآن", "Not now")}</button>
                </div> : <button type="button" className="account-secondary" disabled={receive.isPending} onClick={() => { receive.reset(); setConfirming(shipment.public_id); }}>
                    {t("تأكيد الاستلام", "Confirm receipt")}
                </button>}
            </li>
        ))}</ul>}
    </section>;
}
