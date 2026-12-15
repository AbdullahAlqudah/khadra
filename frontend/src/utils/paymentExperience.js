export function paymentExperience(status, ar = false) {
    const states = {
        created: {
            label: ar ? "تم إنشاء العملية" : "Payment created",
            tone: "neutral",
            confirmed: false,
        },

        pending: {
            label: ar ? "بانتظار تأكيد الدفع" : "Awaiting confirmation",
            tone: "warning",
            confirmed: false,
        },

        captured: {
            label: ar ? "تم تأكيد الدفع" : "Payment confirmed",
            tone: "success",
            confirmed: true,
        },

        failed: {
            label: ar ? "فشلت عملية الدفع" : "Payment failed",
            tone: "error",
            confirmed: false,
        },

        cancelled: {
            label: ar ? "عملية ملغاة" : "Payment cancelled",
            tone: "neutral",
            confirmed: false,
        },

        expired: {
            label: ar ? "انتهت صلاحية العملية" : "Payment expired",
            tone: "warning",
            confirmed: false,
        },

        partially_refunded: {
            label: ar ? "استرداد جزئي" : "Partially refunded",
            tone: "neutral",
            confirmed: false,
        },

        refunded: {
            label: ar ? "تم استرداد المبلغ" : "Payment refunded",
            tone: "neutral",
            confirmed: false,
        },
    };

    return states[status] ?? {
        label: ar ? "الحالة بحاجة للتحقق" : "Verification required",
        tone: "warning",
        confirmed: false,
    };
}