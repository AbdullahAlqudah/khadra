export function appointmentStatus(appointment, now = Date.now()) {
    if (!appointment) return "unknown";

    const startsAt = Date.parse(appointment.starts_at);

    if (
        appointment.status === "proposed" &&
        Number.isFinite(startsAt) &&
        startsAt <= now
    ) {
        return "expired";
    }

    return appointment.status ?? "unknown";
}

export function appointmentActions(
    appointment,
    requestStatus,
    scope,
    now = Date.now()
) {
    const status = appointmentStatus(appointment, now);

    const canCancel =
        ["customer", "expert", "admin"].includes(scope) &&
        ["accepted", "scheduled"].includes(requestStatus) &&
        ["proposed", "confirmed"].includes(status);

    return {
        canConfirm:
            scope === "expert" &&
            status === "proposed" &&
            requestStatus === "accepted",

        canDecline:
            scope === "expert" &&
            status === "proposed" &&
            requestStatus === "accepted",

        canCancel,

        isTerminal: [
            "completed",
            "cancelled",
            "declined",
            "expired",
        ].includes(status),
    };
}

export function formatAppointmentDate(
    value,
    locale = "en",
    timeZone = "Asia/Amman"
) {
    const date = new Date(value);

    if (!value || Number.isNaN(date.getTime())) {
        return "—";
    }

    return new Intl.DateTimeFormat(locale, {
        dateStyle: "medium",
        timeStyle: "short",
        timeZone,
    }).format(date);
}

export function appointmentLabel(status, locale = "en") {
    const labels = {
        proposed: {
            en: "Awaiting confirmation",
            ar: "بانتظار التأكيد",
        },
        confirmed: {
            en: "Confirmed",
            ar: "مؤكد",
        },
        declined: {
            en: "Declined",
            ar: "مرفوض",
        },
        cancelled: {
            en: "Cancelled",
            ar: "ملغى",
        },
        completed: {
            en: "Completed",
            ar: "مكتمل",
        },
        expired: {
            en: "Expired",
            ar: "منتهي الصلاحية",
        },
    };

    const language = locale.startsWith("ar") ? "ar" : "en";

    return labels[status]?.[language] ?? "—";
}