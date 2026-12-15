export function normalizeApiError(error) {
    const status = error?.response?.status ?? null;
    const data = error?.response?.data ?? {};

    const messages = {
        401: "Unauthenticated.",
        403: "Access denied.",
        404: "Resource not found.",
        409: "The operation conflicts with the current state.",
        419: "Session expired. Please try again.",
        422: "Please check the submitted information.",
        429: "Too many requests. Please try again later.",
        500: "An unexpected server error occurred.",
        503: "Service is temporarily unavailable.",
    };

    const message = status >= 500
        ? "An unexpected server error occurred."
        : data.message ||
          messages[status] ||
          "Unable to connect to the server.";

    return {
        status,
        code: data.code ?? null,
        message,
        errors: data.errors ?? {},
        data: data.data ?? null,
        retryAfter:
            error?.response?.headers?.["retry-after"] ?? null,
    };
}

export function getFieldError(errors, field) {
    const value = errors?.[field];

    if (Array.isArray(value)) {
        return value[0] ?? null;
    }

    return typeof value === "string" ? value : null;
}