import { useWorkspaceStore } from "../../stores/workspaceStore";
import {
    accountNavigationPolicy,
    visibleAccountLinks,
} from "../../utils/accountNavigation";
import { useAuthStore } from "../../stores/authStore";
import {
    NavLink,
    Outlet,
    Link,
} from "react-router-dom";

import { useTranslation } from "react-i18next";

import {
    UserRound,
    ShieldCheck,
    Settings2,
    Building2,
    ArrowLeft,
    Sprout,
    FileCheck,
} from "lucide-react";

import "../../styles/account.css";

export default function AccountLayout() {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");

    const user = useAuthStore((state) => state.user);

    const workspace = useWorkspaceStore(
        state => state.activeWorkspace
    );

    const policy = accountNavigationPolicy(
        user,
        workspace
    );

    const allLinks = [
        {
            to: "/account/profile",
            icon: UserRound,
            label: ar ? "الملف الشخصي" : "Profile",
        },
        {
            to: "/account/security",
            icon: ShieldCheck,
            label: ar ? "الأمان" : "Security",
        },
        {
            to: "/account/preferences",
            icon: Settings2,
            label: ar ? "التفضيلات" : "Preferences",
        },
        {
            to: "/account/organizations",
            icon: Building2,
            label: ar ? "المؤسسات" : "Organizations",
        },
        {
            to: "/account/partner",
            icon: Sprout,
            label: ar ? "انضم كشريك" : "Become a partner",
        },
        {
            to: "/account/verification",
            icon: FileCheck,
            label: ar ? "طلبات التحقق" : "Verification",
        },
    ];

    const links = visibleAccountLinks(allLinks, policy);

    return (
        <div className="account-shell">
            <header className="account-header">
                <Link
                    to={policy.dashboard}
                    className="account-back"
                >
                    <ArrowLeft size={19} />

                    {policy.dashboard === "/workspaces"
                        ? ar ? "مساحات العمل" : "Workspaces"
                        : ar ? "العودة للوحة التحكم" : "Back to dashboard"}
                </Link>

                <strong>KHADRA — خضراء</strong>

                <button
                    type="button"
                    className="account-secondary"
                    onClick={() =>
                        i18n.changeLanguage(ar ? "en" : "ar")
                    }
                >
                    {ar ? "English" : "العربية"}
                </button>
            </header>

            <div className="account-container">
                <div className="account-heading">
                    <h1>
                        {ar
                            ? "إعدادات الحساب"
                            : "Account settings"}
                    </h1>

                    <p>
                        {ar
                            ? "إدارة حسابك وتجربتك في خضراء"
                            : "Manage your account and Khadra experience"}
                    </p>
                </div>

                <div className="account-layout">
                    <aside className="account-sidebar">
                        {links.map(({ to, icon: Icon, label }) => (
                            <NavLink
                                key={to}
                                to={to}
                                className={({ isActive }) =>
                                    `account-nav-link ${
                                        isActive ? "active" : ""
                                    }`
                                }
                            >
                                <Icon size={20} />

                                <span>{label}</span>
                            </NavLink>
                        ))}
                    </aside>

                    <main className="account-content">
                        <Outlet />
                    </main>
                </div>
            </div>
        </div>
    );
}