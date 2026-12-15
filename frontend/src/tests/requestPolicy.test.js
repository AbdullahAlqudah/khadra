import { describe, expect, it } from "vitest";

import {
    shouldRetryQuery,
    queryRetryDelay,
    retryAfterSeconds,
} from "../utils/requestPolicy";

describe("Central request retry policy", () => {
    it.each([
        400,
        401,
        403,
        404,
        409,
        419,
        422,
        429,
    ])("does not retry HTTP %s", status => {
        expect(
            shouldRetryQuery(0, {
                response: { status },
            })
        ).toBe(false);
    });

    it.each([
        408,
        500,
        502,
        503,
        504,
    ])("allows one transient retry for HTTP %s", status => {
        expect(
            shouldRetryQuery(0, {
                response: { status },
            })
        ).toBe(true);
    });

    it("prevents repeated retries", () => {
        expect(
            shouldRetryQuery(1, {
                response: { status: 503 },
            })
        ).toBe(false);
    });

    it("does not retry canceled requests", () => {
        expect(
            shouldRetryQuery(0, {
                code: "ERR_CANCELED",
            })
        ).toBe(false);
    });

    it("does not retry aborted requests", () => {
        expect(
            shouldRetryQuery(0, {
                name: "AbortError",
            })
        ).toBe(false);
    });

    it("allows a network retry", () => {
        expect(
            shouldRetryQuery(0, {
                code: "ERR_NETWORK",
            })
        ).toBe(true);
    });

    it("does not retry unknown programming errors", () => {
        expect(
            shouldRetryQuery(0, new Error("Unexpected"))
        ).toBe(false);
    });

    it("limits retry delay", () => {
        expect(queryRetryDelay(0)).toBe(1000);
        expect(queryRetryDelay(1)).toBe(2000);
        expect(queryRetryDelay(20)).toBe(10000);
    });

    it("reads Retry-After seconds", () => {
        expect(retryAfterSeconds("60")).toBe(60);
        expect(retryAfterSeconds("0")).toBe(0);
    });

    it("reads Retry-After dates", () => {
        const now = Date.parse("2026-12-07T12:00:00Z");

        expect(
            retryAfterSeconds(
                "Mon, 07 Dec 2026 12:01:00 GMT",
                now
            )
        ).toBe(60);
    });

    it("handles expired Retry-After dates", () => {
        const now = Date.parse("2026-12-07T12:00:00Z");

        expect(
            retryAfterSeconds(
                "Mon, 07 Dec 2026 11:59:00 GMT",
                now
            )
        ).toBe(0);
    });

    it.each([
        null,
        "",
        "-1",
        "invalid",
        "1.5",
        "999999999999999999999",
    ])("rejects invalid Retry-After value %s", value => {
        expect(retryAfterSeconds(value)).toBeNull();
    });
});