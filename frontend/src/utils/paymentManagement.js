export const transferStatuses = [
    "submitted",
    "under_review",
    "statement_matched",
    "rejected",
    "reconciled",
];

const labels = {
    submitted: ["Submitted", "تم التقديم"],
    under_review: ["Under review", "قيد المراجعة"],
    statement_matched: ["Statement matched", "مطابق لكشف الحساب"],
    rejected: ["Rejected", "مرفوض"],
    reconciled: ["Reconciled", "تمت التسوية"],
    received: ["Received", "تم الاستلام"],
    provider_verified: ["Provider verified", "تم التحقق لدى المزود"],
    ignored: ["Ignored", "تم التجاهل"],
};

export function paymentStatusLabel(status, language = "en") {
    return labels[status]?.[language === "ar" ? 1 : 0]
        ?? status
        ?? "—";
}

export function reviewActions(status) {
    if (status === "submitted") {
        return ["under_review", "rejected"];
    }

    if (status === "under_review") {
        return ["statement_matched", "rejected"];
    }

    return [];
}

export function validPaymentId(value) {
    return typeof value === "string"
        && /^[0-9A-HJKMNP-TV-Z]{26}$/.test(value);
}

export function displayMinorAmount(amount, currency) {
    const value = String(amount ?? "");

    if (
        !/^\d{1,30}$/.test(value)
        || !/^[A-Z]{3}$/.test(currency ?? "")
    ) {
        return "—";
    }

    // Explicit minor units until the API exposes
    // the order's authoritative currency decimals.
    return `${value} ${currency} (minor units)`;
}