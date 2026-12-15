import CommerceJourneyNavigation from "../../components/marketplace/CommerceJourneyNavigation";
import OrderPaymentStatus from "../../components/marketplace/OrderPaymentStatus";
import { sandboxPaymentAllowed } from "../../utils/orderPaymentState";
import { useRef, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Link, Navigate, useNavigate, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import FormError from "../../components/common/FormError";
import Pagination from "../../components/common/Pagination";
import CustomerShipping from "../../components/marketplace/CustomerShipping";
import CustomerReturns from "../../components/marketplace/CustomerReturns";
import CartFinancialSummary from "../../components/marketplace/CartFinancialSummary";
import { canReserveCart, lineSubtotal, validQuantity } from "../../utils/marketplacePricing";
import { canShop, formatMinor, marketplaceService } from "../../services/marketplaceService";
import { useWorkspaceStore } from "../../stores/workspaceStore";
import { normalizeApiError } from "../../utils/apiErrors";
import "../../styles/account.css";
import "../../styles/onboarding.css";

function inlineError(error) {
    if (!error) return null;
    const failure = normalizeApiError(error);
    return Object.values(failure.errors).flat()[0] || failure.message;
}

export default function MarketplaceCartPage({ history = false }) {
    const { i18n } = useTranslation();
    const workspace = useWorkspaceStore((state) => state.activeWorkspace);
    if (!canShop(workspace)) return <Navigate to="/forbidden" replace />;
    return (
        <>
            <CommerceJourneyNavigation />
            <CustomerMarketplace
                key={workspace.public_id}
                customer={workspace.public_id}
                language={i18n.language}
                history={history}
            />
        </>
    );
}

function CustomerMarketplace({ customer, language, history }) {
    const { order } = useParams();
    const navigate = useNavigate();
    const client = useQueryClient();
    const arabic = language.startsWith("ar");
    const t = (ar, en) => arabic ? ar : en;
    const cartKey = ["marketplace-cart", customer];
    const storageKey = `khadra-checkout-${customer}`;
    const checkoutLock = useRef(false);
    const [attempt, setAttempt] = useState(() => sessionStorage.getItem(storageKey));
    const [notice, setNotice] = useState("");
    const [page, setPage] = useState(1);
    const [confirmCancel, setConfirmCancel] = useState(false);
    const orderKey = ["marketplace-order", customer, order];
    const historyKey = ["marketplace-orders", customer];
    const data = useQuery({
        queryKey: history ? [...historyKey, page] : order ? orderKey : cartKey,
        queryFn: () => history ? marketplaceService.orders(customer, page)
            : order ? marketplaceService.order(customer, order) : marketplaceService.cart(customer),
    });
    const update = useMutation({
        mutationFn: ({ listing, quantity }) => marketplaceService.quantity(customer, listing, quantity),
        onSuccess(lines) {
            client.setQueryData(cartKey, lines);
            setNotice(t("حُدّثت السلة.", "Cart updated."));
        },
    });
    const checkout = useMutation({
        mutationFn: (key) => marketplaceService.checkout(customer, key),
        onSuccess(result) {
            sessionStorage.removeItem(storageKey);
            setAttempt(null);
            client.setQueryData(cartKey, []);
            client.setQueryData(["marketplace-order", customer, result.order.public_id], result);
            client.invalidateQueries({ queryKey: historyKey });
            navigate(`/customer/orders/${result.order.public_id}`);
        },
        onError(error) {
            if (error.response?.status === 422) {
                sessionStorage.removeItem(storageKey);
                setAttempt(null);
                client.invalidateQueries({ queryKey: cartKey });
                client.invalidateQueries({ queryKey: ["marketplace-offers"] });
            }
        },
        onSettled() {
            checkoutLock.current = false;
        },
    });
    const cancel = useMutation({
        mutationFn: () => marketplaceService.cancel(customer, order),
        onSuccess(result) {
            setConfirmCancel(false);
            client.setQueryData(orderKey, result);
            client.invalidateQueries({ queryKey: historyKey });
            client.invalidateQueries({ queryKey: ["marketplace-offers"] });
        },
    });
    const pay = useMutation({
        mutationFn: () => marketplaceService.simulatePayment(customer, order),
        onSuccess(result) {
            client.setQueryData(orderKey, result);
            client.invalidateQueries({ queryKey: historyKey });
            client.invalidateQueries({ queryKey: ["marketplace-offers"] });
        },
        onError() {
            client.invalidateQueries({ queryKey: orderKey });
        },
    });

    function reserve() {
        if (
            checkoutLock.current ||
            checkout.isPending ||
            update.isPending
        ) {
            return;
        }

        if (!attempt && !canReserveCart(data.data)) {
            setNotice(t(
                "راجع السلة قبل إنشاء الطلب.",
                "Review your cart before placing an order."
            ));

            return;
        }

        checkoutLock.current = true;

        try {
            setNotice("");

            const key = attempt ?? crypto.randomUUID();

            sessionStorage.setItem(storageKey, key);
            setAttempt(key);

            checkout.mutate(key);
        } catch {
            checkoutLock.current = false;

            setNotice(t(
                "تعذر بدء الطلب. حاول مرة أخرى.",
                "Unable to start checkout. Please try again."
            ));
        }
    }

    const price = (item, amount) => formatMinor(amount, item.currency, item.decimal_places, language);
    const name = (item) => arabic ? item.name_ar : item.name_en;
    const busy = update.isPending || checkout.isPending || Boolean(attempt);
    const statuses = {
        pending_payment: t("بانتظار الدفع", "Pending payment"),
        expired: t("انتهى الحجز", "Expired"),
        cancelled: t("ملغى", "Cancelled"),
        paid: t("مكتمل الدفع", "Payment complete"),
    };

    return <main className="account-panel account-stack">
        <div className="onboarding-actions">
            <h1 className="text-xl font-bold">{history ? t("طلباتي", "My orders")
                : order ? t("تفاصيل الطلب", "Order details") : t("سلة التسوق", "Shopping cart")}</h1>
            <Link to={order ? "/customer/orders" : "/catalog"} className="auth-link">
                {order ? t("العودة للطلبات", "Back to orders") : t("تصفح المنتجات", "Browse products")}
            </Link>
        </div>
        {data.isPending && <p role="status">{t("جارٍ التحميل…", "Loading…")}</p>}
        <FormError message={inlineError(data.error || update.error || checkout.error || cancel.error || pay.error)} />
        {notice && <p role="status">{notice}</p>}
        {order && data.isSuccess && <section className="account-stack">
            <p dir="ltr">{data.data.order.public_id}</p>
            <p>{data.data.order.status === "pending_payment"
                ? data.data.sandbox_payment_available
                    ? t("المخزون محجوز. الدفع التجريبي لا يخصم أموالاً.", "Stock is reserved. Sandbox payment does not charge money.")
                    : t("المخزون محجوز مؤقتاً. الدفع الإلكتروني غير متاح حالياً.", "Stock is temporarily reserved. Online payment is currently unavailable.")
                : statuses[data.data.order.status]}</p>
            <ul className="account-stack">{data.data.lines.map((item, index) => <li key={`${item.sku}-${index}`}>
                {name(item)} × {item.quantity}
            </li>)}</ul>
            <strong>{price(data.data.order, data.data.order.total_minor)}</strong>
            {data.data.order.status === "pending_payment" && <time dateTime={data.data.order.expires_at}>{new Date(data.data.order.expires_at).toLocaleString(language)}</time>}
            {data.data.payment_state && (
                <OrderPaymentStatus
                    customer={customer}
                    order={order}
                    paymentState={data.data.payment_state}
                    arabic={arabic}
                />
            )}
            {data.data.shipping && <CustomerShipping key={order} customer={customer} order={order} shipping={data.data.shipping} arabic={arabic} />}
            {data.data.order.status === "paid" && <CustomerReturns key={`returns-${order}`} customer={customer} order={order}
                lines={data.data.lines} returns={data.data.returns ?? []} arabic={arabic} />}
            {data.data.order.status === "pending_payment" && data.data.sandbox_payment_available && sandboxPaymentAllowed(data.data.payment_state) && !confirmCancel && (
                <button type="button" className="account-primary" disabled={pay.isPending || cancel.isPending} onClick={() => pay.mutate()}>
                    {t("محاكاة الدفع", "Simulate payment")}
                </button>
            )}
            {data.data.order.status === "pending_payment" && (confirmCancel ? <div className="onboarding-actions">
                <button type="button" className="account-primary" disabled={cancel.isPending || pay.isPending} onClick={() => cancel.mutate()}>
                    {t("تأكيد إلغاء الطلب", "Confirm cancellation")}
                </button>
                <button type="button" className="account-secondary" disabled={cancel.isPending} onClick={() => setConfirmCancel(false)}>
                    {t("الاحتفاظ بالطلب", "Keep order")}
                </button>
            </div> : <button type="button" className="account-secondary" disabled={pay.isPending || cancel.isPending} onClick={() => setConfirmCancel(true)}>
                {t("إلغاء الطلب", "Cancel order")}
            </button>)}
        </section>}
        {history && data.isSuccess && <>
            {!data.data.data.length && <p>{t("لا توجد طلبات.", "No orders yet.")}</p>}
            <ul className="account-stack">{data.data.data.map((item) => <li key={item.public_id} className="account-panel">
                <Link className="auth-link" to={`/customer/orders/${item.public_id}`}><bdi>{item.public_id}</bdi></Link>
                <p>{statuses[item.status]} · {price(item, item.total_minor)}</p>
            </li>)}</ul>
            <Pagination meta={data.data.meta} onChange={setPage} />
        </>}
        {!history && !order && data.isSuccess && <>
            <CartFinancialSummary
                lines={data.data}
                language={language}
                busy={update.isPending || checkout.isPending}
            />

            {attempt && (
                <div className="kh-cart-information" role="status">
                    <p>
                        {t(
                            "هناك محاولة طلب سابقة. أعد المحاولة لاسترجاع نتيجة الطلب قبل تعديل السلة.",
                            "A previous checkout attempt exists. Retry it to recover the order before changing the cart."
                        )}
                    </p>
                </div>
            )}
            {!data.data.length && <p>{t("السلة فارغة.", "Your cart is empty.")}</p>}
            <ul className="account-stack">{data.data.map((item) => <li key={item.listing_public_id} className="account-panel account-stack">
                <strong>{name(item)}</strong>
                <span>
                    {t("سعر الوحدة", "Unit price")}:{" "}
                    <bdi>{price(item, item.unit_price_minor)}</bdi>
                </span>

                <strong className="kh-cart-line-total">
                    {t("المجموع", "Subtotal")}:{" "}
                    <bdi>
                        {lineSubtotal(
                            item.unit_price_minor,
                            item.quantity
                        ) === null
                            ? "—"
                            : price(
                                item,
                                lineSubtotal(
                                    item.unit_price_minor,
                                    item.quantity
                                )
                            )}
                    </bdi>
                </strong>
                <form key={item.quantity} className="onboarding-actions" onSubmit={(event) => {
                    event.preventDefault();
                    setNotice("");
                    const quantity = Number(
                        new FormData(event.currentTarget).get("quantity")
                    );

                    if (!validQuantity(quantity) || busy) {
                        return;
                    }

                    update.mutate({
                        listing: item.listing_public_id,
                        quantity,
                    });
                }}>
                    <label className="account-field">{t("الكمية", "Quantity")}
                        <input name="quantity" type="number" min="1" max="999" defaultValue={item.quantity} required />
                    </label>
                    <button type="submit" className="account-secondary" disabled={busy}>{t("تحديث الكمية والسعر", "Update quantity and price")}</button>
                    <button type="button" className="account-secondary" disabled={busy}
                        onClick={() => update.mutate({ listing: item.listing_public_id, quantity: 0 })}>{t("إزالة", "Remove")}</button>
                </form>
            </li>)}</ul>
            {(data.data.length > 0 || attempt) && <div className="account-stack">
                <p>{t("يحجز هذا الإجراء المخزون لمدة 15 دقيقة. الدفع الإلكتروني غير متاح حالياً.", "This holds stock for 15 minutes. Online payment is currently unavailable.")}</p>
                <button type="button" className="account-primary" disabled={checkout.isPending || update.isPending || (!attempt && !canReserveCart(data.data))} onClick={reserve}>
                    {attempt ? t("استئناف الطلب", "Retry order") : t("إنشاء طلب وحجز المخزون", "Place order and hold stock")}
                </button>
            </div>}
        </>}
    </main>;
}
