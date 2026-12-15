import { describe, expect, it } from "vitest";

import {
    normalizeApiError,
    getFieldError,
} from "../utils/apiErrors";

describe("API error handling", () => {
    it("normalizes validation errors", () => {
        const error = normalizeApiError({
            response: {
                status: 422,
                data: {
                    message: "Validation failed.",
                    errors: {
                        email: ["Invalid email."],
                    },
                },
            },
        });

        expect(error.status).toBe(422);

        expect(
            getFieldError(error.errors, "email")
        ).toBe("Invalid email.");
    });

    it("handles unauthenticated requests", () => {
        const error = normalizeApiError({
            response: {
                status: 401,
            },
        });

        expect(error.message).toBe("Unauthenticated.");
    });

    it("does not expose internal server errors", () => {
        const error = normalizeApiError({
            response: {
                status: 500,
                data: {
                    message: "Sensitive SQL exception.",
                },
            },
        });

        expect(error.message).toBe(
            "An unexpected server error occurred."
        );
    });

    it("handles network failures", () => {
        const error = normalizeApiError(
            new Error("Network failure")
        );

        expect(error.status).toBeNull();

        expect(error.message).toBe(
            "Unable to connect to the server."
        );
    });

    it("returns null for missing field errors", () => {
        expect(getFieldError({}, "email")).toBeNull();
    });

    it("supports string field errors", () => {
        expect(
            getFieldError(
                { email: "Invalid email." },
                "email"
            )
        ).toBe("Invalid email.");
    });
});