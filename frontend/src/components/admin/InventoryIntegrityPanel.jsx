import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";

import {
    inventoryIntegrityService,
} from "../../services/inventoryIntegrityService";

import {
    inventoryHealth,
} from "../../utils/inventoryIntegrity";

const labels = {
    receipt_quantity_mismatch: [
        "عدم تطابق كميات الاستلام",
        "Receipt quantity mismatch",
    ],
    receipt_order_scope_mismatch: [
        "عدم تطابق طلب الاستلام",
        "Receipt order scope mismatch",
    ],
    receipt_organization_mismatch: [
        "عدم تطابق مؤسسة الاستلام",
        "Receipt organization mismatch",
    ],
    purchase_receipt_total_mismatch: [
        "عدم تطابق إجمالي الاستلام",
        "Purchase receipt total mismatch",
    ],
    accepted_receipt_without_balance: [
        "استلام مقبول دون رصيد",
        "Accepted receipt without balance",
    ],
    receipt_balance_scope_mismatch: [
        "عدم تطابق رصيد الاستلام",
        "Receipt balance scope mismatch",
    ],
    receipt_stock_movement_mismatch: [
        "عدم تطابق حركات استلام المشتريات",
        "Receipt stock movement mismatch",
    ],
    batch_quantity_exceeds_stock: [
        "كمية الدفعات تتجاوز المخزون",
        "Batch quantity exceeds stock",
    ],
    batch_receipt_scope_mismatch: [
        "عدم تطابق دفعة الاستلام",
        "Batch receipt scope mismatch",
    ],
    duplicate_receipt_batch: [
        "دفعة استلام مكررة",
        "Duplicate receipt batch",
    ],
    invalid_stock_balance: [
        "رصيد مخزون غير صالح",
        "Invalid stock balance",
    ],
    stock_movement_mismatch: [
        "عدم تطابق حركات المخزون",
        "Stock movement mismatch",
    ],
    reservation_balance_mismatch: [
        "عدم تطابق الحجوزات والأرصدة",
        "Reservation balance mismatch",
    ],
    invalid_reservation_quantity: [
        "كمية حجز غير صالحة",
        "Invalid reservation quantity",
    ],
    invalid_reservation_status: [
        "حالة حجز غير صالحة",
        "Invalid reservation status",
    ],
    reservation_movement_scope_mismatch: [
        "عدم تطابق حركة الحجز",
        "Reservation movement scope mismatch",
    ],
    warehouse_organization_mismatch: [
        "عدم تطابق مؤسسة المستودع",
        "Warehouse organization mismatch",
    ],
    inventory_item_organization_mismatch: [
        "عدم تطابق مؤسسة الصنف",
        "Inventory item organization mismatch",
    ],
    invalid_purchase_order_quantity: [
        "كمية طلب شراء غير صالحة",
        "Invalid purchase order quantity",
    ],
    completed_order_has_unreceived_lines: [
        "طلب مكتمل يحتوي أصنافا غير مستلمة",
        "Completed order has unreceived lines",
    ],
};

