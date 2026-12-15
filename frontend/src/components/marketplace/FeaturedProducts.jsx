import { useQuery } from "@tanstack/react-query";
import { Link, useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { Search, Sprout, ArrowRight, ShoppingBag } from "lucide-react";
import api from "../../services/api";

export default function FeaturedProducts() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;
    const navigate = useNavigate();

    const products = useQuery({
        queryKey: ["landing-products"],
        queryFn: async () => {
            const response = await api.get("/catalog/products");
            return Array.isArray(response.data?.data)
                ? response.data.data.slice(0, 8)
                : [];
        },
        staleTime: 60000,
    });

    const categories = useQuery({
        queryKey: ["landing-categories"],
        queryFn: async () => {
            const response = await api.get("/catalog/categories");
            return Array.isArray(response.data?.data)
                ? response.data.data
                : [];
        },
        staleTime: 60000,
    });

    function search(event) {
        event.preventDefault();

        const term = String(
            new FormData(event.currentTarget).get("search") || ""
        ).trim();

        navigate(
            term
                ? `/catalog?search=${encodeURIComponent(term)}`
                : "/catalog"
        );
    }

    return (
        <section className="kh-section" id="marketplace">
            <span className="kh-kicker">
                {t("سوق خضراء", "KHADRA MARKETPLACE")}
            </span>

            <h2>
                {t("اكتشف المنتجات الزراعية", "Discover agricultural products")}
            </h2>

            <form
                onSubmit={search}
                className="mb-8 flex flex-wrap gap-3 rounded-2xl bg-white p-4 shadow-sm"
            >
                <input
                    type="search"
                    name="search"
                    maxLength={120}
                    placeholder={t("ابحث عن نبات أو منتج", "Search for plants or products")}
                    aria-label={t("البحث عن المنتجات", "Search products")}
                    className="min-w-0 flex-1 rounded-xl border border-green-200 p-4"
                />

                <button type="submit" className="kh-button">
                    <Search size={20} />
                    {t("بحث", "Search")}
                </button>
            </form>

            {categories.isSuccess && categories.data.length > 0 && (
                <div className="mb-10">
                    <h3 className="mb-4 text-xl font-bold">
                        {t("التصنيفات", "Categories")}
                    </h3>

                    <div className="flex flex-wrap gap-3">
                        {categories.data.slice(0, 10).map((category) => (
                            <span
                                key={category.public_id || category.slug}
                                className="flex items-center gap-2 rounded-full bg-green-100 px-5 py-3 text-green-900"
                            >
                                <Sprout size={18} />
                                {ar ? category.name_ar : category.name_en}
                            </span>
                        ))}
                    </div>
                </div>
            )}

            {products.isPending && (
                <div role="status" className="kh-grid">
                    {Array.from({ length: 6 }, (_, index) => (
                        <div
                            key={index}
                            className="h-64 animate-pulse rounded-2xl bg-green-100"
                        />
                    ))}
                </div>
            )}

            {products.isError && (
                <div role="alert" className="kh-card">
                    <p>
                        {t("تعذر تحميل المنتجات.", "Unable to load products.")}
                    </p>

                    <button
                        type="button"
                        className="kh-button mt-4"
                        onClick={() => products.refetch()}
                    >
                        {t("إعادة المحاولة", "Try again")}
                    </button>
                </div>
            )}

            {products.isSuccess && products.data.length === 0 && (
                <div className="kh-card items-center text-center">
                    <ShoppingBag size={48} />
                    <h3>{t("المنتجات قريباً", "Products coming soon")}</h3>
                    <p>
                        {t(
                            "ستظهر المنتجات بعد اعتمادها ونشرها.",
                            "Products will appear after approval and publication."
                        )}
                    </p>
                </div>
            )}

            {products.isSuccess && products.data.length > 0 && (
                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {products.data.map((product) => (
                        <Link
                            key={product.public_id}
                            to={`/catalog/${encodeURIComponent(product.slug)}`}
                            className="kh-card"
                        >
                            <div className="grid h-40 place-items-center rounded-xl bg-green-100 text-green-700">
                                <Sprout size={64} strokeWidth={1.2} />
                            </div>

                            <h3>{ar ? product.name_ar : product.name_en}</h3>

                            <p>
                                {t("عرض التفاصيل والأسعار", "View details and prices")}
                            </p>

                            <span className="kh-card-link">
                                {t("عرض المنتج", "View product")}
                                <ArrowRight size={16} />
                            </span>
                        </Link>
                    ))}
                </div>
            )}

            <div className="mt-8 text-center">
                <Link to="/catalog" className="kh-button">
                    {t("جميع المنتجات", "View all products")}
                    <ArrowRight size={18} />
                </Link>
            </div>
        </section>
    );
}