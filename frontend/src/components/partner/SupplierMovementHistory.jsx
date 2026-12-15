import { useState } from "react";
import { useTranslation } from "react-i18next";
import { useQuery } from "@tanstack/react-query";
import { History, X } from "lucide-react";

import service from "../../services/supplierWorkspaceService";
import { normalizeApiError } from "../../utils/apiErrors";

export default function SupplierMovementHistory({
    workspaceKey,
    product,
    onClose,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [page, setPage] = useState(1);

    const query = useQuery({
        queryKey: [
            "supplier-workspace",
            workspaceKey,
            "movements",
            product.public_id,
            page,
        ],
        queryFn: () => service.movements(
            workspaceKey,
            product.public_id,
            page
        ),
        retry: false,
    });

    const rows = query.data?.data ?? [];

    const types = {
        opening: t("رصيد افتتاحي", "Opening quantity"),
        increase: t("زيادة الكمية", "Quantity increase"),
        decrease: t("تخفيض الكمية", "Quantity decrease"),
    };

    function dateLabel(value) {
        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? "-"
            : new Intl.DateTimeFormat(
                ar ? "ar-JO" : "en-GB",
                {
                    dateStyle: "medium",
                    timeStyle: "short",
                }
            ).format(date);
    }

    return (
        <section
            className="supplier-movement-panel"
            aria-labelledby="supplier-movement-heading"
        >
            <header className="supplier-header">
                <div>
                    <h3 id="supplier-movement-heading">
                        <History size={20} aria-hidden="true" />
                        {t("سجل حركات الكمية", "Quantity history")}
                    </h3>

                    <p>
                        {ar
                            ? product.name_ar
                            : product.name_en || product.name_ar}
                    </p>
                </div>

                <button
                    type="button"
                    className="account-secondary"
                    onClick={onClose}
                >
                    <X size={18} aria-hidden="true" />
                    {t("إغلاق", "Close")}
                </button>
            </header>

            <p className="supplier-movement-note">
                {t(
                    "هذا السجل يعرض تغييرات الكمية المتاحة للتوريد، وليس حركات المستودعات المحاسبية.",
                    "This history records declared supply availability, not warehouse stock transactions."
                )}
            </p>

            {query.isPending ? (
                <p role="status">
                    {t("جاري التحميل...", "Loading...")}
                </p>
            ) : query.isError ? (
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
            ) : rows.length === 0 ? (
                <div className="supplier-empty">
                    <History size={32} aria-hidden="true" />
                    <p>{t(
                        "لا توجد حركات مسجلة بعد.",
                        "No recorded movements yet."
                    )}</p>
                </div>
            ) : (
                <div className="supplier-movement-list">
                    {rows.map(row => (
                        <article
                            className="supplier-movement-row"
                            key={row.public_id}
                        >
                            <div>
                                <strong>
                                    {types[row.movement_type]
                                        ?? row.movement_type}
                                </strong>

                                <p>{dateLabel(row.created_at)}</p>
                            </div>

                            <div>
                                <small>{t("قبل", "Before")}</small>
                                <strong>{row.previous_quantity}</strong>
                            </div>

                            <div>
                                <small>{t("بعد", "After")}</small>
                                <strong>{row.new_quantity}</strong>
                            </div>

                            <div>
                                <small>{t("التغيير", "Change")}</small>

                                <strong
                                    className={
                                        Number(row.quantity_change) < 0
                                            ? "movement-negative"
                                            : "movement-positive"
                                    }
                                >
                                    {Number(row.quantity_change) > 0
                                        ? "+"
                                        : ""}
                                    {row.quantity_change} {row.unit}
                                </strong>
                            </div>
                        </article>
                    ))}
                </div>
            )}

            {query.data?.last_page > 1 && (
                <nav
                    className="supplier-actions"
                    aria-label={t("صفحات الحركات", "Movement pages")}
                >
                    <button
                        type="button"
                        className="account-secondary"
                        disabled={page <= 1}
                        onClick={() => setPage(value => value - 1)}
                    >
                        {t("السابق", "Previous")}
                    </button>

                    <span>{page} / {query.data.last_page}</span>

                    <button
                        type="button"
                        className="account-secondary"
                        disabled={page >= query.data.last_page}
                        onClick={() => setPage(value => value + 1)}
                    >
                        {t("التالي", "Next")}
                    </button>
                </nav>
            )}
        </section>
    );
}