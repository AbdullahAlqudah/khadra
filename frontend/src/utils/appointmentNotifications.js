const messages = {
    appointment_proposed: [
        "A new appointment has been proposed.",
        "تم اقتراح موعد جديد.",
    ],

    customer_accepted: [
        "The customer accepted the appointment.",
        "وافق العميل على الموعد.",
    ],

    customer_declined: [
        "The customer declined the appointment.",
        "رفض العميل الموعد.",
    ],

    expert_accepted: [
        "The expert accepted the appointment.",
        "وافق الخبير على الموعد.",
    ],

    expert_declined: [
        "The expert declined the appointment.",
        "رفض الخبير الموعد.",
    ],

    appointment_confirmed: [
        "Your appointment is confirmed.",
        "تم تأكيد موعدك.",
    ],

    appointment_declined: [
        "The appointment was declined.",
        "تم رفض الموعد.",
    ],

    appointment_cancelled: [
        "The appointment was cancelled.",
        "تم إلغاء الموعد.",
    ],

    appointment_expired: [
        "The appointment proposal has expired.",
        "انتهت صلاحية الموعد المقترح.",
    ],

    appointment_completed: [
        "The appointment has been completed.",
        "تم إكمال الموعد.",
    ],
};

export function appointmentNotificationLabel(
    type,
    locale = "en"
) {
    const ar = locale.startsWith("ar");

    return messages[type]?.[ar ? 1 : 0] ??
        (ar ? "تحديث على الموعد." : "Appointment update.");
}

export function isUnreadNotification(notification) {
    return notification?.read_at === null;
}