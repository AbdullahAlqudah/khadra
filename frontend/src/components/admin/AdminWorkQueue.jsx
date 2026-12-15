import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";

import {
    ClipboardCheck,
    Users,
    Building2,
    Handshake,
    FileCheck,
    GraduationCap,
    Layers,
    ArrowUpRight,
    CheckCircle2,
} from "lucide-react";

import { useAuthStore } from "../../stores/authStore";

import {
    metricCount,
    sectionAvailable,
    formatMetric,
} from "../../utils/adminDashboardMetrics";

export default function AdminWorkQueue({ data }) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const locale = ar ? "ar-JO" : "en-US";
    const t = (a, e) => ar ? a : e;

    const user = useAuthStore(state => state.user);

    const has = permission =>
        Boolean(user?.permissions?.includes(permission));

    const queues = [
        {
            id: "verification",
            title: t("طلبات تحقق مقدمة", "Submitted verification requests"),
            count: data?.verification?.submitted,
            icon: FileCheck,
            path: "/admin/verifications",
            allowed: has("verifications.view"),
        },
        {
            id: "review",
            title: t("طلبات قيد المراجعة", "Requests under review"),
            count: data?.verification?.under_review,
            icon: ClipboardCheck,
            path: "/admin/verifications",
            allowed: has("verifications.view"),
        },
        {
            id: "organizations",
            title: t("مؤسسات قيد التفعيل", "Pending organizations"),
            count: data?.organizations?.pending,
            icon: Building2,
            path: "/admin/organizations",
            allowed: has("organizations.view"),
        },
        {
            id: "partners",
            title: t("شركاء قيد التفعيل", "Pending partners"),
            count: data?.partners?.pending,
            icon: Handshake,
            path: "/admin/partners",
            allowed: has("partners.view"),
        },
        {
            id: "activities",
            title: t("أنشطة تنتظر الاعتماد", "Pending activity approvals"),
            count: data?.partners?.pending_activities,
            icon: Layers,
            path: "/admin/partners",
            allowed: has("partners.view"),
        },
        {
            id: "experts",
            title: t("ملفات خبراء قيد الاعتماد", "Pending expert profiles"),
            count: data?.experts?.pending,
            icon: GraduationCap,
            path: "/admin/experts",
            allowed: has("verifications.approve"),
        },
        {
            id: "users",
            title: t("مستخدمون قيد التفعيل", "Pending users"),
            count: data?.users?.pending,
            icon: Users,
            path: "/admin/users",
            allowed: has("users.view"),
        },
    ]
        .filter(item => {
            const section = {
                review: "verification",
                activities: "partners",
            }[item.id] ?? item.id;

            return item.allowed && sectionAvailable(data, section);
        })
        .map(item => ({
            ...item,
            count: metricCount(item.count),
        }));

    const open = queues.filter(item =>
        item.count !== null && item.count > 0
    );

    const unavailable = queues.filter(item =>
        item.count === null
    );

    if (queues.length === 0) return null;

    return (
        <section className="admin-dashboard-panel">
            <div className="admin-panel-heading">
                <h3>
                    <ClipboardCheck size={22} />
                    {t("مركز متابعة العمليات", "Operational work queue")}
                </h3>

                <p>
                    {t(
                        "متابعة الحالات المفتوحة والانتقال إلى الأقسام المسؤولة عنها.",
                        "Monitor open cases and navigate to their management modules."
                    )}
                </p>
            </div>

            {open.length === 0 && unavailable.length === 0 && (
                <div className="kh-queue-empty" role="status">
                    <CheckCircle2 size={28} />

                    <span>
                        {t(
                            "لا توجد حالات معلقة ضمن المؤشرات المعروضة.",
                            "No pending cases in the displayed indicators."
                        )}
                    </span>
                </div>
            )}

            <div className="kh-work-queue">
                {[...open, ...unavailable].map(({ icon: Icon, ...item }) => (
                    <Link
                        key={item.id}
                        to={item.path}
                        className="kh-queue-row"
                    >
                        <span className="kh-queue-icon">
                            <Icon size={21} />
                        </span>

                        <span className="kh-queue-label">
                            <strong>{item.title}</strong>

                            <small>
                                {item.count === null
                                    ? t("البيانات غير متوفرة", "Data unavailable")
                                    : t("فتح قسم الإدارة", "Open management module")}
                            </small>
                        </span>

                        <strong className="kh-queue-count">
                            {formatMetric(item.count, locale)}
                        </strong>

                        <ArrowUpRight size={17} />
                    </Link>
                ))}
            </div>
        </section>
    );
}