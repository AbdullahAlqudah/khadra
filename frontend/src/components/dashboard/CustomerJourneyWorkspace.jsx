import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useQuery } from "@tanstack/react-query";

import {
    Store,
    ShoppingCart,
    ClipboardList,
    Sprout,
    BookOpen,
    Droplets,
    GraduationCap,
    CalendarDays,
    Tractor,
    Wallet,
    Headphones,
    UserRound,
    ArrowUpRight,
    LayoutGrid,
} from "lucide-react";

import { useWorkspaceStore } from "../../stores/workspaceStore";
import { useAuthStore } from "../../stores/authStore";

import {
    canShop,
    marketplaceService,
} from "../../services/marketplaceService";

import {
    customerJourneyGroups,
    cartLineCount,
} from "../../utils/customerJourneyRules";

import { isArabic } from "../../utils/experienceRules";
import ExperienceState from "../common/ExperienceState";

import "../../styles/customer-journey.css";

const icons = {
    ai: Sprout,
    store: Store,
    cart: ShoppingCart,
    orders: ClipboardList,
    garden: Sprout,
    book: BookOpen,
    advisor: Droplets,
    expert: GraduationCap,
    calendar: CalendarDays,
    equipment: Tractor,
    wallet: Wallet,
    support: Headphones,
    profile: UserRound,
};

export default function CustomerJourneyWorkspace() {
    const { i18n } = useTranslation();
    const ar = isArabic(i18n.language);
    const t = (en, arabic) => ar ? arabic : en;

    const workspace = useWorkspaceStore(
        state => state.activeWorkspace
    );

    const user = useAuthStore(state => state.user);
    const status = useAuthStore(state => state.status);

    const shopping = status === "authenticated"
        && Boolean(user?.id)
        && Boolean(workspace?.public_id)
        && Boolean(canShop(workspace));

    const cart = useQuery({
        queryKey: [
            "marketplace-cart",
            workspace?.public_id,
        ],
        queryFn: () => marketplaceService.cart(
            workspace.public_id
        ),
        enabled: shopping,
        retry: false,
        staleTime: 15000,
    });

    const groups = customerJourneyGroups(shopping);

    return (
        <section
            className="kc-workspace"
            dir={ar ? "rtl" : "ltr"}
        >
            <header className="kc-welcome">
                <div>
                    <span className="kc-eyebrow">
                        KHADRA — خضراء
                    </span>

                    <h2>
                        {t(
                            "Your agricultural workspace",
                            "مساحة عملك الزراعية"
                        )}
                    </h2>

                    <p>
                        {t(
                            "Everything you need to shop, grow and manage your agricultural activities.",
                            "كل ما تحتاجه للتسوق والزراعة وإدارة أنشطتك الزراعية."
                        )}
                    </p>
                </div>

                <Link
                    to="/services-hub"
                    className="kc-light-button"
                >
                    <LayoutGrid size={19} aria-hidden="true" />
                    {t("All services", "جميع الخدمات")}
                </Link>
            </header>

            {shopping && (
                <section className="kc-cart-summary">
                    <div className="kc-cart-icon">
                        <ShoppingCart
                            size={28}
                            aria-hidden="true"
                        />
                    </div>

                    <div className="kc-cart-info">
                        <h3>
                            {t("Shopping cart", "سلة المشتريات")}
                        </h3>

                        {cart.isPending && (
                            <p role="status">
                                {t("Loading cart...", "جاري تحميل السلة...")}
                            </p>
                        )}

                        {cart.isSuccess && (
                            <p>
                                {cartLineCount(cart.data) ?? "—"}{" "}
                                {t("product lines", "بنود منتجات")}
                            </p>
                        )}

                        {cart.isError && (
                            <ExperienceState
                                error={cart.error}
                                onRetry={() => cart.refetch()}
                            />
                        )}
                    </div>

                    <Link
                        to="/customer/cart"
                        className="kc-button"
                    >
                        {t("Open cart", "افتح السلة")}
                    </Link>
                </section>
            )}

            {!shopping && (
                <section className="kc-workspace-notice">
                    <p>
                        {t(
                            "Shopping and order management require an operational customer workspace.",
                            "يتطلب الشراء وإدارة الطلبات مساحة عمل عميل مفعلة."
                        )}
                    </p>

                    <Link to="/workspaces">
                        {t("Manage workspaces", "إدارة مساحات العمل")}
                    </Link>
                </section>
            )}

            <div className="kc-group-grid">
                {groups.map(group => (
                    <article
                        className="kc-group"
                        key={group.id}
                    >
                        <h3>{ar ? group.ar : group.en}</h3>

                        <div className="kc-action-list">
                            {group.actions.map(action => {
                                const Icon =
                                    icons[action.icon] ?? Sprout;

                                return (
                                    <Link
                                        key={action.path}
                                        to={action.path}
                                        className="kc-action"
                                    >
                                        <span className="kc-action-icon">
                                            <Icon
                                                size={20}
                                                aria-hidden="true"
                                            />
                                        </span>

                                        <span>
                                            {ar
                                                ? action.ar
                                                : action.en}
                                        </span>

                                        <ArrowUpRight
                                            className="kc-action-arrow"
                                            size={17}
                                            aria-hidden="true"
                                        />
                                    </Link>
                                );
                            })}
                        </div>
                    </article>
                ))}
            </div>
        </section>
    );
}