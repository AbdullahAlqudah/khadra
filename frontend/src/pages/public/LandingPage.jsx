import ServicesHubLink from "../../components/common/ServicesHubLink";
import FeaturedProducts from "../../components/marketplace/FeaturedProducts";
import { useState } from "react";
import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
    Leaf, Sprout, ShoppingBag, Tractor, BookOpen,
    Bot, Flower2, Droplets, ArrowRight, Store,
    ShieldCheck, Users, CalendarDays
} from "lucide-react";

import LanguageSwitcher from "../../components/common/LanguageSwitcher";
import { useAuthStore } from "../../stores/authStore";
import "../../styles/landing.css";

export default function LandingPage() {
    const [year] = useState(() => new Date().getFullYear());
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const user = useAuthStore((state) => state.user);
    const customer = user?.roles?.includes("customer");

    const sections = [
        {
            icon: ShoppingBag,
            title: t("السوق الزراعي", "Agricultural Marketplace"),
            text: t("اكتشف النباتات والأشجار والمستلزمات الزراعية.", "Discover plants, trees and agricultural supplies."),
            to: "/catalog",
        },
        {
            icon: Sprout,
            title: t("الخدمات الزراعية", "Agricultural Services"),
            text: t("خدمات الزراعة والصيانة وتنسيق الحدائق.", "Planting, maintenance and landscaping services."),
            to: "/agricultural-services",
        },
        {
            icon: Tractor,
            title: t("تأجير المعدات", "Equipment Rental"),
            text: t("اكتشف المعدات الزراعية المتاحة للتأجير.", "Explore agricultural equipment for rent."),
            to: "/equipment-rentals",
        },
        {
            icon: BookOpen,
            title: t("الموسوعة الزراعية", "Plant Encyclopedia"),
            text: t("تعرف على النباتات واحتياجاتها الزراعية.", "Explore plant species and growing requirements."),
            to: "/encyclopedia",
        },
        {
            icon: Droplets,
            title: t("المستشار الزراعي", "Growing Advisor"),
            text: t("اكتشف النباتات المناسبة لظروف الزراعة لديك.", "Find plants suited to your growing conditions."),
            to: "/growing-advisor",
        },
        {
            icon: CalendarDays,
            title: t("خطط الاشتراك", "Membership Plans"),
            text: t("استكشف الخطط والخدمات المتاحة.", "Explore available plans and services."),
            to: "/membership-plans",
        },
    ];

    return (
        <div className="kh-landing" dir={ar ? "rtl" : "ltr"}>
            <header className="kh-header">
                <Link to="/" className="kh-brand">
                    <Leaf size={34} />
                    <span>KHADRA<small>خضراء</small></span>
                </Link>

                <nav className="kh-nav">
                    <Link to="/catalog">{t("السوق", "Marketplace")}</Link>
                    <Link to="/agricultural-services">{t("الخدمات", "Services")}</Link>
                    <Link to="/encyclopedia">{t("الموسوعة", "Encyclopedia")}</Link>
                    <Link to="/growing-advisor">{t("المستشار", "Advisor")}</Link>
                </nav>

                <div className="kh-actions">
                    <LanguageSwitcher />
                    {user ? (
                        <Link className="kh-button" to="/workspaces">
                            {t("حسابي", "My account")}
                        </Link>
                    ) : (
                        <Link className="kh-button" to="/auth/login">
                            {t("تسجيل الدخول", "Sign in")}
                        </Link>
                    )}
                </div>
            </header>

            <main>
                <section className="kh-hero">
                    <div className="kh-hero-copy">
                        <span className="kh-eyebrow">
                            <Sprout size={18} />
                            {t("مستقبل الزراعة يبدأ هنا", "The future of agriculture starts here")}
                        </span>

                        <h1>
                            {t("ازرع اليوم.", "Grow today.")}
                            <br />
                            <em>{t("لمستقبل أكثر خضرة.", "A greener tomorrow.")}</em>
                        </h1>

                        <p>
                            {t(
                                "منصة زراعية تجمع النباتات والمنتجات والخدمات والمعرفة الزراعية في مكان واحد.",
                                "One agricultural platform for plants, products, professional services and growing knowledge."
                            )}
                        </p>

                        <div className="kh-hero-actions">
                            <Link className="kh-button" to="/catalog">
                                {t("تصفح السوق", "Explore marketplace")}
                                <ArrowRight size={18} />
                            </Link>
                            <Link className="kh-button kh-outline" to="/growing-advisor">
                                {t("اكتشف ما يمكنك زراعته", "Find what to grow")}
                            </Link>
                        </div>
                    </div>

                    <div className="kh-hero-art" aria-hidden="true">
                        <div className="kh-art-circle">
                            <Sprout size={170} strokeWidth={1.1} />
                        </div>
                        <div className="kh-art-card">
                            <Leaf size={30} />
                            <strong>{t("حياة أكثر خضرة", "Live greener")}</strong>
                        </div>
                    </div>
                </section>

                <section className="kh-section">
                    <span className="kh-kicker">{t("اكتشف خضراء", "DISCOVER KHADRA")}</span>
                    <h2>{t("كل ما تحتاجه للزراعة", "Everything you need to grow")}</h2>

                    <div className="kh-grid">
                        {sections.map(({icon: Icon, title, text, to}) => (
                            <Link className="kh-card" key={to} to={to}>
                                <span className="kh-card-icon"><Icon size={30} /></span>
                                <h3>{title}</h3>
                                <p>{text}</p>
                                <span className="kh-card-link">
                                    {t("استكشف", "Explore")} <ArrowRight size={16} />
                                </span>
                            </Link>
                        ))}
                    </div>
                </section>

                <FeaturedProducts />
                <section className="kh-tools">
                    <div>
                        <Bot size={42} />
                        <h2>{t("الذكاء الاصطناعي الزراعي", "Agricultural AI")}</h2>
                        <p>{t("أدوات ذكية لدعم المعرفة والعناية بالنباتات.", "Smart tools for plant knowledge and care.")}</p>
                        {(!user || customer) && (
                            <Link className="kh-button" to={user ? "/agricultural-ai" : "/auth/login"}>
                                {t("اكتشف الأدوات", "Explore tools")}
                            </Link>
                        )}
                    </div>

                    <div>
                        <Flower2 size={42} />
                        <h2>{t("حديقتي", "My Garden")}</h2>
                        <p>{t("نظم نباتاتك ومهام العناية بحديقتك.", "Organize your plants and garden care tasks.")}</p>
                        {(!user || customer) && (
                            <Link className="kh-button" to={user ? "/my-garden" : "/auth/login"}>
                                {t("ابدأ الآن", "Get started")}
                            </Link>
                        )}
                    </div>
                </section>

                {!user && (
                    <section className="kh-business">
                        <Store size={48} />
                        <h2>{t("نمّ أعمالك مع خضراء", "Grow your business with Khadra")}</h2>
                        <p>{t("للمشاتل والموردين والتجار ومقدمي الخدمات والمستشارين الزراعيين.", "For nurseries, suppliers, sellers, service providers and agricultural experts.")}</p>
                        <Link className="kh-button" to="/auth/register?type=business">
                            {t("إنشاء حساب أعمال", "Create a business account")}
                        </Link>
                    </section>
                )}

                <section className="kh-benefits">
                    <span><Leaf />{t("منصة زراعية متخصصة", "Agricultural platform")}</span>
                    <span><ShieldCheck />{t("حسابات وصلاحيات منظمة", "Account security")}</span>
                    <span><Users />{t("مجتمع زراعي متكامل", "Agricultural community")}</span>
                </section>
            <section className="kx-hub">
    <ServicesHubLink />
</section>
</main>

            <footer className="kh-footer">
                <strong>KHADRA — خضراء</strong>
                <Link to="/content-center">{t("المحتوى الزراعي", "Agricultural content")}</Link>
                <span>{year} © KHADRA</span>
            </footer>
        </div>
    );
}
