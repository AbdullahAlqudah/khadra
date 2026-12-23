import { useState } from "react";
import { NavLink, useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";

import {
    LayoutGrid,
    LayoutDashboard,
    Users,
    UserRound,
    ShieldCheck,
    Building2,
    Sprout,
    FileCheck,
    GraduationCap,
    Store,
    Package,
    Warehouse,
    ShoppingCart,
    ClipboardList,
    Clock,
    Wallet,
    BookOpen,
    Search,
    X,
    ChevronDown,
} from "lucide-react";

import { canViewAdvancedInventory } from "../../services/advancedInventoryService";
import { canViewInventory } from "../../services/adminInventoryService";
import { canViewAttendance } from "../../services/adminAttendanceService";
import { canViewWorkforce } from "../../services/adminWorkforceService";

export default function AdminNavigation({ user, onNavigate }) {
    const { i18n } = useTranslation();
    const location = useLocation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [search, setSearch] = useState("");
    const [collapsed, setCollapsed] = useState({});

    const has = permission =>
        Boolean(user?.permissions?.includes(permission));

    const superAdmin =
        Boolean(user?.roles?.includes("super_admin"));

    const groups = [
        {
            id: "management",
            label: t("الإدارة المركزية", "Central management"),
            items: [
                {
                    path: "/admin/modules",
                    label: t("مركز إدارة خضراء", "Management center"),
                    icon: LayoutGrid,
                    allowed: superAdmin,
                },
                {
                    path: "/admin/reports",
                    label: t("التقارير التشغيلية", "Operational reports"),
                    icon: LayoutDashboard,
                    allowed: superAdmin,
                },
            ],
        },
        {
            id: "identity",
            label: t("الحسابات والصلاحيات", "Identity & access"),
            items: [
                {
                    path: "/admin/users",
                    label: t("المستخدمون", "Users"),
                    icon: UserRound,
                    allowed: has("users.view"),
                },
                {
                    path: "/admin/roles",
                    label: t("الأدوار والصلاحيات", "Roles & permissions"),
                    icon: ShieldCheck,
                    allowed: has("roles.view"),
                },
                {
                    path: "/admin/organizations",
                    label: t("المؤسسات", "Organizations"),
                    icon: Building2,
                    allowed: has("organizations.view"),
                },
                {
                    path: "/admin/partners",
                    label: t("الشركاء", "Partners"),
                    icon: Sprout,
                    allowed: has("partners.view"),
                },
                {
                    path: "/admin/verifications",
                    label: t("طلبات التحقق", "Verifications"),
                    icon: FileCheck,
                    allowed: has("verifications.view"),
                },
                {
                    path: "/admin/experts",
                    label: t("اعتماد الخبراء", "Expert approvals"),
                    icon: GraduationCap,
                    allowed: has("verifications.approve"),
                },
            ],
        },
        {
            id: "commerce",
            label: t("السوق والتجارة", "Marketplace & commerce"),
            items: [
                {
                    path: "/admin/catalog-management",
                    label: t("التصنيفات والمواصفات", "Categories & attributes"),
                    icon: ClipboardList,
                    allowed: superAdmin,
                },
                {
                    path: "/admin/products",
                    label: t("إدارة المنتجات", "Products"),
                    icon: Store,
                    allowed: superAdmin,
                },
            ],
        },
        {
            id: "inventory",
            label: t("المخزون والمشتريات", "Inventory & procurement"),
            items: [
                {
                    path: "/admin/inventory",
                    label: t("المستودعات والمخزون", "Warehouses & inventory"),
                    icon: Warehouse,
                    allowed: canViewInventory(user),
                },
                {
                    path: "/admin/advanced-inventory",
                    label: t("المخزون المتقدم", "Advanced inventory"),
                    icon: Package,
                    allowed: canViewAdvancedInventory(user),
                },
                {
                    path: "/admin/procurement",
                    label: t("أوامر الشراء", "Purchase orders"),
                    icon: ShoppingCart,
                    allowed:
                        superAdmin &&
                        has("procurement.view") &&
                        has("organizations.view"),
                },
            ],
        },
        {
            id: "agriculture",
            label: t("الزراعة والمعرفة", "Agriculture & knowledge"),
            items: [
                {
                    path: "/admin/agriculture",
                    label: t("الموسوعة الزراعية", "Agricultural encyclopedia"),
                    icon: BookOpen,
                    allowed: has("agriculture.view"),
                },
            ],
        },
        {
            id: "finance",
            label: t("الإدارة المالية", "Financial management"),
            items: [
                {
                    path: "/admin/settlements",
                    label: t("تسويات البائعين", "Seller settlements"),
                    icon: Wallet,
                    allowed: has("finance.view"),
                },
                {
                    path: "/admin/journal",
                    label: t("القيود التجريبية", "Sandbox journal"),
                    icon: ClipboardList,
                    allowed: has("finance.view"),
                },
            ],
        },
        {
            id: "workforce",
            label: t("الموارد البشرية", "Human resources"),
            items: [
                {
                    path: "/admin/attendance",
                    label: t("الحضور والانصراف", "Attendance"),
                    icon: Clock,
                    allowed: canViewAttendance(user),
                },
                {
                    path: "/admin/teams",
                    label: t("الفرق", "Teams"),
                    icon: Users,
                    allowed: canViewWorkforce(user, "teams"),
                },
                {
                    path: "/admin/work-logs",
                    label: t("سجلات العمل", "Work logs"),
                    icon: ClipboardList,
                    allowed: canViewWorkforce(user, "work_logs"),
                },
            ],
        },
    ];

    const keyword = search.trim().toLowerCase();

    const visibleGroups = groups
        .map(group => ({
            ...group,
            items: group.items.filter(item =>
                item.allowed &&
                (
                    !keyword ||
                    item.label.toLowerCase().includes(keyword) ||
                    item.path.toLowerCase().includes(keyword) ||
                    group.label.toLowerCase().includes(keyword)
                )
            ),
        }))
        .filter(group => group.items.length > 0);

    function toggleGroup(id, isCollapsed) {
        setCollapsed(previous => ({
            ...previous,
            [id]: !isCollapsed,
        }));
    }

    return (
        <div className="kh-admin-navigation">

            <div className="kh-nav-search">
                <Search size={17} aria-hidden="true" />

                <input
                    type="search"
                    value={search}
                    onChange={event => setSearch(event.target.value)}
                    placeholder={t("ابحث عن قسم...", "Find a module...")}
                    aria-label={t("البحث في القائمة", "Search navigation")}
                />

                {search && (
                    <button
                        type="button"
                        onClick={() => setSearch("")}
                        aria-label={t("مسح البحث", "Clear search")}
                    >
                        <X size={16} />
                    </button>
                )}
            </div>

            {visibleGroups.length === 0 && (
                <p className="kh-nav-empty" role="status">
                    {t("لا توجد أقسام مطابقة", "No matching modules")}
                </p>
            )}

            {visibleGroups.map(group => {
                const active = group.items.some(item =>
                    location.pathname === item.path ||
                    location.pathname.startsWith(`${item.path}/`)
                );

                const isCollapsed =
                    !keyword &&
                    !active &&
                    Boolean(collapsed[group.id]);

                return (
                    <section
                        key={group.id}
                        className="kh-nav-group"
                    >
                        <button
                            type="button"
                            className="kh-nav-group-title"
                            aria-expanded={!isCollapsed}
                            aria-controls={`kh-nav-${group.id}`}
                            disabled={Boolean(keyword) || active}
                            onClick={() =>
                                toggleGroup(group.id, isCollapsed)
                            }
                        >
                            <span>{group.label}</span>

                            <ChevronDown
                                size={15}
                                className={
                                    isCollapsed ? "is-collapsed" : ""
                                }
                            />
                        </button>

                        <div
                            id={`kh-nav-${group.id}`}
                            className="kh-nav-group-links"
                            hidden={isCollapsed}
                        >
                            {group.items.map(({ path, label, icon: Icon }) => (
                                <NavLink
                                    key={path}
                                    to={path}
                                    onClick={() => {
                                        setSearch("");
                                        onNavigate?.();
                                    }}
                                >
                                    <Icon size={19} aria-hidden="true" />

                                    <span>{label}</span>
                                </NavLink>
                            ))}
                        </div>
                    </section>
                );
            })}
        </div>
    );
}