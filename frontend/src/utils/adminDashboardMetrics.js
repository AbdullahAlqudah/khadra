export function metricCount(value) {
    if (typeof value !== "number" && typeof value !== "string") {
        return null;
    }

    if (
        typeof value === "string" &&
        !/^\d+$/.test(value.trim())
    ) {
        return null;
    }

    const number = Number(value);

    return Number.isSafeInteger(number) && number >= 0
        ? number
        : null;
}

export function metricRate(part, total) {
    const numerator = metricCount(part);
    const denominator = metricCount(total);

    if (
        numerator === null ||
        denominator === null ||
        denominator === 0 ||
        numerator > denominator
    ) {
        return null;
    }

    return Math.round((numerator / denominator) * 1000) / 10;
}

export function formatMetric(value, locale = "en-US") {
    const count = metricCount(value);

    return count === null
        ? "—"
        : new Intl.NumberFormat(locale).format(count);
}

export function formatDashboardTimestamp(
    value,
    locale = "en-US"
) {
    if (typeof value !== "string" || !value.trim()) {
        return "—";
    }

    const date = new Date(value);

    if (!Number.isFinite(date.getTime())) {
        return "—";
    }

    return new Intl.DateTimeFormat(locale, {
        dateStyle: "medium",
        timeStyle: "short",
    }).format(date);
}

export function buildOperationalMetrics(data) {
    return {
        users: metricRate(
            data?.users?.active,
            data?.users?.total
        ),

        organizations: metricRate(
            data?.organizations?.verified,
            data?.organizations?.total
        ),

        partners: metricRate(
            data?.partners?.active,
            data?.partners?.total
        ),

        activities: metricRate(
            data?.partners?.approved_activities,
            data?.partners?.activities
        ),
    };
}
export function sectionAvailable(data, section) {
    return data?.section_availability?.[section] === "available";
}

export function dashboardCount(value) {
    return metricCount(value) ?? "—";
}