import { describe, it, expect } from "vitest";
import { formatWalletMoney } from "./walletMoney.js";

describe("Wallet money", () => {
    it("formats Jordanian dinar precisely", () => {
        expect(formatWalletMoney("12500", 3, "JOD"))
            .toBe("12.500 JOD");
    });

    it("formats zero balances", () => {
        expect(formatWalletMoney("0", 3, "JOD"))
            .toBe("0.000 JOD");
    });

    it("formats USD", () => {
        expect(formatWalletMoney("1250", 2, "USD"))
            .toBe("12.50 USD");
    });

    it("supports zero decimal currencies", () => {
        expect(formatWalletMoney("500", 0, "JPY"))
            .toBe("500 JPY");
    });

    it("preserves large integers", () => {
        expect(formatWalletMoney(
            "9007199254740993", 2, "USD"
        )).toBe("90071992547409.93 USD");
    });

    it("rejects negative values", () => {
        expect(formatWalletMoney("-1", 2, "USD"))
            .toBe("—");
    });

    it("rejects invalid currency", () => {
        expect(formatWalletMoney("100", 2, "invalid"))
            .toBe("—");
    });
});