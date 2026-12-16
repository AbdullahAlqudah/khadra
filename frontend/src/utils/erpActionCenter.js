export const findingLabels = {
    procurement_submitted_requests: [
        "Purchase requests awaiting approval",
        "طلبات شراء بانتظار الاعتماد",
    ],
    procurement_approved_requests: [
        "Purchase requests awaiting allocation",
        "طلبات شراء بانتظار استكمال التخصيص",
    ],
    procurement_draft_orders: [
        "Draft purchase orders",
        "أوامر شراء مسودة",
    ],
    procurement_overdue_orders: [
        "Overdue purchase orders",
        "أوامر شراء متأخرة",
    ],
    procurement_declined_orders: [
        "Supplier-declined purchase orders",
        "أوامر مرفوضة من المورد",
    ],
    procurement_unclaimed_rejections: [
        "Rejected goods without claims",
        "بضائع مرفوضة دون مطالبة",
    ],
    procurement_open_quality_claims: [
        "Open procurement quality claims",
        "مطالبات جودة مفتوحة",
    ],
    inventory_integrity: [
        "Inventory integrity",
        "سلامة المخزون",
    ],
    stock_tracking_integrity: [
        "Stock tracking integrity",
        "سلامة تتبع المخزون",
    ],
    workforce_integrity: [
        "Workforce integrity",
        "سلامة بيانات الموظفين",
    ],
    invalid_stock_balances: [
        "Invalid stock balances",
        "أرصدة مخزون غير صحيحة",
    ],
    expired_positive_batches: [
        "Expired stock batches",
        "دفعات مخزون منتهية الصلاحية",
    ],
    expiring_positive_batches: [
        "Batches expiring within 30 days",
        "دفعات تنتهي خلال 30 يوما",
    ],
    out_of_stock: [
        "Out of stock",
        "مخزون نافد",
    ],
    fully_reserved_stock: [
        "Fully reserved stock",
        "مخزون محجوز بالكامل",
    ],
    posted_goods_receipts: [
        "Posted goods receipts",
        "سندات استلام مرحلة",
    ],
};

export function findingLabel(code, ar) {
    return findingLabels[code]?.[ar ? 1 : 0] ?? code;
}

export function detailTarget(code) {
    if ([
        "out_of_stock",
        "fully_reserved_stock",
        "invalid_stock_balances",
    ].includes(code)) {
        return {
            endpoint: "stock",
            type: code,
        };
    }

    if (code === "expired_positive_batches") {
        return {
            endpoint: "batches",
            type: "expired",
        };
    }

    if (code === "expiring_positive_batches") {
        return {
            endpoint: "batches",
            type: "expiring",
        };
    }

    return null;
}

export function formatMilli(value) {
    const text = String(value);

    if (!/^-?\d{1,30}$/.test(text)) {
        return "—";
    }

    const amount = BigInt(text);
    const negative = amount < 0n;
    const absolute = negative ? -amount : amount;

    return `${negative ? "-" : ""}${absolute / 1000n}.${String(
        absolute % 1000n
    ).padStart(3, "0")}`;
}