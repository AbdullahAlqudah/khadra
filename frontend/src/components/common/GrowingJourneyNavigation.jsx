import { Link, useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
    Droplets,
    BookOpen,
    Sprout,
    CalendarDays,
} from "lucide-react";

import { growingStage } from "../../utils/customerJourneyRules";
import { isArabic } from "../../utils/experienceRules";

import "../../styles/customer-journey.css";

const steps = [
    {
        id: "advisor",
        path: "/growing-advisor",
        en: "Growing advisor",
        ar: "المستشار الزراعي",
        icon: Droplets,
    },
    {
        id: "encyclopedia",
        path: "/encyclopedia",
        en: "Encyclopedia",
        ar: "الموسوعة",
        icon: BookOpen,
    },
    {
        id: "garden",
        path: "/my-garden",
        en: "My garden",
        ar: "حديقتي",
        icon: Sprout,
    },
    {
        id: "services",
        path: "/agricultural-services",
        en: "Agricultural services",
        ar: "الخدمات الزراعية",
        icon: CalendarDays,
    },
];

export default function GrowingJourneyNavigation() {
    const { pathname } = useLocation();
    const { i18n } = useTranslation();
    const ar = isArabic(i18n.language);

    const current = growingStage(pathname);

    if (!current) return null;

    return (
        <nav
            className="kc-journey-nav"
            aria-label={ar
                ? "التنقل بين الخدمات الزراعية"
                : "Agricultural navigation"}
        >
            {steps.map(step => {
                const Icon = step.icon;
                const active = current === step.id;

                return (
                    <Link
                        key={step.id}
                        to={step.path}
                        aria-current={active ? "page" : undefined}
                        className={
                            active
                                ? "kc-journey-link active"
                                : "kc-journey-link"
                        }
                    >
                        <Icon size={19} aria-hidden="true" />
                        {ar ? step.ar : step.en}
                    </Link>
                );
            })}
        </nav>
    );
}