import { matchesNavigationText } from "../../utils/businessNavigation";
import { roleOperationAnchor, roleOperationLabel, roleOperationModes } from "../../utils/roleOperationsExperience";
import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
    ShoppingBag, ShoppingCart, ClipboardList,
    Sprout, Bot, BookOpen, Tractor, CalendarDays,
    Store, Wallet, Settings, ShieldCheck,
    ArrowRight, Droplets, Headphones
} from "lucide-react";
import { useAuthStore } from "../../stores/authStore";
import { useWorkspaceStore } from "../../stores/workspaceStore";
import { canShop, marketplaceActivity } from "../../services/marketplaceService";

export default function DashboardQuickActions({ type, search = "" }) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const user = useAuthStore(state => state.user);
    const workspace = useWorkspaceStore(state => state.activeWorkspace);

    const actions = [];

    const add = (icon, a, e, to) => {
        if (!matchesNavigationText([a, e].join(' '), search)) return;

        actions.push({ icon, label: t(a, e), to });
    };

    if (type === "customer") {
        add(ShoppingBag, "السوق الزراعي", "Marketplace", "/catalog");

        if (canShop(workspace)) {
            add(ShoppingCart, "سلة المشتريات", "Shopping cart", "/customer/cart");
            add(ClipboardList, "طلباتي", "My orders", "/customer/orders");
        }

        add(Sprout, "حديقتي", "My garden", "/my-garden");
        add(Bot, "الذكاء الاصطناعي", "Agricultural AI", "/agricultural-ai");
        add(BookOpen, "الموسوعة الزراعية", "Encyclopedia", "/encyclopedia");
        add(Droplets, "المستشار الزراعي", "Growing advisor", "/growing-advisor");
        add(CalendarDays, "الخدمات الزراعية", "Agricultural services", "/agricultural-services");
        add(Tractor, "تأجير المعدات", "Equipment rental", "/equipment-rentals");
        add(Wallet, "الاشتراكات", "Membership plans", "/membership-plans");
        add(Headphones, "الدعم", "Customer support", "/customer-support");
    }

    if (type === "partner") {
        if (marketplaceActivity(workspace)) {
            add(Store, "عروض المنتجات", "Seller listings", "/partner/listings");
            add(ClipboardList, "إدارة الطلبات", "Fulfillment", "/partner/fulfillment");
            add(ShoppingBag, "المرتجعات", "Returns", "/partner/returns");
            add(Wallet, "التسويات المالية", "Settlements", "/partner/settlements");
        }

        add(Settings, "المؤسسات", "Organizations", "/account/organizations");
        add(ShieldCheck, "طلبات التحقق", "Verification", "/account/verification");
    }

    if (workspace?.type === type) {
        for (const mode of roleOperationModes(workspace)) {
            add(ClipboardList, roleOperationLabel(mode, true), roleOperationLabel(mode, false),
                `/${type}/dashboard#${roleOperationAnchor(mode)}`);
        }
    }

    if (type === "admin") {
        const has = permission =>
            user?.permissions?.includes(permission);

        if (has("users.view")) {
            add(Settings, "المستخدمون", "Users", "/admin/users");
        }

        if (has("verifications.view")) {
            add(ShieldCheck, "التوثيق", "Verifications", "/admin/verifications");
        }

        if (has("finance.view")) {
            add(Wallet, "الإدارة المالية", "Finance", "/admin/finance");
        }
    }

    add(Settings, "الملف الشخصي", "Profile", "/account/profile");
    add(ShieldCheck, "الأمان", "Security", "/account/security");

    return (
        <section className="dashboard-card">
            <h2 className="mb-5 text-xl font-bold">
                {t("الوصول السريع", "Quick actions")}
            </h2>

            {!actions.length && (
                <p className="dashboard-action-empty" role="status">
                    {t("لا توجد إجراءات مطابقة. جرّب مصطلح بحث آخر.", "No matching actions. Try another search term.")}
                </p>
            )}
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                {actions.map(({ icon: Icon, label, to }) => (
                    <Link
                        key={to}
                        to={to}
                        className="flex items-center gap-4 rounded-xl border border-green-100 bg-white p-4 text-green-900 transition hover:bg-green-50"
                    >
                        <span className="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-green-100">
                            <Icon size={24} />
                        </span>

                        <span className="flex-1 font-semibold">
                            {label}
                        </span>

                        <ArrowRight size={18} className="dashboard-quick-arrow" aria-hidden="true" />
                    </Link>
                ))}
            </div>
        </section>
    );
}