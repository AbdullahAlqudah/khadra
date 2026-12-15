export const METRIC_LIMITS = Object.freeze({
    temperature_c: [-80, 80],
    soil_ph: [0, 14],
    humidity_percent: [0, 100],
    sunlight_hours: [0, 24],
});

export const GROWING_ENVIRONMENTS = Object.freeze([
    "outdoor",
    "indoor",
    "greenhouse",
    "hydroponic",
    "container",
]);

export function numericValue(value) {
    if (typeof value !== "number" && typeof value !== "string") {
        return null;
    }

    if (typeof value === "string" && !value.trim()) {
        return null;
    }

    const number = Number(value);

    return Number.isFinite(number) ? number : null;
}

export function validateGrowingInput(form) {
    const errors = {};
    const payload = {};

    let provided = 0;

    for (const [key, [min, max]] of Object.entries(METRIC_LIMITS)) {
        const raw = form?.[key];

        if (
            raw === null ||
            raw === undefined ||
            (typeof raw === "string" && !raw.trim())
        ) {
            continue;
        }

        const value = numericValue(raw);

        if (value === null || value < min || value > max) {
            errors[key] = "invalid_range";
            continue;
        }

        payload[key] = value;
        provided++;
    }

    if (provided < 2) {
        errors.metrics = "minimum_two_metrics";
    }

    if (!GROWING_ENVIRONMENTS.includes(form?.growing_environment)) {
        errors.growing_environment = "invalid_environment";
    } else {
        payload.growing_environment = form.growing_environment;
    }

    const month = numericValue(form?.month);

    if (!Number.isInteger(month) || month < 1 || month > 12) {
        errors.month = "invalid_month";
    } else {
        payload.month = month;
    }

    return {
        valid: Object.keys(errors).length === 0,
        errors,
        provided,
        payload,
    };
}

export function validPercentage(value) {
    const number = numericValue(value);

    return number !== null && number >= 0 && number <= 100
        ? number
        : null;
}

export function normalizeChecks(checks) {
    if (!checks || typeof checks !== "object") {
        return [];
    }

    return Object.keys(METRIC_LIMITS)
        .filter(key => Object.hasOwn(checks, key))
        .map(key => {
            const check = checks[key];

            const status = [
                "compatible",
                "outside_range",
                "unknown",
            ].includes(check?.status)
                ? check.status
                : "unknown";

            return {
                key,
                status,
                input: numericValue(check?.input),
                min: numericValue(check?.min),
                max: numericValue(check?.max),
            };
        });
}