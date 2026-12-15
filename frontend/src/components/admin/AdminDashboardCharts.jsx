import { useTranslation } from "react-i18next";

import {
    ResponsiveContainer,
    BarChart,
    Bar,
    CartesianGrid,
    XAxis,
    YAxis,
    Tooltip,
    Legend,
    PieChart,
    Pie,
    Cell,
} from "recharts";

import {
    metricCount,
    sectionAvailable,
} from "../../utils/adminDashboardMetrics";

const COLORS = [
    "#2d6a4f",
    "#457b9d",
    "#d97706",
    "#7c3aed",
    "#dc2626",
    "#64748b",
    "#0891b2",
    "#94a3b8",
];

export default function AdminDashboardCharts({ data }) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const accounts = [
        ["users", t("المستخدمون", "Users")],
        ["customers", t("العملاء", "Customers")],
        ["organizations", t("المؤسسات", "Organizations")],
        ["partners", t("الشركاء", "Partners")],
    ]
        .filter(([section]) => sectionAvailable(data, section))
        .map(([section, name]) => ({
            name,
            total: metricCount(data[section]?.total),
            active: metricCount(data[section]?.active),
        }))
        .filter(item =>
            item.total !== null &&
            item.active !== null &&
            item.active <= item.total
        );

    const statuses = [
        ["approved", t("معتمدة", "Approved")],
        ["submitted", t("مقدمة", "Submitted")],
        ["under_review", t("قيد المراجعة", "Under review")],
        ["changes_requested", t("مطلوب تعديلات", "Changes requested")],
        ["rejected", t("مرفوضة", "Rejected")],
        ["expired", t("منتهية", "Expired")],
        ["draft", t("مسودة", "Draft")],
        ["cancelled", t("ملغاة", "Cancelled")],
    ];

    const verificationAllowed =
        sectionAvailable(data, "verification");

    const verification = verificationAllowed
        ? statuses.map(([key, name], index) => ({
            name,
            value: metricCount(data.verification?.[key]),
            color: COLORS[index],
        }))
        : [];

    const verificationTotal =
        metricCount(data?.verification?.total);

    const validVerification =
        verificationAllowed &&
        verificationTotal !== null &&
        verification.every(item => item.value !== null) &&
        verification.reduce((sum, item) => sum + item.value, 0)
            === verificationTotal;

    if (accounts.length === 0 && !verificationAllowed) {
        return null;
    }

    return (
        <div className="admin-charts-grid">

            {accounts.length > 0 && (
                <section className="admin-dashboard-panel">
                    <div className="admin-panel-heading">
                        <h3>
                            {t(
                                "الحسابات المسجلة والفعالة",
                                "Registered and active accounts"
                            )}
                        </h3>
                    </div>

                    <div className="kh-dashboard-chart">
                        <ResponsiveContainer width="100%" height={280}>
                            <BarChart data={accounts}>
                                <CartesianGrid strokeDasharray="3 3" />
                                <XAxis dataKey="name" />
                                <YAxis allowDecimals={false} />
                                <Tooltip />
                                <Legend />

                                <Bar
                                    dataKey="total"
                                    name={t("الإجمالي", "Total")}
                                    fill="#95b8a2"
                                    radius={[5, 5, 0, 0]}
                                    isAnimationActive={false}
                                />

                                <Bar
                                    dataKey="active"
                                    name={t("الفعال", "Active")}
                                    fill="#2d6a4f"
                                    radius={[5, 5, 0, 0]}
                                    isAnimationActive={false}
                                />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>

                    <div className="kh-chart-table-wrap">
                        <table className="kh-chart-table">
                            <thead>
                                <tr>
                                    <th>{t("النوع", "Type")}</th>
                                    <th>{t("الإجمالي", "Total")}</th>
                                    <th>{t("الفعال", "Active")}</th>
                                </tr>
                            </thead>

                            <tbody>
                                {accounts.map(item => (
                                    <tr key={item.name}>
                                        <th scope="row">{item.name}</th>
                                        <td>{item.total}</td>
                                        <td>{item.active}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            )}

            {verificationAllowed && (
                <section className="admin-dashboard-panel">
                    <div className="admin-panel-heading">
                        <h3>
                            {t(
                                "حالات طلبات التوثيق",
                                "Verification request statuses"
                            )}
                        </h3>
                    </div>

                    {!validVerification ? (
                        <p className="kh-dashboard-availability" role="status">
                            {t(
                                "بيانات التوزيع غير مكتملة.",
                                "Distribution data is incomplete."
                            )}
                        </p>
                    ) : verificationTotal === 0 ? (
                        <p className="kh-dashboard-availability">
                            {t(
                                "لا توجد طلبات توثيق.",
                                "No verification requests."
                            )}
                        </p>
                    ) : (
                        <div className="kh-dashboard-chart">
                            <ResponsiveContainer width="100%" height={280}>
                                <PieChart>
                                    <Pie
                                        data={verification.filter(item => item.value > 0)}
                                        dataKey="value"
                                        nameKey="name"
                                        innerRadius={55}
                                        outerRadius={95}
                                        isAnimationActive={false}
                                    >
                                        {verification
                                            .filter(item => item.value > 0)
                                            .map(item => (
                                                <Cell
                                                    key={item.name}
                                                    fill={item.color}
                                                />
                                            ))}
                                    </Pie>

                                    <Tooltip />
                                </PieChart>
                            </ResponsiveContainer>
                        </div>
                    )}

                    {validVerification && (
                        <div className="kh-chart-table-wrap">
                            <table className="kh-chart-table">
                                <thead>
                                    <tr>
                                        <th>{t("الحالة", "Status")}</th>
                                        <th>{t("العدد", "Count")}</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    {verification.map(item => (
                                        <tr key={item.name}>
                                            <th scope="row">
                                                <span
                                                    className="kh-chart-dot"
                                                    style={{ background: item.color }}
                                                    aria-hidden="true"
                                                />
                                                {item.name}
                                            </th>

                                            <td>{item.value}</td>
                                        </tr>
                                    ))}
                                </tbody>

                                <tfoot>
                                    <tr>
                                        <th>{t("الإجمالي", "Total")}</th>
                                        <td>{verificationTotal}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    )}
                </section>
            )}
        </div>
    );
}