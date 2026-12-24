import {
    accountNavigationPolicy,
    visibleAccountLinks,
} from "../utils/accountNavigation";
import AdminNavigation from "../components/admin/AdminNavigation";
import { useState } from "react";
import useDashboardDrawer from "../hooks/useDashboardDrawer";
import { roleOperationAnchor, roleOperationLabel, roleOperationModes } from "../utils/roleOperationsExperience";

import {
    Link,
    NavLink,
    Outlet,
    useNavigate,
} from "react-router-dom";

import { useTranslation } from "react-i18next";
import { useQueryClient } from "@tanstack/react-query";

import {
    Leaf,
    LayoutDashboard,
    ArrowLeftRight,
    LogOut,
    Menu,
    X,
    UserRound,
    CircleAlert,
    Settings,
    ShieldCheck,
    Building2,
    FileCheck,
    Sprout,
    ClipboardList,
    ShoppingCart,
    Store,
} from "lucide-react";

import { useAuthStore } from "../stores/authStore";
import { useWorkspaceStore } from "../stores/workspaceStore";

import LanguageSwitcher from "../components/common/LanguageSwitcher";
import FormError from "../components/common/FormError";

import { normalizeApiError } from "../utils/apiErrors";
import { canShop, marketplaceActivity } from "../services/marketplaceService";

import "../styles/dashboard.css";
import "../styles/dashboard-ux.css";

