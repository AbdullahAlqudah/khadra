import { useMemo, useState } from "react";
import { Link } from "react-router-dom";
import { Search, Sprout, ArrowLeft } from "lucide-react";
import { useTranslation } from "react-i18next";

import { useAuthStore } from "../../stores/authStore";

import {
    customerJourneys,
    journeyCategories,
} from "../../config/customerJourneys";

import {
    isArabic,
    visibleJourneys,
} from "../../utils/experienceRules";

import JourneyCard from "../../components/common/JourneyCard";
import ExperienceState from "../../components/common/ExperienceState";

import "../../styles/experience.css";

export default function ServicesHubPage() {
    const { i18n } = useTranslation();
    const ar = isArabic(i18n.language);
    const t = (en, arabic) => ar ? arabic : en;

    const status = useAuthStore(state => state.status);

    const [search, setSearch] = useState("");
    const [category, setCategory] = useState("all");

    const records = useMemo(
        () => visibleJourneys(
            customerJourneys,
            category,
            search
        ),
        [category, search]
    );

    return (
        <main
            className="kx-hub"
            dir={ar ? "rtl" : "ltr"}
        >
            <header className="kx-hub-toolbar">
                <Link to="/" className="kx-back">
                    <ArrowLeft size={18} aria-hidden="true" />
                    {t("Home", "الرئيسية")}
                </Link>

                <button
                    type="button"
                    className="kx-button kx-secondary"
                    onClick={() =>
                        i18n.changeLanguage(ar ? "en" : "ar")
                    }
                >
                    {ar ? "English" : "العربية"}
                </button>
            </header>

            <section className="kx-hero">
                <div>
                    <span className="kx-eyebrow">
                        KHADRA — خضراء
                    </span>

                    <h1>
                        {t(
                            "Your agricultural world, connected.",
                            "عالمك الزراعي في مكان واحد"
                        )}
                    </h1>

                    <p>
                        {t(
                            "Shop, grow, learn and manage your agricultural activities.",
                            "تسوق وازرع وتعلم وأدر أنشطتك الزراعية من منصة واحدة."
                        )}
                    </p>

                    <Link
                        to={status === "authenticated"
                            ? "/workspaces"
                            : "/auth/register"}
                        className="kx-button kx-primary"
                    >
                        {status === "authenticated"
                            ? t("My workspaces", "مساحات عملي")
                            : t("Join Khadra", "انضم إلى خضراء")}
                    </Link>
                </div>

                <Sprout
                    className="kx-hero-icon"
                    size={160}
                    strokeWidth={1}
                    aria-hidden="true"
                />
            </section>

            <section
                className="kx-filter-panel"
                aria-label={t("Filter services", "تصفية الخدمات")}
            >
                <label className="kx-search">
                    <Search size={21} aria-hidden="true" />

                    <input
                        type="search"
                        value={search}
                        aria-label={t("Search services", "ابحث عن خدمة")}
                        placeholder={t(
                            "What would you like to do?",
                            "ماذا تريد أن تفعل اليوم؟"
                        )}
                        onChange={event => setSearch(event.target.value)}
                    />
                </label>

                <div className="kx-filters">
                    {journeyCategories.map(([id, en, arabic]) => (
                        <button
                            type="button"
                            key={id}
                            aria-pressed={category === id}
                            className={
                                category === id
                                    ? "kx-filter active"
                                    : "kx-filter"
                            }
                            onClick={() => setCategory(id)}
                        >
                            {t(en, arabic)}
                        </button>
                    ))}
                </div>
            </section>

            <p className="kx-result-count" role="status">
                {t("Available services", "الخدمات المتاحة")}:{" "}
                {records.length}
            </p>

            <ExperienceState
                empty={records.length === 0}
                emptyMessage={t(
                    "No matching services. Try another search.",
                    "لا توجد خدمات مطابقة. جرب البحث بكلمات أخرى."
                )}
            />

            <section className="kx-journey-grid">
                {records.map(record => (
                    <JourneyCard
                        key={record.id}
                        record={record}
                        ar={ar}
                        authenticated={status === "authenticated"}
                    />
                ))}
            </section>
        </main>
    );
}