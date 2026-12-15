import AdminOperationalMetrics from "../../components/admin/AdminOperationalMetrics";
import AdminWorkQueue from "../../components/admin/AdminWorkQueue";
import { useTranslation } from "react-i18next";
import { useAuthStore } from "../../stores/authStore";
import { formatDashboardTimestamp, sectionAvailable, dashboardCount } from "../../utils/adminDashboardMetrics";
import { useQuery } from "@tanstack/react-query";

import {
    Users,
    UserRound,
    Building2,
    Handshake,
    ShieldCheck,
    GraduationCap,
    BriefcaseBusiness,
    Network,
    RefreshCw,
    LoaderCircle,
    Clock,
    CircleAlert,
    UserCheck,
    Globe,
    Layers,
    LayoutDashboard,
} from "lucide-react";

import adminDashboardService from "../../services/adminDashboardService";

import AdminStatCard from "../../components/admin/AdminStatCard";
import AdminDashboardCharts from "../../components/admin/AdminDashboardCharts";

import { normalizeApiError } from "../../utils/apiErrors";

import "../../styles/admin-dashboard.css";

export default function AdminDashboard() {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const user = useAuthStore(state => state.user);

    const accountId = user?.public_id ?? user?.id ?? null;

    const permissionScope = [...(user?.permissions ?? [])]
        .sort()
        .join("|");

    const roleScope = [...(user?.roles ?? [])]
        .sort()
        .join("|");

    const dashboardQuery = useQuery({
        queryKey: [
            "admin",
            "dashboard",
            "overview",
            accountId,
            permissionScope,
            roleScope,
        ],
        enabled: accountId !== null,
        gcTime: 0,
        refetchOnMount: "always",
        refetchOnWindowFocus: true,
        queryFn: adminDashboardService.overview,
        staleTime: 60_000,
        retry: false,
    });

    if (accountId === null) {
        return (
            <div className="admin-dashboard-error" role="status">
                <ShieldCheck size={28} />

                <p>
                    {t(
                        "بانتظار التحقق من جلسة الحساب.",
                        "Waiting for account session verification."
                    )}
                </p>
            </div>
        );
    }

    if (dashboardQuery.isPending) {
        return (
            <div className="admin-dashboard-loading" role="status">
                <LoaderCircle
                    size={34}
                    className="animate-spin"
                />

                <p>
                    {t(
                        "جاري تحميل إحصائيات لوحة الإدارة...",
                        "Loading administration statistics..."
                    )}
                </p>
            </div>
        );
    }

    if (dashboardQuery.isError) {
        return (
            <div className="admin-dashboard-error" role="alert">
                <CircleAlert size={32} />

                <h3>
                    {t(
                        "تعذر تحميل لوحة الإدارة",
                        "Unable to load dashboard"
                    )}
                </h3>

                <p>
                    {
                        normalizeApiError(
                            dashboardQuery.error
                        ).message
                    }
                </p>

                <button
                    type="button"
                    className="admin-refresh-button"
                    onClick={() => dashboardQuery.refetch()}
                >
                    <RefreshCw size={18} />

                    {t("إعادة المحاولة", "Retry")}
                </button>
            </div>
        );
    }

    const data = dashboardQuery.data;

    const mainStats = [
        {
            title: t("إجمالي المستخدمين", "Total users"),
            section: "users",
            value: dashboardCount(data.users.total),
            icon: Users,
            description: t(
                `${dashboardCount(data.users.active)} مستخدم فعال`,
                `${dashboardCount(data.users.active)} active users`
            ),
        },
        {
            title: t("العملاء", "Customers"),
            section: "customers",
            value: dashboardCount(data.customers.total),
            icon: UserRound,
            tone: "blue",
            description: t(
                `${dashboardCount(data.customers.individual)} عميل فردي`,
                `${dashboardCount(data.customers.individual)} individual customers`
            ),
        },
        {
            title: t("المؤسسات", "Organizations"),
            section: "organizations",
            value: dashboardCount(data.organizations.total),
            icon: Building2,
            tone: "purple",
            description: t(
                `${dashboardCount(data.organizations.verified)} مؤسسة موثقة`,
                `${dashboardCount(data.organizations.verified)} verified organizations`
            ),
        },
        {
            title: t("الشركاء", "Partners"),
            section: "partners",
            value: dashboardCount(data.partners.total),
            icon: Handshake,
            tone: "orange",
            description: t(
                `${dashboardCount(data.partners.active)} شريك فعال`,
                `${dashboardCount(data.partners.active)} active partners`
            ),
        },
        {
            title: t("طلبات التوثيق", "Verification requests"),
            section: "verification",
            value: dashboardCount(data.verification.total),
            icon: ShieldCheck,
            tone: "blue",
            description: t(
                `${dashboardCount(data.verification.under_review)} قيد المراجعة`,
                `${dashboardCount(data.verification.under_review)} under review`
            ),
        },
        {
            title: t("الخبراء الزراعيون", "Agricultural experts"),
            section: "experts",
            value: dashboardCount(data.experts.total),
            icon: GraduationCap,
            description: t(
                `${dashboardCount(data.experts.verified)} خبير موثق`,
                `${dashboardCount(data.experts.verified)} verified experts`
            ),
        },
        {
            title: t("الموظفون", "Employees"),
            section: "workforce",
            value: dashboardCount(data.workforce.employees),
            icon: BriefcaseBusiness,
            tone: "purple",
            description: t(
                `${dashboardCount(data.workforce.active_employees)} موظف فعال`,
                `${dashboardCount(data.workforce.active_employees)} active employees`
            ),
        },
        {
            title: t("أنشطة الشركاء", "Partner activities"),
            section: "partners",
            value: dashboardCount(data.partners.activities),
            icon: Layers,
            tone: "orange",
            description: t(
                `${dashboardCount(data.partners.approved_activities)} نشاط معتمد`,
                `${dashboardCount(data.partners.approved_activities)} approved activities`
            ),
        },
    ];

    const workforceStats = [
        {
            title: t("الأقسام الإدارية", "Departments"),
            section: "workforce",
            value: dashboardCount(data.workforce.departments),
            icon: Network,
        },
        {
            title: t("المناصب الوظيفية", "Positions"),
            section: "workforce",
            value: dashboardCount(data.workforce.positions),
            icon: BriefcaseBusiness,
            tone: "blue",
        },
        {
            title: t("الموظفون الفعالون", "Active employees"),
            section: "workforce",
            value: dashboardCount(data.workforce.active_employees),
            icon: UserCheck,
        },
        {
            title: t("ملفات الخبراء المنشورة", "Published expert profiles"),
            section: "experts",
            value: dashboardCount(data.experts.published),
            icon: Globe,
            tone: "purple",
        },
    ];

    return (
        <div className="admin-dashboard">
            <header className="admin-dashboard-header">
                <div>
                    <div className="admin-dashboard-eyebrow">
                        <LayoutDashboard size={18} />

                        {t(
                            "الإدارة المركزية",
                            "Central Administration"
                        )}
                    </div>

                    <h1>
                        {t(
                            "لوحة تحكم خضراء",
                            "KHADRA Administration Dashboard"
                        )}
                    </h1>

                    <p>
                        {t(
                            "نظرة شاملة على المنصة والعمليات الإدارية.",
                            "Overview of platform and administrative operations."
                        )}
                    </p>
                </div>

                <button
                    type="button"
                    className="admin-refresh-button"
                    disabled={dashboardQuery.isFetching}
                    onClick={() => dashboardQuery.refetch()}
                >
                    <RefreshCw
                        size={18}
                        className={
                            dashboardQuery.isFetching
                                ? "animate-spin"
                                : ""
                        }
                    />

                    {t("تحديث البيانات", "Refresh data")}
                </button>
            </header>

            <div className="admin-last-update">
                <Clock size={15} />

                {t("آخر تحديث:", "Last updated:")}

                {" "}

                {formatDashboardTimestamp(
                    data.generated_at,
                    ar ? "ar-JO" : "en-US"
                )}
            </div>

            <div className="admin-stats-grid">
                {mainStats.filter(item => sectionAvailable(data, item.section)).map((item) => (
                    <AdminStatCard
                        key={item.title}
                        {...item}
                    />
                ))}
            </div>

            <AdminDashboardCharts data={data} />

            {Object.values(data.section_availability ?? {}).includes("unavailable") && (
                <div className="kh-dashboard-availability" role="status">
                    {t(
                        "بعض الإحصائيات غير متاحة حاليا. بقية لوحة الإدارة تعمل بشكل طبيعي.",
                        "Some statistics are unavailable. Other dashboard sections remain operational."
                    )}
                </div>
            )}

            <AdminOperationalMetrics data={data} />

            <AdminWorkQueue data={data} />

            <section>
                <div className="admin-section-heading">
                    <h2>
                        {t(
                            "الإدارة والكوادر المهنية",
                            "Administration and professional workforce"
                        )}
                    </h2>
                </div>

                <div className="admin-stats-grid">
                    {workforceStats.filter(item => sectionAvailable(data, item.section)).map((item) => (
                        <AdminStatCard
                            key={item.title}
                            {...item}
                        />
                    ))}
                </div>
            </section>
        </div>
    );
}