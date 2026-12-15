import { describe, it, expect } from "vitest";
import { matchRoutes } from "react-router-dom";
import {
    sellerRoutes,
    normalizeNavigationText,
    matchesNavigationText,
    searchNavigation,
} from "../utils/businessNavigation";

const routes = [
    {
        path: "/partner",
        children: [
            { path: "listings" },
            { path: "fulfillment/:order?" },
            { path: "returns" },
            { path: "settlements" },
        ],
    },
];

describe("Business navigation", () => {
    it("matches seller listings", () => {
        expect(matchRoutes(routes, sellerRoutes.listings))
            .not.toBeNull();
    });

    it("matches fulfillment without an order", () => {
        expect(matchRoutes(routes, sellerRoutes.fulfillment))
            .not.toBeNull();
    });

    it("matches fulfillment with an order", () => {
        const matches = matchRoutes(
            routes,
            "/partner/fulfillment/01ABC"
        );

        expect(matches.at(-1).params.order).toBe("01ABC");
    });

    it("matches seller returns", () => {
        expect(matchRoutes(routes, sellerRoutes.returns))
            .not.toBeNull();
    });

    it("matches seller settlements", () => {
        expect(matchRoutes(routes, sellerRoutes.settlements))
            .not.toBeNull();
    });

    it("rejects unknown seller destinations", () => {
        expect(matchRoutes(routes, "/partner/unknown"))
            .toBeNull();
    });

    it("normalizes Arabic characters", () => {
        expect(normalizeNavigationText("إدارة"))
            .toBe("ادارة");
    });

    it("normalizes English case", () => {
        expect(normalizeNavigationText("  ORDERS  "))
            .toBe("orders");
    });

    it("supports Arabic search", () => {
        expect(matchesNavigationText(
            "إدارة الطلبات", "ادارة"
        )).toBe(true);
    });

    it("supports English search", () => {
        expect(matchesNavigationText(
            "Seller listings", "LISTINGS"
        )).toBe(true);
    });

    it("supports multiple search words", () => {
        expect(matchesNavigationText(
            "Manage seller orders", "seller orders"
        )).toBe(true);
    });

    it("rejects unrelated search", () => {
        expect(matchesNavigationText(
            "Seller listings", "finance"
        )).toBe(false);
    });

    it("keeps actions when search is empty", () => {
        expect(matchesNavigationText(
            "Seller listings", ""
        )).toBe(true);
    });

    it("handles null text safely", () => {
        expect(matchesNavigationText(null, "test"))
            .toBe(false);
    });

    it("handles missing collections", () => {
        expect(searchNavigation(null, "orders"))
            .toEqual([]);
    });

    it("filters bilingual action collections", () => {
        const items = [
            { ar: "الطلبات", en: "Orders" },
            { ar: "المنتجات", en: "Products" },
        ];

        expect(searchNavigation(items, "orders"))
            .toEqual([items[0]]);
    });

    it("never creates additional actions", () => {
        expect(searchNavigation([], "admin"))
            .toEqual([]);
    });
});