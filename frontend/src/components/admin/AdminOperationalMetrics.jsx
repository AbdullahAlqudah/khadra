import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";

import {
    Users,
    Building2,
    Handshake,
    Layers,
    ArrowUpRight,
    Activity,
} from "lucide-react";

import { useAuthStore } from "../../stores/authStore";

import {
    buildOperationalMetrics,
    sectionAvailable,
    formatMetric,
} from "../../utils/adminDashboardMetrics";

export default function AdminOperationalMetrics({ data }) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const locale = ar ? "ar-JO" : "en-US";
    const t = (a, e) => ar ? a : e;

    const user = useAuthStore(state => state.user);

    const has = permission =>
        Boolean(user?.permissions?.includes(permission));

    const metrics = buildOperationalMetrics(data);

    const items = [
        {
            id: "users",
            title: t("نسبة المستخدمين الفعالين", "Active user rate"),
            value: metrics.users,
            part: data?.users?.active,
            total: data?.users?.total,
            icon: Users,
            path: "/admin/users",
            allowed: has("users.view"),
        },
        {
            id: "organizations",
            title: t("نسبة المؤسسات الموثقة", "Organization verification rate"),
            value: metrics.organizations,
            part: data?.organizations?.verified,
            total: data?.organizations?.total,
            icon: Building2,
            path: "/admin/organizations",
            allowed: has("organizations.view"),
        },
        {
            id: "partners",
            title: t("نسبة الشركاء الفعالين", "Partner activation rate"),
            value: metrics.partners,
            part: data?.partners?.active,
            total: data?.partners?.total,
            icon: Handshake,
            path: "/admin/partners",
            allowed: has("partners.view"),
        },
        {
            id: "activities",
            title: t("نسبة الأنشطة المعتمدة", "Activity approval rate"),
            value: metrics.activities,
            part: data?.partners?.approved_activities,
            total: data?.partners?.activities,
            icon: Layers,
            path: "/admin/partners",
            allowed: has("partners.view"),
        },
    ].filter(item =>
        item.allowed &&
        sectionAvailable(
            data,
            item.id === "activities" ? "partners" : item.id
        )
    );

    if (items.length === 0) return null;

    const percent = new Intl.NumberFormat(locale, {
        style: "percent",
        maximumFractionDigits: 1,
    });

    return (
        <section className="admin-dashboard-panel">
            <div className="admin-panel-heading">
                <h3>
                    <Activity size={21} />
                    {t("مؤشرات الأداء التشغيلي", "Operational KPIs")}
                </h3>

                <p>
                    {t(
                        "مؤشرات التفعيل والتوثيق والاعتماد بناء على البيانات الحالية.",
                        "Activation, verification and approval metrics based on current data."
                    )}
                </p>
            </div>

            <div className="kh-operational-grid">
                {items.map(({ icon: Icon, ...item }) => (
                    <article
                        className="kh-operational-card"
                        key={item.id}
                    >
                        <div className="kh-operational-heading">
                            <span className="kh-operational-icon">
                                <Icon size={22} />
                            </span>

                            <Link
                                to={item.path}
                                aria-label={item.title}
                                className="kh-operational-link"
                            >
                                <ArrowUpRight size={19} />
                            </Link>
                        </div>

                        <h4>{item.title}</h4>

                        <strong className="kh-operational-value">
                            {item.value === null
                                ? "—"
                                : percent.format(item.value / 100)}
                        </strong>

                        {item.value !== null ? (
                            <progress
                                className="kh-operational-progress"
                                value={item.value}
                                max={100}
                                aria-label={item.title}
                            />
                        ) : (
                            <p className="kh-operational-unavailable">
                                {t(
                                    "لا تتوفر بيانات كافية لحساب النسبة.",
                                    "Insufficient data to calculate this rate."
                                )}
                            </p>
                        )}

                        <small>
                            {formatMetric(item.part, locale)}
                            {" / "}
                            {formatMetric(item.total, locale)}
                        </small>
                    </article>
                ))}
            </div>
        </section>
    );
}