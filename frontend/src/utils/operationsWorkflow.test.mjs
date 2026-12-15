import { describe, it, expect } from "vitest";
import {
    canCancelRental,
    validRentalDates,
} from "./operationsWorkflow.js";

describe("Operations workflow rules", () => {
    it("allows cancellation of requested rentals", () => {
        expect(canCancelRental({
            status: "requested",
            total_minor: "500",
        })).toBe(true);
    });

    it("allows cancellation of free confirmed rentals", () => {
        expect(canCancelRental({
            status: "confirmed",
            total_minor: "0",
        })).toBe(true);
    });

    it("blocks cancellation of paid confirmed rentals", () => {
        expect(canCancelRental({
            status: "confirmed",
            total_minor: "1000",
        })).toBe(false);
    });

    it("blocks cancellation of active rentals", () => {
        expect(canCancelRental({
            status: "active",
            total_minor: "0",
        })).toBe(false);
    });

    it("handles missing records", () => {
        expect(canCancelRental(null)).toBe(false);
    });

    it("allows a one-day rental", () => {
        expect(validRentalDates(
            "2027-01-01",
            "2027-01-01"
        )).toBe(true);
    });

    it("rejects reversed dates", () => {
        expect(validRentalDates(
            "2027-01-05",
            "2027-01-01"
        )).toBe(false);
    });

    it("rejects invalid calendar dates", () => {
        expect(validRentalDates(
            "2027-02-30",
            "2027-03-05"
        )).toBe(false);
    });

    it("rejects periods longer than 365 days", () => {
        expect(validRentalDates(
            "2027-01-01",
            "2028-01-01"
        )).toBe(false);
    });

    it("rejects missing dates", () => {
        expect(validRentalDates("", "")).toBe(false);
    });
});