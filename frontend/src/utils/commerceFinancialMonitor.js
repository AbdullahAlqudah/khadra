const violations = {
    journal_missing: [
        "قيود محاسبية مفقودة",
        "Missing journal entries",
    ],
    journal_mismatched: [
        "قيود محاسبية غير متطابقة",
        "Mismatched journal entries",
    ],
    journal_orphaned: [
        "قيود محاسبية بلا مرجع",
        "Orphaned journal entries",
    ],
    refund_exceeds_capture: [
        "مرتجعات تتجاوز المدفوعات",
        "Refunds exceeding captured payments",
    ],
    invalid_refund_payment: [
        "مدفوعات مرتجعات غير صالحة",
        "Invalid refund payments",
    ],
    invalid_capture: [
        "مدفوعات محصلة غير متطابقة",
        "Invalid captured payments",
    ],
    multiple_order_captures: [
        "تحصيل مكرر للطلبات",
        "Multiple captures per order",
    ],
    invalid_settlement_arithmetic: [
        "أخطاء حساب التسويات",
        "Invalid settlement arithmetic",
    ],
    unbalanced_journal: [
        "قيود محاسبية غير متوازنة",
        "Unbalanced journal entries",
    ],
    invalid_journal_line: [
        "سطور محاسبية غير صالحة",
        "Invalid journal lines",
    ],
};

export function financialViolationLabel(type, language) {
    const label = violations[type];

    if (!label) {
        return language === "ar"
            ? "مخالفة مالية غير مصنفة"
            : "Unclassified financial violation";
    }

    return label[language === "ar" ? 0 : 1];
}

export function financialHealth(report) {
    if (!report || typeof report.healthy !== "boolean") {
        return "unknown";
    }

    if (!Array.isArray(report.violations)) {
        return "unknown";
    }

    if (
        report.healthy === true &&
        report.violations.length === 0
    ) {
        return "healthy";
    }

    return "attention_required";
}