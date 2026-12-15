import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { ClipboardList, X } from "lucide-react";

import service from "../../services/supplierWorkspaceService";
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