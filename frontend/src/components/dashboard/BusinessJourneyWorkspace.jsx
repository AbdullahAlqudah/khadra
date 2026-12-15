import { useState } from "react";
import { useTranslation } from "react-i18next";
import { Search, BriefcaseBusiness, X } from "lucide-react";
import DashboardQuickActions from "./DashboardQuickActions";
import "../../styles/business-journey.css";

const descriptions = {
    partner: {
        ar: "أدر أنشطتك التجارية وشراكاتك والعمليات المتاحة لك.",
        en: "Manage your commercial activities and available partner operations.",
    },
    employee: {
        ar: "انتقل إلى خدمات حسابك والوظائف المتاحة لمساحة عملك.",
        en: "Access account services and available workspace operations.",
    },
    admin: {
        ar: "انتقل إلى إدارة المنصة حسب الصلاحيات الممنوحة لك.",
        en: "Access platform administration according to your permissions.",
    },
};

export default function BusinessJourneyWorkspace({ type }) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const [search, setSearch] = useState("");

    const description = descriptions[type];

    if (!description) {
        return <DashboardQuickActions type={type} />;
    }

    return (
        <section
            className="kb-workspace"
            dir={ar ? "rtl" : "ltr"}
        >
            <header className="kb-header">
                <div>
                    <span>KHADRA BUSINESS</span>

                    <h2>
                        {ar ? "مركز عملياتك" : "Your operations center"}
                    </h2>

                    <p>{description[ar ? "ar" : "en"]}</p>
                </div>

                <BriefcaseBusiness
                    size={42}
                    aria-hidden="true"
                />
            </header>

            <div className="kb-search">
                <Search size={20} aria-hidden="true" />

                <input
                    type="search"
                    value={search}
                    onChange={event => setSearch(event.target.value)}
                    placeholder={ar
                        ? "ابحث في الإجراءات المتاحة"
                        : "Search available actions"}
                    aria-label={ar
                        ? "البحث في الإجراءات"
                        : "Search actions"}
                />

                {search && (
                    <button
                        type="button"
                        onClick={() => setSearch("")}
                        aria-label={ar ? "مسح البحث" : "Clear search"}
                    >
                        <X size={18} aria-hidden="true" />
                    </button>
                )}
            </div>

            <DashboardQuickActions
                type={type}
                search={search}
            />
        </section>
    );
}