export default function DashboardLayout({ type }) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const navigate = useNavigate();
    const queryClient = useQueryClient();

    const user = useAuthStore((state) => state.user);
    const logout = useAuthStore((state) => state.logout);

    const workspace = useWorkspaceStore(
        (state) => state.activeWorkspace
    );

    const [sidebarOpen, setSidebarOpen] = useState(false);
    const { sidebarRef, menuRef } = useDashboardDrawer(sidebarOpen, setSidebarOpen);
    const operations = workspace?.type === type ? roleOperationModes(workspace) : [];
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    const names = {
        customer: t("حساب العميل", "Customer"),
        partner: t("حساب الشريك", "Partner"),
        employee: t("مساحة الموظف", "Employee"),
        admin: t("لوحة الإدارة", "Administration"),
    };

    const allAccountLinks = [
        {
            to: "/account/profile",
            icon: Settings,
            label: t("إعدادات الحساب", "Account settings"),
        },
        {
            to: "/account/security",
            icon: ShieldCheck,
            label: t("الأمان", "Security"),
        },
        {
            to: "/account/organizations",
            icon: Building2,
            label: t("مؤسساتي", "My organizations"),
        },
        {
            to: "/account/verification",
            icon: FileCheck,
            label: t("طلبات التحقق", "Verification"),
        },
    ];

    if (type === "partner") {
        allAccountLinks.push({
            to: "/account/partner",
            icon: Sprout,
            label: t("انضم كشريك", "Become a partner"),
        });
    }

    const accountLinks = visibleAccountLinks(
        allAccountLinks,
        accountNavigationPolicy(user, workspace)
    );

    async function signOut() {
        if (loading) return;

        setLoading(true);
        setError(null);

        try {
            await logout();

            queryClient.clear();

            navigate("/auth/login", {
                replace: true,
            });
        } catch (failure) {
            setError(normalizeApiError(failure));
        } finally {
            setLoading(false);
        }
    }

    return (
        <div className={`khadra-dashboard khadra-dashboard--${type}`} dir={ar ? "rtl" : "ltr"}>
            {sidebarOpen && (
                <button
                    type="button"
                    className="dashboard-overlay"
                    tabIndex={-1}
                    aria-label={t("إغلاق القائمة", "Close menu")}
                    onClick={() => setSidebarOpen(false)}
                />
            )}

            <aside id="dashboard-sidebar"
                ref={sidebarRef}
                tabIndex={-1}
                role={sidebarOpen ? "dialog" : undefined}
                aria-modal={sidebarOpen ? true : undefined}
                aria-label={t("قائمة مساحة العمل", "Workspace menu")}
                className={`dashboard-sidebar ${
                    sidebarOpen ? "is-open" : ""
                }`}
            >
                <div className="dashboard-brand">
                    <Leaf size={32} />

                    <div>
                        <strong>KHADRA</strong>
                        <small>خضراء</small>
                    </div>

                    <button
                        type="button"
                        className="dashboard-close"
                        aria-label={t("إغلاق القائمة", "Close menu")}
                        onClick={() => setSidebarOpen(false)}
                    >
                        <X size={22} />
                    </button>
                </div>

                <div className="dashboard-workspace">
                    <span>{names[type]}</span>

                    <small>
                        {workspace?.name ||
                            workspace?.reference ||
                            names[type]}
                    </small>
                </div>

                <nav
                    className="dashboard-nav"
                    aria-label={t(
                        "القائمة الرئيسية",
                        "Main navigation"
                    )}
                >
                    <NavLink
                        to={`/${type}/dashboard`}
                        onClick={() => setSidebarOpen(false)}
                    >
                        <LayoutDashboard size={20} />

                        {t("لوحة التحكم", "Dashboard")}
                    </NavLink>

                    {operations.map(mode => (
                        <Link
                            key={mode}
                            className="dashboard-operation-link"
                            to={`/${type}/dashboard#${roleOperationAnchor(mode)}`}
                            onClick={() => setSidebarOpen(false)}
                        >
                            <ClipboardList size={19} aria-hidden="true" />
                            {roleOperationLabel(mode, ar)}
                        </Link>
                    ))}

                    {type === "customer" && canShop(workspace) && (
                        <>
                            <NavLink to="/catalog" onClick={() => setSidebarOpen(false)}>
                                <Store size={20} /> {t("المنتجات", "Products")}
                            </NavLink>
                            <NavLink to="/customer/cart" onClick={() => setSidebarOpen(false)}>
                                <ShoppingCart size={20} /> {t("السلة", "Cart")}
                            </NavLink>
                            <NavLink to="/customer/orders" onClick={() => setSidebarOpen(false)}>
                                <ClipboardList size={20} /> {t("طلباتي", "My orders")}
                            </NavLink>
                        </>
                    )}
                    {type === "partner" && marketplaceActivity(workspace) && (
                        <>
                            <NavLink to="/partner/listings" onClick={() => setSidebarOpen(false)}>
                                <Store size={20} /> {t("عروض المتجر", "Seller listings")}
                            </NavLink>
                            <NavLink to="/partner/fulfillment" onClick={() => setSidebarOpen(false)}>
                                <ClipboardList size={20} /> {t("تجهيز الطلبات", "Fulfillment")}
                            </NavLink>
                            <NavLink to="/partner/returns" onClick={() => setSidebarOpen(false)}>
                                <ClipboardList size={20} /> {t("طلبات الإرجاع", "Returns")}
                            </NavLink>
                            <NavLink to="/partner/settlements" onClick={() => setSidebarOpen(false)}>
                                <ClipboardList size={20} /> {t("التسويات", "Settlements")}
                            </NavLink>
                        </>
                    )}

                    <Link
                        to="/workspaces"
                        onClick={() => setSidebarOpen(false)}
                    >
                        <ArrowLeftRight size={20} />

                        {t("مساحات العمل", "Workspaces")}
                    </Link>

                    {type === "admin" && (
                        <AdminNavigation
                            user={user}
                            onNavigate={() => setSidebarOpen(false)}
                        />
                    )}

                    <div className="dashboard-nav-heading">
                        {t("إدارة الحساب", "Account management")}
                    </div>

                    {accountLinks.filter(({ to }) =>
                        (type !== "admin" && type !== "customer") ||
                        [
                            "/account/profile",
                            "/account/security"
                        ].includes(to)
                    ).map(
                        ({ to, icon: Icon, label }) => (
                            <Link
                                key={to}
                                to={to}
                                onClick={() =>
                                    setSidebarOpen(false)
                                }
                            >
                                <Icon size={20} />

                                {label}
                            </Link>
                        )
                    )}
                </nav>

                <div className="dashboard-sidebar-footer">
                    <button
                        type="button"
                        disabled={loading}
                        onClick={signOut}
                        className="dashboard-logout"
                    >
                        <LogOut size={20} />

                        {loading
                            ? t("جاري الخروج...", "Signing out...")
                            : t("تسجيل الخروج", "Sign out")}
                    </button>
                </div>
            </aside>

            <div className="dashboard-main" inert={sidebarOpen ? true : undefined}>
                <header className="dashboard-header">
                    <div className="flex items-center gap-4">
                        <button
                            type="button"
                            ref={menuRef}
                            className="dashboard-menu" aria-expanded={sidebarOpen} aria-controls="dashboard-sidebar"
                            aria-label={t("فتح القائمة", "Open menu")}
                            onClick={() => setSidebarOpen(true)}
                        >
                            <Menu size={24} />
                        </button>

                        <h1 className="font-bold">
                            {names[type]}
                        </h1>
                    </div>

                    <div className="flex items-center gap-5">
                        <LanguageSwitcher />

                        <Link
                            to="/account/profile"
                            className="dashboard-user"
                            aria-label={t(
                                "الملف الشخصي",
                                "Profile"
                            )}
                        >
                            <div className="dashboard-avatar">
                                <UserRound size={21} />
                            </div>

                            <span>{user?.name}</span>
                        </Link>
                    </div>
                </header>

                <main className="dashboard-content" id="main-content">
                    <FormError message={error?.message} />

                    {workspace?.operational !== true && (
                        <div className="dashboard-notice">
                            <CircleAlert size={21} />

                            <span>
                                {t(
                                    "مساحة العمل محدودة حالياً. بعض العمليات تتطلب استكمال التحقق أو التفعيل.",
                                    "This workspace has limited access. Some operations require verification or activation."
                                )}
                            </span>
                        </div>
                    )}

                    <Outlet />
                </main>

                <footer className="dashboard-footer">
                    KHADRA — خضراء
                </footer>
            </div>
        </div>
    );
}
