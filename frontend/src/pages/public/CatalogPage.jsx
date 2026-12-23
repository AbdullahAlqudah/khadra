import CatalogGallery from "../../components/media/CatalogGallery";
import ScientificProductIdentity from "../../components/agriculture/ScientificProductIdentity";
import ScientificCatalogNotice from "../../components/agriculture/ScientificCatalogNotice";
import {
    scientificCatalogFilters,
    preserveScientificFilters,
    clearScientificFilters,
} from "../../utils/scientificCatalog";
import AgriculturalJourney from "../../components/agriculture/AgriculturalJourney";

import { useQuery } from "@tanstack/react-query";
import { Link, useParams, useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
    Leaf, Search, ShoppingCart, UserRound,
    ArrowRight, Package, ArrowLeft
} from "lucide-react";
import LanguageSwitcher from "../../components/common/LanguageSwitcher";
import Pagination from "../../components/common/Pagination";
import ProductOffers from "../../components/marketplace/ProductOffers";
import { useAuthStore } from "../../stores/authStore";
import { useWorkspaceStore } from "../../stores/workspaceStore";
import { workspaceDestination } from "../../utils/workspaceAccessRules";
import api from "../../services/api";
import "../../styles/account.css";
import "../../styles/onboarding.css";
import "../../styles/marketplace.css";



