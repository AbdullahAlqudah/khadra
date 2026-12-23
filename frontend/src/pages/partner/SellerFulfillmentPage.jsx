import { useRef, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Link, Navigate, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import FormError from "../../components/common/FormError";
import Pagination from "../../components/common/Pagination";
import { marketplaceActivity, marketplaceService } from "../../services/marketplaceService";
import { useWorkspaceStore } from "../../stores/workspaceStore";
import { normalizeApiError } from "../../utils/apiErrors";
import { shipmentStatus, validateDispatch } from "../../utils/marketplaceLifecycle";
import "../../styles/account.css";
import "../../styles/marketplace-lifecycle.css";

export default function SellerFulfillmentPage() {
    const { i18n } = useTranslation();
    const activity = useWorkspaceStore((state) => marketplaceActivity(state.activeWorkspace));
    const { order } = useParams();
    if (!activity) return <Navigate to="/forbidden" replace />;

    return <Fulfillment key={`${activity.public_id}-${order ?? ""}`} activity={activity.public_id} order={order} arabic={i18n.language.startsWith("ar")} />;
}

function Fulfillment({ activity, order, arabic }) {
    const [page, setPage] = useState(1);
    const [filter, setFilter] = useState("");
    const [formError, setFormError] = useState("");
    const [notice, setNotice] = useState("");
    const dispatchLock = useRef(false);
    const t = (ar, en) => arabic ? ar : en;
    const queryClient = useQueryClient();
    const listKey = ["seller-fulfillment", activity];
    const orderKey = ["seller-fulfillment-order", activity, order];
    const query = useQuery({
        queryKey: order ? orderKey : [...listKey, page, filter],
        queryFn: () => order ? marketplaceService.sellerOrder(activity, order) : marketplaceService.sellerOrders(activity, page, filter),
    });
    const send = useMutation({
        mutationFn: (fields) => marketplaceService.dispatch(activity, order, fields),
        onSuccess(result) {
            queryClient.setQueryData(orderKey, result);
            queryClient.invalidateQueries({ queryKey: listKey });
            setNotice(t(
                "تم تسجيل الشحن بنجاح.",
                "Dispatch recorded successfully."
            ));
        },
        onSettled() {
            dispatchLock.current = false;
        },
    });
    const failure = (send.error || query.error) && normalizeApiError(send.error || query.error);
    const state = (shipment) => ({
        delivered: t("تم تأكيد الاستلام", "Receipt confirmed"),
        dispatched: t("تم الشحن", "Dispatched"),
        awaiting_dispatch: t("بانتظار الشحن", "Awaiting dispatch"),
    })[shipmentStatus(shipment)];

    return <main className="account-panel account-stack">
        <h1 className="text-xl font-bold">{t("تجهيز الطلبات", "Order fulfillment")}</h1>
        {!order && <label className="account-field">{t("حالة الشحنة", "Shipment status")}
            <select value={filter} onChange={event => { setFilter(event.target.value); setPage(1); }}>
                <option value="">{t("جميع الحالات", "All statuses")}</option>
                <option value="awaiting_dispatch">{t("بانتظار الشحن", "Awaiting dispatch")}</option>
                <option value="dispatched">{t("بانتظار الاستلام", "Awaiting receipt")}</option>
                <option value="delivered">{t("تم تأكيد الاستلام", "Receipt confirmed")}</option>
            </select>
        </label>}
        {order && <Link to="/partner/fulfillment" className="auth-link">{t("العودة للطلبات", "Back to orders")}</Link>}
        {notice && <div className="kh-lifecycle-success" role="status">{notice}</div>}
        {formError && <FormError message={formError} />}
        {query.isPending && <p role="status">{t("جارٍ التحميل…", "Loading…")}</p>}
        {failure && <FormError message={Object.values(failure.errors).flat()[0] || failure.message} />}
        {query.isSuccess && (order ? <>
            <ul className="account-stack">{query.data.lines.map((line) => <li key={line.sku}>
                {arabic ? line.name_ar : line.name_en} × {line.quantity}
            </li>)}</ul>
            <div className="account-panel account-stack">
                <h2>{t("عنوان التسليم", "Delivery address")}</h2>
                <p>{query.data.destination.recipient} · <bdi>{query.data.destination.phone}</bdi></p>
                <p>{query.data.destination.governorate} · {query.data.destination.address}</p>
            </div>
            {query.data.shipment ? <p>{state(query.data.shipment)} · {query.data.shipment.carrier} · <bdi>{query.data.shipment.tracking_code}</bdi></p>
                : <form className="account-form" onSubmit={(event) => {
                    event.preventDefault();

                    if (dispatchLock.current || send.isPending) {
                        return;
                    }

                    const result = validateDispatch(
                        Object.fromEntries(new FormData(event.currentTarget))
                    );

                    if (!result.valid) {
                        setFormError(t(
                            "تحقق من شركة الشحن ورمز التتبع.",
                            "Check the carrier and tracking code."
                        ));

                        return;
                    }

                    setFormError("");
                    setNotice("");
                    dispatchLock.current = true;

                    send.mutate(result.data);
                }}>
                    <label className="account-field">{t("شركة الشحن", "Carrier")}<input name="carrier" required maxLength={100} disabled={send.isPending} /></label>
                    <label className="account-field">{t("رمز التتبع", "Tracking code")}<input name="tracking_code" dir="ltr" required maxLength={100} /></label>
                    <button type="submit" className="account-primary" disabled={send.isPending}>{t("تسجيل الشحن", "Record dispatch")}</button>
                </form>}
        </> : <>
            {!query.data.data.length && <p>{t("لا توجد طلبات بهذه الحالة.", "No orders match this status.")}</p>}
            <ul className="account-stack">{query.data.data.map((item) => <li key={item.order_public_id} className="account-panel">
                <Link className="auth-link" to={`/partner/fulfillment/${item.order_public_id}`}><bdi>{item.order_public_id}</bdi></Link>
                <p>{state(item)}</p>
            </li>)}</ul>
            <Pagination meta={query.data.meta} onChange={setPage} />
        </>)}
    </main>;
}