export default function InventoryIntegrityPanel({ userId }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const query = useQuery({
        queryKey: ["inventory-integrity", userId],
        queryFn: inventoryIntegrityService.inspect,
        enabled: Boolean(userId),
        retry: false,
        gcTime: 300000,
        staleTime: 60000,
        refetchOnWindowFocus: false,
    });

    const report = query.data;
    const health = inventoryHealth(report);

    const states = {
        healthy: t(
            "لا توجد مخالفات مكتشفة",
            "No violations detected"
        ),
        warning: t(
            "توجد حجوزات منتهية بانتظار المعالجة",
            "Expired reservations await processing"
        ),
        attention_required: t(
            "توجد مخالفات تحتاج مراجعة",
            "Integrity violations require review"
        ),
        unknown: t(
            "لم يتم التحقق من الحالة",
            "Integrity status is unknown"
        ),
    };

    const metrics = [
        ["warehouses", t("المستودعات", "Warehouses")],
        ["inventory_items", t("أصناف المخزون", "Inventory items")],
        ["stock_balances", t("الأرصدة", "Stock balances")],
        ["stock_movements", t("الحركات", "Stock movements")],
        ["held_reservations", t("الحجوزات", "Held reservations")],
        ["purchase_orders", t("طلبات الشراء", "Purchase orders")],
        ["out_of_stock_balances", t("أرصدة نافدة", "Out of stock")],
        ["fully_reserved_balances", t("أرصدة محجوزة بالكامل", "Fully reserved")],
        ["overdue_purchase_orders", t("طلبات شراء متأخرة", "Overdue purchase orders")],
        ["posted_goods_receipts", t("استلامات مرحلة", "Posted receipts")],
    ];

    if (!userId) return null;

    return (
        <section
            dir={ar ? "rtl" : "ltr"}
            className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5"
        >
            <header className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="text-lg font-bold">
                        {t(
                            "سلامة المخزون والمشتريات",
                            "Inventory and procurement integrity"
                        )}
                    </h2>

                    <p className="text-sm text-slate-500">
                        {t(
                            "تدقيق للقراءة فقط",
                            "Read-only reconciliation"
                        )}
                    </p>
                </div>

                <button
                    type="button"
                    disabled={query.isFetching}
                    onClick={() => query.refetch()}
                    className="rounded-xl border px-4 py-2 text-sm disabled:opacity-50"
                >
                    {t("إعادة التدقيق", "Refresh")}
                </button>
            </header>

            {query.isPending && (
                <p role="status">
                    {t("جار التدقيق...", "Checking...")}
                </p>
            )}

            {query.isError && (
                <p role="alert" className="rounded-xl bg-red-50 p-3 text-red-800">
                    {t(
                        "تعذر التحقق من المخزون",
                        "Inventory verification failed"
                    )}
                </p>
            )}

            {!query.isError && report && (
                <>
                    <div
                        role="status"
                        className={`rounded-xl p-4 ${
                            health === "healthy"
                                ? "bg-emerald-50 text-emerald-800"
                                : "bg-amber-50 text-amber-900"
                        }`}
                    >
                        <p className="font-semibold">
                            {states[health]}
                        </p>

                        {report.checked_at && (
                            <p className="text-xs">
                                {new Date(report.checked_at).toLocaleString(
                                    ar ? "ar-JO" : "en-GB",
                                    { timeZone: "Asia/Amman" }
                                )}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        {metrics.map(([key, label]) => (
                            <div
                                key={key}
                                className="rounded-xl border p-4"
                            >
                                <p className="text-sm text-slate-500">
                                    {label}
                                </p>

                                <p className="mt-2 text-2xl font-bold">
                                    {Number.isSafeInteger(report.counts?.[key])
                                        ? report.counts[key].toLocaleString()
                                        : "—"}
                                </p>
                            </div>
                        ))}
                    </div>

                    {report.warnings?.expired_held_reservations > 0 && (
                        <p className="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
                            {t(
                                "الحجوزات المنتهية:",
                                "Expired reservations:"
                            )}{" "}
                            {report.warnings.expired_held_reservations}
                        </p>
                    )}

                    {[
                        ["expired_stock_batches", t("دفعات منتهية الصلاحية", "Expired stock batches")],
                        ["expiring_stock_batches", t("دفعات تنتهي خلال 30 يوما", "Batches expiring within 30 days")],
                        ["receipt_lines_without_batch", t("استلامات تحتاج مراجعة التتبع", "Receipts requiring traceability review")],
                    ].map(([key, label]) => (
                        report.warnings?.[key] > 0 && (
                            <div
                                key={key}
                                className="flex justify-between rounded-xl bg-amber-50 p-3 text-sm text-amber-900"
                            >
                                <span>{label}</span>
                                <strong>{report.warnings[key]}</strong>
                            </div>
                        )
                    ))}

                    {report.violations?.map((item, index) => (
                        <div
                            key={`${item.type}-${index}`}
                            className="flex justify-between gap-3 rounded-xl bg-red-50 p-3 text-sm text-red-900"
                        >
                            <span>
                                {labels[item.type]?.[ar ? 0 : 1]
                                    ?? t(
                                        "مخالفة غير مصنفة",
                                        "Unclassified violation"
                                    )}
                            </span>

                            <strong>{item.count}</strong>
                        </div>
                    ))}
                </>
            )}
        </section>
    );
}