export default function CatalogPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;
    const title = item => ar ? item.name_ar : item.name_en;

    const user = useAuthStore(state => state.user);
    const authStatus = useAuthStore(state => state.status);
    const activeWorkspace = useWorkspaceStore(
        state => state.activeWorkspace
    );

    const accountDestination =
        authStatus === "two_factor_required"
            ? "/auth/two-factor"
            : authStatus !== "authenticated"
                ? "/auth/login"
                : activeWorkspace
                    ? workspaceDestination(activeWorkspace)
                    : "/workspaces";
    const customer = user?.roles?.includes("customer");

    const { slug } = useParams();
    const [params, setParams] = useSearchParams();

    /* KHADRA_CATEGORY_FILTER_V1 */
    const category = params.get("category") ?? "";
    const search = params.get("search") ?? "";

    function changeCategory(value) {
        setParams(previous => {
            const next = new URLSearchParams(previous);

            if (value) {
                next.set("category", value);
            } else {
                next.delete("category");
            }

            next.delete("page");

            return next;
        });
    }
    const page = params.get("page") ?? "1";
    const scientific = scientificCatalogFilters(params);

    function setCatalogParams(value) {
        setParams(previous => {
            const result = typeof value === "function"
                ? value(previous)
                : value;

            const next = preserveScientificFilters(
                new URLSearchParams(result),
                previous
            );

            if (category && !next.has("category")) {
                next.set("category", category);
            }

            return next;
        });
    }


    const query = useQuery({
        queryKey: [
            "public-catalog",
            slug,
            search,
            page,
            category,
            scientific.species,
            scientific.variety,
            scientific.invalid,
        ],
        enabled: Boolean(slug) || !scientific.invalid,
        queryFn: async () => {
            const response = await api.get(
                slug
                    ? `/catalog/products/${encodeURIComponent(slug)}`
                    : "/catalog/products",
                {
                    params: slug ? undefined : {
                        search: search || undefined,
                        category: category || undefined,
                        species: scientific.species || undefined,
                        variety: scientific.variety || undefined,
                        page
                    }
                }
            );

            return response.data;
        },
        retry: (times, error) =>
            !error.response && times < 2,
    });

    const categories = useQuery({
        queryKey: ["marketplace-categories"],
        queryFn: async () => {
            const response = await api.get("/catalog/categories");
            return response.data.data;
        },
        enabled: !slug,
    });

    const product = slug ? query.data?.data : null;
    const products = slug ? [] : query.data?.data ?? [];
    const BackIcon = ar ? ArrowRight : ArrowLeft;

    return (
        <div className="km-store" dir={ar ? "rtl" : "ltr"}>
            <header className="km-header">
                <div className="km-container km-header-inner">
                    <Link to="/" className="km-brand">
                        <Leaf size={32} />
                        <span>KHADRA</span>
                    </Link>

                    <nav className="km-nav">
                        <Link to="/catalog">
                            {t("المتجر", "Marketplace")}
                        </Link>
                        <Link to="/agricultural-services">
                            {t("الخدمات", "Services")}
                        </Link>
                        <Link to="/encyclopedia">
                            {t("الموسوعة", "Encyclopedia")}
                        </Link>
                    </nav>

                    <div className="km-header-actions">
                        <LanguageSwitcher />

                        {(!user || customer) && (
                            <Link
                                to={customer ? "/customer/cart" : "/auth/login"}
                                aria-label={t("السلة", "Cart")}
                            >
                                <ShoppingCart size={23} />
                            </Link>
                        )}

                        <Link
                            to={accountDestination}
                            aria-label={
                                user
                                    ? t("حسابي", "My account")
                                    : t("تسجيل الدخول", "Sign in")
                            }
                        >
                            <UserRound size={23} />
                        </Link>
                    </div>
                </div>
            </header>

            <main className="km-container km-main">
                {!slug && (
                    <ScientificCatalogNotice
                        filters={scientific}
                        onClear={() => setParams(
                            previous => clearScientificFilters(previous)
                        )}
                    />
                )}

                

                {!slug && (
                    <>
                        <section className="km-hero">
                            <span className="km-eyebrow">
                                {t("سوق خضراء الزراعي", "Khadra Marketplace")}
                            </span>

                            <h1>
                                {t(
                                    "كل ما تحتاجه لحديقتك",
                                    "Everything your garden needs"
                                )}
                            </h1>

                            <p>
                                {t(
                                    "اكتشف النباتات والأشجار والبذور والمستلزمات الزراعية.",
                                    "Discover plants, trees, seeds and agricultural supplies."
                                )}
                            </p>

                            <form
                                key={search}
                                className="km-search"
                                onSubmit={event => {
                                    event.preventDefault();
                                    const term = String(
                                        new FormData(event.currentTarget)
                                            .get("search") ?? ""
                                    ).trim();

                                    setCatalogParams(term ? { search: term } : {});
                                }}
                            >
                                <Search size={22} />
                                <input
                                    name="search"
                                    type="search"
                                    maxLength={120}
                                    defaultValue={search}
                                    aria-label={t("ابحث عن منتج", "Find a product")}
                                    placeholder={t("ابحث عن منتج...", "Search products...")}
                                />
                                <button type="submit">
                                    {t("بحث", "Search")}
                                </button>
                            </form>
                        </section>

                        <section className="km-section">
                            <h2>{t("التصنيفات", "Categories")}</h2>

                            <div className="km-categories">
    {[
        {
            slug: "",
            name_ar: "جميع المنتجات",
            name_en: "All products"
        },
        ...(Array.isArray(categories.data)
            ? categories.data
            : [])
    ].map(item => (
        <button
            type="button"
            key={item.slug || "all"}
            className="km-category"
            aria-pressed={category === item.slug}
            onClick={() => changeCategory(item.slug)}
            style={{
                cursor: "pointer",
                pointerEvents: "auto",
                border: "1px solid #d6e5d9",
                background: category === item.slug
                    ? "#216b45"
                    : "#ffffff",
                color: category === item.slug
                    ? "#ffffff"
                    : "#216b45",
                fontWeight: 600,
                padding: "10px 18px",
                borderRadius: "24px"
            }}
        >
            <Leaf size={15} />
            {title(item)}
        </button>
    ))}
</div>

<p
    role="status"
    style={{
        marginTop: "14px",
        color: "#216b45",
        fontWeight: 600
    }}
>
    {query.isFetching
        ? t("جاري تحميل المنتجات...", "Loading products...")
        : query.isSuccess
            ? `${t("عدد النتائج", "Results")}: ${query.data?.meta?.total ?? products.length}`
            : ""}
</p>
                        </section>
                    </>
                )}

                {slug && (
                    <Link to="/catalog" className="km-back">
                        <BackIcon size={20} />
                        {t("جميع المنتجات", "All products")}
                    </Link>
                )}

                {query.isPending && query.fetchStatus !== "idle" && (
                    <p role="status" className="km-message">
                        {t("جاري التحميل...", "Loading...")}
                    </p>
                )}

                {query.isError && (
                    <div role="alert" className="km-message">
                        <p>
                            {slug && query.error.response?.status === 404
                                ? t("المنتج غير متاح.", "Product unavailable.")
                                : t("تعذر تحميل المتجر.", "Unable to load catalog.")}
                        </p>
                        <button onClick={() => query.refetch()}>
                            {t("إعادة المحاولة", "Retry")}
                        </button>
                    </div>
                )}

                {!slug && query.isSuccess && (
                    <section className="km-section">
                        <div className="km-section-heading">
                            <h2>{t("تصفح المنتجات", "Browse products")}</h2>
                            {search && (
                                <button onClick={() => setCatalogParams({})}>
                                    {t("مسح البحث", "Clear search")}
                                </button>
                            )}
                        </div>

                        {products.length === 0 && (
                            <p className="km-message">
                                {t("لا توجد منتجات مطابقة.", "No matching products.")}
                            </p>
                        )}

                        <div className="km-grid">
                            {products.map(item => (
                                <article className="km-card" key={item.public_id}>
                                    <Link to={`/catalog/${encodeURIComponent(item.slug)}`} aria-label={`${t("عرض المنتج", "View product")}: ${title(item)}`}>
                                        <CatalogGallery images={item.images} ar={ar} />
                                    </Link>

                                    <div className="km-card-body">
                                        <h3>
    <Link to={`/catalog/${encodeURIComponent(item.slug)}`}>
        {title(item)}
    </Link>
</h3>

                                        <Link
                                            className="km-card-button"
                                            to={`/catalog/${encodeURIComponent(item.slug)}`}
                                        >
                                            {t("عرض التفاصيل والأسعار", "Details and prices")}
                                            <BackIcon size={17} />
                                        </Link>
                                    </div>
                                </article>
                            ))}
                        </div>

                        <Pagination
                            meta={query.data.meta}
                            onChange={next => setCatalogParams(
                                search
                                    ? { search, page: String(next) }
                                    : { page: String(next) }
                            )}
                        />
                    </section>
                )}

                {product && (
                    <>
                        <article className="km-detail">
                            <CatalogGallery key={product.public_id} images={product.images} ar={ar} detail />

                            <div className="km-detail-content">
                                <span className="km-eyebrow">
                                    {t("منتجات خضراء", "Khadra products")}
                                </span>

                                <h1>{title(product)}</h1>

                                <p>
                                    {ar
                                        ? product.description_ar
                                        : product.description_en}
                                </p>

                                <ScientificProductIdentity
                                    identity={product.plant_identity}
                                />

                                <h2>{t("خيارات المنتج", "Product variants")}</h2>

                                <div className="km-variants">
                                    {(product.variants ?? []).map(item => (
                                        <div key={item.public_id}>
                                            <Package size={19} />
                                            {title(item)}
                                            <bdi>{item.unit_symbol}</bdi>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </article>

                        <section className="km-offers">
                            <ProductOffers
                                key={slug}
                                slug={slug}
                                language={i18n.language}
                            />
                        </section>
                    </>
                )}
            
                <AgriculturalJourney current="catalog" />
</main>

            <footer className="km-footer">
                <Leaf size={24} />
                <strong>KHADRA</strong>
                <span>
                    {t("نزرع مستقبلاً أخضر", "Growing a greener future")}
                </span>
            </footer>
        </div>
    );
}
