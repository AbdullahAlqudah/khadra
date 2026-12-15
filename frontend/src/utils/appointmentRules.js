export const CONSULTATION_MODES = Object.freeze([
    "online",
    "field",
]);

export const MIN_DURATION_MINUTES = 15;
export const MAX_DURATION_MINUTES = 480;

export function normalizeConsultationMode(value) {
    return CONSULTATION_MODES.includes(value)
        ? value
        : null;
}

export function normalizeExpertPublicId(value) {
    if (typeof value !== "string") return null;

    return /^[0-9A-HJKMNP-TV-Z]{26}$/.test(value)
        ? value
        : null;
}

function timestamp(value) {
    if (typeof value !== "string") return null;

    const pattern =
        /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,3})?(?:Z|[+-]\d{2}:\d{2})$/;

    if (!pattern.test(value)) return null;

    const [year, month, day] = value
        .slice(0, 10)
        .split("-")
        .map(Number);

    const calendar = new Date(0);

    calendar.setUTCFullYear(year, month - 1, day);

    if (
        calendar.getUTCFullYear() !== year ||
        calendar.getUTCMonth() !== month - 1 ||
        calendar.getUTCDate() !== day ||
        Number(value.slice(11, 13)) > 23 ||
        Number(value.slice(14, 16)) > 59 ||
        Number(value.slice(17, 19)) > 59
    ) {
        return null;
    }

    const result = Date.parse(value);

    return Number.isFinite(result) ? result : null;
}

export function validateAppointment(input, now = Date.now()) {
    const errors = {};

    const expert = normalizeExpertPublicId(input?.expert_public_id);
    const mode = normalizeConsultationMode(input?.consultation_mode);

    const start = timestamp(input?.starts_at);
    const end = timestamp(input?.ends_at);

    if (!expert) errors.expert_public_id = "invalid_expert";
    if (!mode) errors.consultation_mode = "invalid_mode";

    if (start === null) {
        errors.starts_at = "invalid_start";
    } else if (start <= now) {
        errors.starts_at = "start_must_be_future";
    }

    if (end === null) {
        errors.ends_at = "invalid_end";
    }

    if (start !== null && end !== null) {
        const minutes = (end - start) / 60000;

        if (
            minutes < MIN_DURATION_MINUTES ||
            minutes > MAX_DURATION_MINUTES
        ) {
            errors.ends_at = "invalid_duration";
        }
    }

    return {
        valid: Object.keys(errors).length === 0,
        errors,
        payload: Object.keys(errors).length === 0
            ? {
                expert_public_id: expert,
                consultation_mode: mode,
                starts_at: new Date(start).toISOString(),
                ends_at: new Date(end).toISOString(),
            }
            : null,
    };
}

export function appointmentsOverlap(first, second) {
    const aStart = timestamp(first?.starts_at);
    const aEnd = timestamp(first?.ends_at);
    const bStart = timestamp(second?.starts_at);
    const bEnd = timestamp(second?.ends_at);

    if (
        [aStart, aEnd, bStart, bEnd].some(value => value === null) ||
        aStart >= aEnd ||
        bStart >= bEnd
    ) {
        return null;
    }

    return aStart < bEnd && aEnd > bStart;
}