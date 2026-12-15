export function sandboxPaymentAllowed(state) {
    return state?.sandbox_available === true
        && ["sandbox_available", "sandbox_pending"].includes(
            state.state
        )
        && state.requires_review === false
        && state.live_payment_available === false;
}

export function paymentStateLabel(state, arabic = false) {
    const labels = {
        sandbox_available: [
            "الدفع التجريبي متاح",
            "Test payment available",
        ],
        sandbox_pending: [
            "يمكن استئناف الدفع التجريبي",
            "Test payment can be resumed",
        ],
        sandbox_paid: [
            "اكتمل الدفع التجريبي دون تحصيل أموال حقيقية",
            "Test payment completed without collecting real money",
        ],
        reservation_expired: [
            "انتهت مدة حجز المخزون",
            "Stock reservation expired",
        ],
        transfer_review_required: [
            "التحويل يحتاج إلى مراجعة مالية",
            "Transfer requires financial review",
        ],
        verification_required: [
            "حالة الدفع تحتاج إلى تحقق مالي",
            "Payment requires financial verification",
        ],
        payment_conflict: [
            "يوجد تعارض في محاولات الدفع",
            "Conflicting payment attempts require review",
        ],
        order_closed: [
            "الطلب غير متاح للدفع",
            "Order is closed for payment",
        ],
        unavailable: [
            "الدفع غير متاح حاليا",
            "Payment is currently unavailable",
        ],
    };

    return (labels[state] ?? labels.unavailable)[arabic ? 0 : 1];
}