export function consentState(appointment, role) {
    const responses = appointment?.responses ?? {};
    const decision = responses[role] ?? null;

    const startsAt = Date.parse(appointment?.starts_at);

    const validDate = Number.isFinite(startsAt);

    const expired =
        validDate &&
        startsAt <= Date.now();

    const pending =
        appointment?.status === "proposed" &&
        decision === null &&
        validDate &&
        !expired;

    return {
        decision,
        pending,
        customerApproved:
            responses.customer === "confirmed",
        expertApproved:
            responses.expert === "confirmed",
        canRespond:
            pending &&
            ["customer", "expert"].includes(role),
    };
}

export function consentLabel(decision, locale = "en") {
    const labels = {
        confirmed: {
            en: "Accepted",
            ar: "تمت الموافقة",
        },
        declined: {
            en: "Declined",
            ar: "تم الرفض",
        },
        pending: {
            en: "Awaiting response",
            ar: "بانتظار الرد",
        },
    };

    const language = locale.startsWith("ar") ? "ar" : "en";

    return (
        labels[decision ?? "pending"]?.[language] ?? "—"
    );
}