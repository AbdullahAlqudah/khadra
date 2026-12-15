const transientStatuses = new Set([
    408,
    500,
    502,
    503,
    504,
]);

export function shouldRetryQuery(failureCount, error) {
    if (
        !Number.isInteger(failureCount) ||
        failureCount < 0 ||
        failureCount >= 1
    ) {
        return false;
    }

    if (
        error?.code === "ERR_CANCELED" ||
        error?.name === "AbortError" ||
        error?.name === "CanceledError"
    ) {
        return false;
    }

    const status = error?.response?.status;

    if (status == null) {
        return [
            "ERR_NETWORK",
            "ECONNABORTED",
            "ETIMEDOUT",
        ].includes(error?.code);
    }

    return transientStatuses.has(status);
}

export function queryRetryDelay(attempt) {
    const count = Number.isFinite(attempt)
        ? Math.max(0, attempt)
        : 0;

    return Math.min(1000 * 2 ** count, 10000);
}

export function retryAfterSeconds(value, now = Date.now()) {
    if (typeof value !== "string" && typeof value !== "number") {
        return null;
    }

    const raw = String(value).trim();

    if (!raw) return null;

    if (/^\d+$/.test(raw)) {
        const seconds = Number(raw);

        return Number.isSafeInteger(seconds)
            ? seconds
            : null;
    }

    if (!/^[A-Za-z]{3},/.test(raw)) {
        return null;
    }

    const date = Date.parse(raw);

    if (!Number.isFinite(date) || !Number.isFinite(now)) {
        return null;
    }

    return Math.max(0, Math.ceil((date - now) / 1000));
}