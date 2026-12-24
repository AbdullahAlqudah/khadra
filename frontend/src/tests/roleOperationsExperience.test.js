import { describe, expect, it } from "vitest";
import { formatRoleDate, matchesRoleRecord, roleOperationAnchor, roleOperationError, roleOperationLabel, roleOperationModes } from "../utils/roleOperationsExperience";

const partner = {
    key: "partner:one", type: "partner", operational: true, owner_type: "organization",
    membership_role: "manager", activities: [{ code: "nursery", operational: true }, { code: "service_provider", operational: false }],
};

describe("role operations navigation and feedback", () => {
    it("lists only operational activity and employee workspace entries", () => {
        expect(roleOperationModes(partner)).toEqual(["nursery"]);
        expect(roleOperationModes({ ...partner, activities: [...partner.activities, { code: "service_provider", operational: true }] })).toEqual(["nursery", "services"]);
        expect(roleOperationModes({ key: "employee:one", operational: true, type: "employee" })).toEqual(["employee"]);
        expect(roleOperationAnchor("nursery")).toBe("kh-workspace-nursery");
        expect(roleOperationAnchor("unknown")).toBeNull();
        expect(roleOperationLabel("employee", true)).toBe("مساحة عملي");
    });
    it("does not advertise unavailable roles", () => {
        expect(roleOperationModes(partner, false)).toEqual([]);
        expect(roleOperationModes({ ...partner, membership_role: "member" })).toEqual([]);
        expect(roleOperationModes({ ...partner, operational: false })).toEqual([]);
        expect(roleOperationModes({ ...partner, owner_type: "individual" })).toEqual([]);
        expect(roleOperationModes({ ...partner, type: "customer" })).toEqual([]);
        expect(roleOperationModes({ ...partner, activities: {} })).toEqual([]);
    });
    it("provides localized errors and validation field names without echoing raw backend messages", () => {
        const error = { response: { status: 422, data: { message: "PRIVATE SERVER TRACE", errors: { quantity: ["Invalid"] } } } };
        expect(roleOperationError(error, false)).toMatchObject({ message: "Check the entered information and the stated requirements.", fields: ["quantity"], status: 422 });
        expect(roleOperationError(error, true).message).toContain("تحقق");
        expect(roleOperationError({ response: { status: 500, data: { message: "PRIVATE" } } }).message).not.toContain("PRIVATE");
        expect(roleOperationError({ response: { status: 429, headers: { "retry-after": "12" } } }, false).message).toContain("12 seconds");
        expect(roleOperationError({ response: { status: 409 } }).message).toContain("Refresh");
    });
    it("filters only supplied snapshot values in Arabic and English", () => {
        const row = { name_ar: "أشجار الزيتون", name_en: "Olive tree", quantity: 12 };
        expect(matchesRoleRecord(row, "اشجار الزيتون")).toBe(true);
        expect(matchesRoleRecord(row, "OLIVE 12")).toBe(true);
        expect(matchesRoleRecord(row, "Rose")).toBe(false);
        expect(matchesRoleRecord(row, "")).toBe(true);
    });
    it("formats unzoned server timestamps explicitly in UTC", () => {
        expect(formatRoleDate("2026-12-24 14:00:00", false)).toContain("14:00");
        expect(formatRoleDate("2026-12-24T16:00:00+02:00", false)).toContain("14:00");
        expect(formatRoleDate("2026-12-24", false, true)).not.toContain(":");
        expect(formatRoleDate(null, true)).toBe("—");
    });
});
