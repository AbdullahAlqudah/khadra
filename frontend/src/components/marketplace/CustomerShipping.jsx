import { useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import FormError from "../common/FormError";
import { marketplaceService } from "../../services/marketplaceService";
import { normalizeApiError } from "../../utils/apiErrors";

export default function CustomerShipping({ customer, order, shipping, arabic }) {
    const t = (ar, en) => arabic ? ar : en;
    const client = useQueryClient();
    const [editing, setEditing] = useState(!shipping.destination_saved);
    const update = (result) => client.setQueryData(["marketplace-order", customer, order], (data) => ({ ...data, shipping: result }));
    const save = useMutation({
        mutationFn: (fields) => marketplaceService.destination(customer, order, fields),
        onSuccess(result) { update(result); setEditing(false); },
    });
    const receive = useMutation({
        mutationFn: (id) => marketplaceService.receive(customer, order, id),
        onSuccess(result) {
            update(result);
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
        {shipping.shipments.length > 0 && <ul className="account-stack">{shipping.shipments.map((shipment) => (
            <li key={shipment.public_id} className="account-panel account-stack">
                <strong>{shipment.seller_name}</strong>
                <span>{shipment.carrier} · <bdi>{shipment.tracking_code}</bdi></span>
                {shipment.delivered_at ? <p>{t("تم تأكيد الاستلام", "Delivery confirmed")}</p> :
                    <button type="button" className="account-secondary" disabled={receive.isPending} onClick={() => receive.mutate(shipment.public_id)}>
                        {t("تأكيد الاستلام", "Confirm receipt")}
                    </button>}
            </li>
        ))}</ul>}
    </section>;
}
