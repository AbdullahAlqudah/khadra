import { Link, useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
    Store,
    ShoppingCart,
    ClipboardList,
} from "lucide-react";

import { useWorkspaceStore } from "../../stores/workspaceStore";
import { canShop } from "../../services/marketplaceService";
import { commerceStage } from "../../utils/customerJourneyRules";
import { isArabic } from "../../utils/experienceRules";

import "../../styles/customer-journey.css";

const steps = [
    {
        id: "catalog",
        path: "/catalog",
        en: "Marketplace",
        ar: "السوق",
        icon: Store,
    },
    {
        id: "cart",
        path: "/customer/cart",
        en: "Shopping cart",
        ar: "سلة المشتريات",
        icon: ShoppingCart,
    },
    {
        id: "orders",
        path: "/customer/orders",
        en: "My orders",
        ar: "طلباتي",
        icon: ClipboardList,
    },
];

export default function CommerceJourneyNavigation() {
    const { pathname } = useLocation();
    const { i18n } = useTranslation();

    const ar = isArabic(i18n.language);

    const workspace = useWorkspaceStore(
        state => state.activeWorkspace
    );

    const current = commerceStage(pathname);

    const available = canShop(workspace)
        ? steps
        : steps.filter(step => step.id === "catalog");

    if (!current) return null;

    return (
        <nav
            className="kc-journey-nav"
            aria-label={ar
                ? "التنقل في السوق"
                : "Marketplace navigation"}
        >
            {available.map(step => {
                const Icon = step.icon;
                const active = current === step.id;

                return (
                    <Link
                        key={step.id}
                        to={step.path}
                        className={
                            active
                                ? "kc-journey-link active"
                                : "kc-journey-link"
                        }
                        aria-current={active ? "page" : undefined}
                    >
                        <Icon size={19} aria-hidden="true" />
                        {ar ? step.ar : step.en}
                    </Link>
                );
            })}
        </nav>
    );
}