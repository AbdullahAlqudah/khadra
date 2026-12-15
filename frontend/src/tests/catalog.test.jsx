import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { MemoryRouter, Route, Routes } from "react-router-dom";
import { expect, it, vi } from "vitest";
import CatalogPage from "../pages/public/CatalogPage";
import api from "../services/api";

vi.mock("react-i18next", () => ({ useTranslation: () => ({ i18n: { language: "ar" } }) }));
vi.mock("../services/api", () => ({ default: { get: vi.fn() } }));

it("searches published listings and opens localized product details", async () => {
    const product = { public_id: "p", slug: "olive", name_ar: "زيتون", name_en: "Olive" };
    api.get.mockImplementation(async (path, options) => {
        if (path.endsWith("/olive")) return { data: { data: {
            ...product, description_ar: "شتلة زيتون",
            variants: [{ public_id: "v", name_ar: "صغير", unit_symbol: "pc" }],
        } } };
        const data = options.params.search === "زيتون" ? [product] : [];
        return { data: { data, meta: { current_page: 1, last_page: 1 } } };
    });
    const user = userEvent.setup();
    render(<QueryClientProvider client={new QueryClient()}>
        <MemoryRouter initialEntries={["/catalog"]}>
            <Routes><Route path="/catalog/:slug?" element={<CatalogPage />} /></Routes>
        </MemoryRouter>
    </QueryClientProvider>);

    await screen.findByText("لا توجد منتجات مطابقة.");
    await user.type(screen.getByRole("searchbox", { name: "ابحث عن منتج" }), "زيتون");
    await user.click(screen.getByRole("button", { name: "بحث" }));
    expect(
        screen.getByRole("link", { name: "تسجيل الدخول" })
    ).toBeInTheDocument();

    expect(
        await screen.findByRole("link", {
            name: "عرض المنتج: زيتون",
        })
    ).toBeInTheDocument();

    await user.click(
        await screen.findByRole("link", {
            name: "زيتون",
            exact: true,
        })
    );
    expect(await screen.findByRole("heading", { name: "زيتون" })).toBeInTheDocument();
    expect(screen.getByText("شتلة زيتون")).toBeInTheDocument();
    expect(screen.getByText(/صغير/)).toBeInTheDocument();
});
