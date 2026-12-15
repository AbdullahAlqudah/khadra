import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";

import {
    BookOpen,
    Sprout,
    ShoppingBasket,
    UsersRound,
    Flower2,
    ArrowUpRight,
} from "lucide-react";

import {
    buildAgriculturalJourney,
} from "../../utils/agriculturalJourney";

import "../../styles/agricultural-journey.css";

export default function AgriculturalJourney({
    species = null,
    current = "",
    compact = false,
}) {
    const { i18n } = useTranslation();

    const ar = (
        i18n.resolvedLanguage ||
        i18n.language ||
        "en"
    ).startsWith("ar");

    const t = (en, arabic) => ar ? arabic : en;

    const journey = buildAgriculturalJourney(species, ar);

    const actions = [
        {
            id: "encyclopedia",
            icon: BookOpen,
            title: t("Plant encyclopedia", "الموسوعة الزراعية"),
            description: t(
                "Explore published scientific information.",
                "استكشف المعلومات العلمية المنشورة."
            ),
            path: journey.encyclopedia,
        },
        {
            id: "advisor",
            icon: Sprout,
            title: t("Growing advisor", "المستشار الزراعي"),
            description: t(
                "Evaluate your growing conditions.",
                "قيّم ظروف الزراعة لديك."
            ),
            path: journey.advisor,
        },
        {
            id: "catalog",
            icon: ShoppingBasket,
            title: t("Explore products", "استكشف المنتجات"),
            description: t(
                "Search the published product catalog.",
                "ابحث في كتالوج المنتجات المنشورة."
            ),
            path: journey.catalog,
        },
        {
            id: "services",
            icon: UsersRound,
            title: t("Agricultural services", "الخدمات الزراعية"),
            description: t(
                "Explore available professional services.",
                "استكشف الخدمات الزراعية المهنية المتاحة."
            ),
            path: journey.services,
        },
        {
            id: "garden",
            icon: Flower2,
            title: t("My garden", "حديقتي"),
            description: t(
                "Manage your plants and care records.",
                "أدر نباتاتك وسجلات العناية بها."
            ),
            path: journey.garden,
        },
    ].filter(item => item.id !== current);

    return (
        <section
            className={
                `kh-agricultural-journey${compact ? " is-compact" : ""}`
            }
            aria-label={t(
                "Agricultural journey",
                "رحلتك الزراعية"
            )}
        >
            <header className="kh-journey-header">
                <div>
                    <span className="kh-journey-eyebrow">
                        KHADRA
                    </span>

                    <h3>
                        {t(
                            "Continue your agricultural journey",
                            "أكمل رحلتك الزراعية"
                        )}
                    </h3>

                    {!compact && journey.speciesName && (
                        <p>{journey.speciesName}</p>
                    )}
                </div>
            </header>

            <div className="kh-journey-grid">
                {actions.map(item => {
                    const Icon = item.icon;

                    return (
                        <Link
                            key={item.id}
                            to={item.path}
                            className="kh-journey-action"
                        >
                            <span
                                className="kh-journey-icon"
                                aria-hidden="true"
                            >
                                <Icon size={21} />
                            </span>

                            <span className="kh-journey-content">
                                <strong>{item.title}</strong>

                                {!compact && (
                                    <small>{item.description}</small>
                                )}
                            </span>

                            <ArrowUpRight
                                size={16}
                                aria-hidden="true"
                                className="kh-journey-arrow"
                            />
                        </Link>
                    );
                })}
            </div>

            {current !== "catalog" && (
                <p className="kh-journey-disclaimer">
                    {t(
                        "Product search results are not scientifically verified compatibility recommendations.",
                        "نتائج البحث عن المنتجات ليست توصيات توافق معتمدة علميا."
                    )}
                </p>
            )}
        </section>
    );
}