import { describe, expect, it } from "vitest";
import { documentReadiness } from "./verificationExperience";

describe("Verification document readiness", () => {
    it("rejects empty requests", () => {
        const result = documentReadiness([]);
        expect(result.state).toBe("empty");
        expect(result.allScanned).toBe(false);
    });

    it("handles unavailable data", () => {
        expect(documentReadiness(null).state).toBe("empty");
    });

    it("recognizes clean documents", () => {
        const result = documentReadiness([
            { scan_status: "clean" },
            { scan_status: "clean" },
        ]);

        expect(result.state).toBe("ready");
        expect(result.allScanned).toBe(true);
        expect(result.percentage).toBe(100);
    });

    it("blocks pending documents", () => {
        const result = documentReadiness([
            { scan_status: "clean" },
            { scan_status: "pending" },
        ]);

        expect(result.state).toBe("pending");
        expect(result.allScanned).toBe(false);
        expect(result.percentage).toBe(50);
    });

    it("recognizes scanning documents", () => {
        expect(documentReadiness([
            { scan_status: "scanning" },
        ]).pending).toBe(1);
    });

    it("blocks failed scans", () => {
        const result = documentReadiness([
            { scan_status: "failed" },
        ]);

        expect(result.state).toBe("failed");
        expect(result.allScanned).toBe(false);
    });

    it("prioritizes infected documents", () => {
        const result = documentReadiness([
            { scan_status: "infected" },
            { scan_status: "failed" },
            { scan_status: "pending" },
        ]);

        expect(result.state).toBe("infected");
        expect(result.allScanned).toBe(false);
    });

    it("blocks unknown scan states", () => {
        const result = documentReadiness([
            { scan_status: "unexpected" },
        ]);

        expect(result.state).toBe("unknown");
        expect(result.allScanned).toBe(false);
    });

    it("handles malformed records", () => {
        expect(documentReadiness([null]).unknown).toBe(1);
    });

    it("calculates progress correctly", () => {
        const result = documentReadiness([
            { scan_status: "clean" },
            { scan_status: "clean" },
            { scan_status: "pending" },
        ]);

        expect(result.total).toBe(3);
        expect(result.clean).toBe(2);
        expect(result.percentage).toBe(67);
    });
});