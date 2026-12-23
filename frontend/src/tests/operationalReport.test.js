import { describe, it, expect } from "vitest";
import { utcReportRange, validReportRange, csvCell, buildOperationalReportCsv } from "../utils/operationalReport";

describe("operational report range", () => {
    it("uses UTC calendar days including leap day", () => {
        const now = new Date("2024-03-01T01:00:00Z");
        expect(utcReportRange(3, now)).toEqual({ from: "2024-02-28", to: "2024-03-01" });
        expect(validReportRange("2024-02-28", "2024-03-01", now)).toBe(true);
        expect(validReportRange("2024-02-30", "2024-03-01", now)).toBe(false);
        expect(validReportRange("2024-03-01", "2024-03-02", now)).toBe(false);
        expect(validReportRange("2024-03-01", "2024-02-28", now)).toBe(false);
    });

    it("allows exactly 92 days, not 93", () => {
        const now = new Date("2025-05-01T00:00:00Z");
        const allowed = utcReportRange(92, now);
        const denied = utcReportRange(93, now);
        expect(validReportRange(allowed.from, allowed.to, now)).toBe(true);
        expect(validReportRange(denied.from, denied.to, now)).toBe(false);
    });
});

describe("operational report export", () => {
    it("encodes spreadsheet formulas safely and preserves numeric changes", () => {
        expect(csvCell("=SUM(1,2)")).toBe("\"'=SUM(1,2)\"");
        expect(csvCell("  @SUM(A1)")).toBe("\"'  @SUM(A1)\"");
        expect(csvCell('a"b')).toBe('"a""b"');
        expect(csvCell(-3)).toBe("-3");
    });

    it("exports totals, paired daily records and a distinct current snapshot in both languages", () => {
        const report = {
            generated_at: "2026-01-03T10:00:00Z",
            period: {
                from: "2026-01-02", to: "2026-01-03", previous_from: "2025-12-31",
                previous_to: "2026-01-01", dates: ["2026-01-02", "2026-01-03"],
                previous_dates: ["2025-12-31", "2026-01-01"],
            },
            sections: [{
                key: "commerce",
                metrics: [{ key: "orders", label: { en: "Orders", ar: "الطلبات" },
                    count: 2, previous_count: 3, change: -1, daily: [0, 2], previous_daily: [1, 2] }],
                queues: [{ key: "queue", label: { en: "Queue", ar: "قائمة العمل" }, count: 5 }],
            }],
        };
        const csv = buildOperationalReportCsv(report);
        expect(csv.charCodeAt(0)).toBe(0xFEFF);
        expect(csv.split("\r\n").filter(Boolean)).toHaveLength(5);
        expect(csv).toContain('"period_total","commerce","orders","Orders"');
        expect(csv).toContain('"daily","commerce","orders","Orders"');
        expect(csv).toContain('"2026-01-02","2025-12-31",0,1,-1');
        expect(csv).toContain('"current_snapshot","commerce","queue","Queue"');
        expect(csv).toContain('"2026-01-03","",5,"",""');
        expect(buildOperationalReportCsv(report, true)).toContain('"الطلبات"');
    });
});
