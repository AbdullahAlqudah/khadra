import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { ClipboardList, X } from "lucide-react";

import service from "../../services/supplierWorkspaceService";
import ProcurementQualityClaims from "../common/ProcurementQualityClaims";
import SupplierOrderResponse from "./SupplierOrderResponse";
import { normalizeApiError } from "../../utils/apiErrors";

import {
    milliQuantity,
    outstandingQuantity,
} from "../../utils/procurementQuantity";

export default function SupplierPurchaseOrderDetails({
    workspaceKey,
    publicId,
    onClose,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const query = useQuery({
        queryKey: [
            "supplier-workspace",
            workspaceKey,
            "order",
            publicId,
        ],
        queryFn: () => service.order(workspaceKey, publicId),
        retry: false,
    });

    const order = query.data?.order;
    const lines = query.data?.lines ?? [];
    const reservations = query.data?.reservations ?? [];
    const financial = query.data?.financial_summary;
    const payments = query.data?.payments ?? [];

    const reservationLabels = {
        reserved: t("محجوز", "Reserved"),
        dispatched: t("تم الشحن", "Dispatched"),
        released: t("تم تحرير الحجز", "Released"),
    };

    const financialLabels = {
        unpaid: t("غير مدفوع", "Unpaid"),
        partially_paid: t("مدفوع جزئيا", "Partially paid"),
        paid: t("مدفوع", "Paid"),
        not_due: t("لا توجد مستحقات", "Not due"),
        pending_review: t("بانتظار المراجعة", "Pending review"),
        rejected: t("مرفوض", "Rejected"),
        confirmed: t("مؤكد", "Confirmed"),
    };

    function formatMoney(value) {
        const scale = Number(order?.currency_decimal_places ?? 0);
        const amount = BigInt(String(value ?? 0));
        const factor = 10n ** BigInt(scale);
        const whole = amount / factor;
        const fraction = String(amount % factor).padStart(scale, "0");

        return `${whole}${scale ? `.${fraction}` : ""} ${order?.currency ?? ""}`;
    }

    const statusLabels = {
        ordered: t("طلب صادر", "Issued"),
        partially_received: t("استلام جزئي", "Partially received"),
        received: t("مستلم", "Received"),
        cancelled: t("ملغى", "Cancelled"),
        closed: t("مغلق", "Closed"),
    };

    return (
        <section
            className="supplier-movement-panel"
            aria-labelledby="supplier-order-heading"
        >
            <header className="supplier-header">
                <h3 id="supplier-order-heading">
                    <ClipboardList size={22} aria-hidden="true" />
                    {t("تفاصيل طلب الشراء", "Purchase order details")}
                </h3>

                <button
                    type="button"
                    className="account-secondary"
                    onClick={onClose}
                >
                    <X size={18} aria-hidden="true" />
                    {t("إغلاق", "Close")}
                </button>
            </header>

            {query.isPending && (
                <p role="status">
                    {t("جاري التحميل...", "Loading...")}
                </p>
            )}

            {query.isError && (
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
            )}

            {order && (
                <>
                    <div className="supplier-order-summary">
                        <div>
                            <small>{t("رقم الطلب", "Order reference")}</small>
                            <strong>{order.reference}</strong>
                        </div>

                        <div>
                            <small>{t("الحالة", "Status")}</small>
                            <strong>
                                {statusLabels[order.status] ?? order.status}
                            </strong>
                        </div>

                        <div>
                            <small>{t("إجمالي الطلب", "Order total")}</small>
                            <strong>
                                {order.grand_total} {order.currency}
                            </strong>
                        </div>

                        <div>
                            <small>{t("التسليم المتوقع", "Expected delivery")}</small>
                            <strong>{order.expected_delivery_at || "-"}</strong>
                        </div>
                    </div>

                    <SupplierOrderResponse
                        workspaceKey={workspaceKey}
                        publicId={publicId}
                    />

                    <section aria-label={t("حجوزات المخزون", "Stock reservations")}>
                        <h3>{t("حجوزات المخزون", "Stock reservations")}</h3>

                        {!reservations.length && (
                            <p className="supplier-movement-note">
                                {t(
                                    "لا توجد حجوزات مخزون مسجلة لهذا الطلب.",
                                    "No stock reservations are recorded for this order."
                                )}
                            </p>
                        )}

                        <div className="supplier-grid">
                            {reservations.map(reservation => (
                                <article
                                    className="supplier-card"
                                    key={reservation.public_id}
                                >
                                    <h3>
                                        {ar
                                            ? reservation.name_ar
                                            : reservation.name_en || reservation.name_ar}
                                    </h3>

                                    <p>SKU: {reservation.sku}</p>

                                    <dl>
                                        <dt>{t("الكمية", "Quantity")}</dt>
                                        <dd>
                                            {milliQuantity(reservation.quantity_milli)}
                                            {" "}{reservation.unit}
                                        </dd>

                                        <dt>{t("الحالة", "Status")}</dt>
                                        <dd>
                                            {reservationLabels[reservation.status]
                                                ?? reservation.status}
                                        </dd>

                                        <dt>{t("تاريخ الحجز", "Reserved at")}</dt>
                                        <dd>{reservation.reserved_at || "-"}</dd>

                                        <dt>{t("تاريخ الشحن", "Dispatched at")}</dt>
                                        <dd>{reservation.dispatched_at || "-"}</dd>
                                    </dl>
                                </article>
                            ))}
                        </div>
                    </section>

                    <ProcurementQualityClaims
                        workspaceKey={workspaceKey}
                        orderId={publicId}
                        ar={ar}
                    />

                    <section aria-label={t("المستحقات المالية", "Financial payables")}>
                        <h3>{t("المستحقات المالية", "Financial payables")}</h3>

                        {!financial && (
                            <p className="supplier-movement-note">
                                {t(
                                    "تظهر المستحقات بعد تسجيل استلام البضائع المقبولة.",
                                    "Payables appear after accepted goods are recorded."
                                )}
                            </p>
                        )}

                        {financial && (
                            <div className="supplier-order-summary">
                                <div>
                                    <small>{t("قيمة البضائع المقبولة", "Accepted goods")}</small>
                                    <strong>
                                        {formatMoney(financial.accepted_amount_minor)}
                                    </strong>
                                </div>

                                <div>
                                    <small>{t("المدفوع المؤكد", "Confirmed paid")}</small>
                                    <strong>
                                        {formatMoney(financial.paid_amount_minor)}
                                    </strong>
                                </div>

                                <div>
                                    <small>{t("المبلغ المستحق", "Outstanding")}</small>
                                    <strong>
                                        {formatMoney(financial.outstanding_amount_minor)}
                                    </strong>
                                </div>

                                <div>
                                    <small>{t("الحالة المالية", "Financial status")}</small>
                                    <strong>
                                        {financialLabels[financial.status]
                                            ?? financial.status}
                                    </strong>
                                </div>
                            </div>
                        )}

                        <h3>{t("سجل طلبات الدفع", "Payment request history")}</h3>

                        {!payments.length && (
                            <p>{t("لا توجد طلبات دفع.", "No payment requests.")}</p>
                        )}

                        <div className="supplier-grid">
                            {payments.map(payment => (
                                <article
                                    className="supplier-card"
                                    key={payment.public_id}
                                >
                                    <h3>{formatMoney(payment.amount_minor)}</h3>

                                    <dl>
                                        <dt>{t("الحالة", "Status")}</dt>
                                        <dd>
                                            {financialLabels[payment.status]
                                                ?? payment.status}
                                        </dd>

                                        <dt>{t("طريقة الدفع", "Channel")}</dt>
                                        <dd>
                                            {payment.payment_channel === "direct"
                                                ? t("دفع مباشر", "Direct payment")
                                                : t("المنصة", "Platform")}
                                        </dd>

                                        <dt>{t("تاريخ التسجيل", "Submitted at")}</dt>
                                        <dd>{payment.created_at || "-"}</dd>
                                    </dl>
                                </article>
                            ))}
                        </div>

                        <p className="supplier-movement-note">
                            {t(
                                "طلبات الدفع ليست إثباتا على تحويل الأموال. الدفع الحقيقي غير مفعل حاليا.",
                                "Payment requests do not prove a transfer of funds. Live payment is currently disabled."
                            )}
                        </p>

                        <button
                            type="button"
                            className="account-secondary"
                            disabled={query.isFetching}
                            onClick={() => query.refetch()}
                        >
                            {query.isFetching
                                ? t("جاري التحديث...", "Refreshing...")
                                : t("تحديث البيانات", "Refresh information")}
                        </button>
                    </section>

                    <h3>{t("أصناف الطلب", "Order items")}</h3>

                    <div className="supplier-grid">
                        {lines.map((line, index) => (
                            <article
                                className="supplier-card"
                                key={`${line.sku}-${index}`}
                            >
                                <h3>
                                    {ar
                                        ? line.name_ar
                                        : line.name_en || line.name_ar}
                                </h3>

                                <p>SKU: {line.sku}</p>

                                <dl>
                                    <dt>{t("المطلوب", "Ordered")}</dt>
                                    <dd>{milliQuantity(line.quantity_milli)}</dd>

                                    <dt>{t("المستلم", "Received")}</dt>
                                    <dd>{milliQuantity(line.received_milli)}</dd>

                                    <dt>{t("المتبقي", "Outstanding")}</dt>
                                    <dd>
                                        {outstandingQuantity(
                                            line.quantity_milli,
                                            line.received_milli
                                        )}
                                    </dd>

                                    <dt>{t("سعر الوحدة", "Unit price")}</dt>
                                    <dd>
                                        {line.unit_price} {order.currency}
                                    </dd>

                                    <dt>{t("الإجمالي", "Total")}</dt>
                                    <dd>
                                        {line.line_total} {order.currency}
                                    </dd>
                                </dl>
                            </article>
                        ))}
                    </div>

                    <p className="supplier-movement-note">
                        {t(
                            "يتم تحديث الكميات المستلمة من نظام استلام المشتريات لدى الجهة المشترية.",
                            "Received quantities are updated by the buyer's goods receipt workflow."
                        )}
                    </p>
                </>
            )}
        </section>
    );
}