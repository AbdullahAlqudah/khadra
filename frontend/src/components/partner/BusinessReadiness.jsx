import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
    ShieldCheck,
    Clock3,
    CircleAlert,
    Package,
    ArrowRight,
    Building2,
} from "lucide-react";

import { businessReadiness } from "../../utils/businessReadiness";
import "../../styles/business-readiness.css";

export default function BusinessReadiness({ workspace, canManage }) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const readiness = businessReadiness(workspace);

    const names = {
        partnerVerification: t("توثيق الشريك", "Partner verification"),
        partnerActivation: t("تفعيل الشريك", "Partner activation"),
        organizationVerification: t("توثيق المؤسسة", "Organization verification"),
        organizationActivation: t("تفعيل المؤسسة", "Organization activation"),
    };

    const statuses = {
        verified: t("موثق", "Verified"),
        active: t("مفعل", "Active"),
        approved: t("معتمد", "Approved"),
        pending: t("قيد الانتظار", "Pending"),
        unverified: t("غير موثق", "Unverified"),
        inactive: t("غير مفعل", "Inactive"),
        rejected: t("مرفوض", "Rejected"),
        suspended: t("موقوف", "Suspended"),
        expired: t("منتهي", "Expired"),
        under_review: t("قيد المراجعة", "Under review"),
    };

    function statusText(value) {
        return statuses[value] || value || t("غير متاح", "Unavailable");
    }

    function Status({ value, expected }) {
        const success = value === expected;

        return (
            <span className={`br-status ${success ? "br-ok" : "br-wait"}`}>
                {success
                    ? <ShieldCheck size={16} aria-hidden="true" />
                    : <Clock3 size={16} aria-hidden="true" />}
                {statusText(value)}
            </span>
        );
    }

    return (
        <section className="br-panel" aria-labelledby="business-readiness-title">
            <header className="br-header">
                <div>
                    <span className="br-eyebrow">KHADRA BUSINESS</span>

                    <h2 id="business-readiness-title">
                        {t("جاهزية حسابك التجاري", "Business readiness")}
                    </h2>

                    <p>
                        {t(
                            "تابع الاعتمادات واعرف الخطوة التالية لحسابك.",
                            "Track approvals and discover your next step."
                        )}
                    </p>
                </div>

                <ShieldCheck size={32} aria-hidden="true" />
            </header>

            <div className="br-progress">
                <div className="br-row">
                    <strong>
                        {t("اكتمال اعتماد الحساب", "Account approval progress")}
                    </strong>
                    <strong>{readiness.percentage}%</strong>
                </div>

                <progress
                    value={readiness.completed}
                    max={readiness.total}
                    aria-label={t("اكتمال الاعتماد", "Approval progress")}
                />

                <small>
                    {readiness.completed} / {readiness.total}
                    {" "}
                    {t("إجراءات مكتملة", "completed checks")}
                </small>
            </div>

            <div className="br-grid">
                {readiness.checks.map(check => (
                    <article className="br-card" key={check.key}>
                        <strong>{names[check.key]}</strong>
                        <Status
                            value={check.value}
                            expected={check.expected}
                        />
                    </article>
                ))}
            </div>

            <div className="br-next">
                <CircleAlert size={24} aria-hidden="true" />

                <div>
                    <strong>
                        {readiness.operational
                            ? t("الحساب مفعل", "Account activated")
                            : t("استكمال اعتماد الحساب", "Complete account approval")}
                    </strong>

                    <p>
                        {readiness.operational
                            ? t(
                                "يمكنك استخدام وظائف الأنشطة المعتمدة والمفعلة.",
                                "You can use approved and operational activities."
                            )
                            : t(
                                "راجع حالات التوثيق والتفعيل أدناه واستكمل الإجراءات المطلوبة.",
                                "Review verification and activation statuses and complete outstanding requirements."
                            )}
                    </p>
                </div>
            </div>

            <div className="br-actions">
                {canManage && (
                    <Link
                        to="/account/verification"
                        className="account-primary"
                    >
                        {t("متابعة التوثيق", "Track verification")}
                        <ArrowRight size={17} aria-hidden="true" />
                    </Link>
                )}

                {canManage && workspace.organization_public_id && (
                    <Link
                        to={`/account/organizations/${workspace.organization_public_id}`}
                        className="account-secondary"
                    >
                        <Building2 size={17} aria-hidden="true" />
                        {t("إدارة المؤسسة", "Manage organization")}
                    </Link>
                )}
            </div>

            <div className="br-row">
                <h3>{t("الأنشطة التجارية", "Business activities")}</h3>

                <small>
                    {readiness.operationalActivities.length}
                    {" / "}
                    {readiness.activities.length}
                    {" "}
                    {t("متاحة للعمل", "operational")}
                </small>
            </div>

            {readiness.activities.length === 0 && (
                <p className="br-empty">
                    {t("لا توجد أنشطة مسجلة.", "No registered activities.")}
                </p>
            )}

            <div className="br-grid">
                {readiness.activities.map(activity => (
                    <article className="br-card" key={activity.public_id}>
                        <div className="br-row">
                            <Package size={21} aria-hidden="true" />

                            <strong>
                                {(ar ? activity.name_ar : activity.name_en)
                                    || activity.code}
                            </strong>
                        </div>

                        <div className="br-row">
                            <span>{t("التوثيق", "Verification")}</span>
                            <Status value={activity.verification_status} expected="verified" />
                        </div>

                        <div className="br-row">
                            <span>{t("الموافقة", "Approval")}</span>
                            <Status value={activity.approval_status} expected="approved" />
                        </div>

                        <div className="br-row">
                            <span>{t("التفعيل", "Activation")}</span>
                            <Status value={activity.status} expected="active" />
                        </div>

                        {activity.license_expires_at && (
                            <small>
                                {t("انتهاء الرخصة: ", "License expiry: ")}
                                {String(activity.license_expires_at).slice(0, 10)}
                            </small>
                        )}

                        <div className={`br-status ${activity.operational ? "br-ok" : "br-wait"}`}>
                            {activity.operational
                                ? t("جاهز للعمل", "Ready to operate")
                                : t("غير جاهز للعمل", "Not operational")}
                        </div>

                        {activity.code === "supplier" && (
                            <small>
                                {t(
                                    "نشاط التوريد مستقل عن البيع المباشر في السوق.",
                                    "Supply is separate from marketplace selling."
                                )}
                            </small>
                        )}
                    </article>
                ))}
            </div>
        </section>
    );
}