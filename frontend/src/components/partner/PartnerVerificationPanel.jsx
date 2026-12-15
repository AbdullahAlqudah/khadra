import FormDialog from "../ui/FormDialog";
import { useState } from "react";
import { useNavigate, Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useQueryClient } from "@tanstack/react-query";

import {
    ShieldCheck,
    Sprout,
    CheckCircle,
    Clock,
} from "lucide-react";

import VerificationRequestForm from "../verification/VerificationRequestForm";

import "../../styles/account.css";
import "../../styles/onboarding.css";
import "../../styles/verification.css";

function localDate() {
    const now = new Date();

    const year = now.getFullYear();

    const month = String(
        now.getMonth() + 1
    ).padStart(2, "0");

    const day = String(
        now.getDate()
    ).padStart(2, "0");

    return `${year}-${month}-${day}`;
}

export default function PartnerVerificationPanel({
    partner,
    activities = [],
    canManage = false,
}) {
    const { i18n } = useTranslation();
    const navigate = useNavigate();
    const queryClient = useQueryClient();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [target, setTarget] = useState(null);

    const statuses = {
        verified: t("موثق", "Verified"),
        unverified: t("غير موثق", "Unverified"),
        pending: t("قيد الانتظار", "Pending"),
        approved: t("معتمد", "Approved"),
        rejected: t("مرفوض", "Rejected"),
        expired: t("منتهي الصلاحية", "Expired"),
        active: t("نشط", "Active"),
        inactive: t("غير نشط", "Inactive"),
        suspended: t("موقوف", "Suspended"),
    };

    function statusName(status) {
        return statuses[status] || status || "—";
    }

    function activityName(activity) {
        return ar
            ? activity.name_ar ||
                activity.name_en ||
                activity.code
            : activity.name_en ||
                activity.name_ar ||
                activity.code;
    }

    function requiresLicense(activity) {
        return [
            "supplier",
            "nursery",
            "service_provider",
        ].includes(activity.code);
    }

    function invalidLicense(activity) {
        if (
            requiresLicense(activity) &&
            !activity.license_expires_at
        ) {
            return true;
        }

        if (!activity.license_expires_at) {
            return false;
        }

        return (
            String(activity.license_expires_at)
                .slice(0, 10) < localDate()
        );
    }

    async function handleCreated(request) {
        setTarget(null);

        await queryClient.invalidateQueries({
            queryKey: ["verification", "requests"],
        });

        if (request?.public_id) {
            navigate(
                `/account/verification/${request.public_id}`
            );
        }
    }

    if (!partner?.public_id) {
        return null;
    }

    return (
        <section className="account-panel">
            <div className="account-panel-heading">
                <ShieldCheck size={28} />

                <div>
                    <h2>
                        {t(
                            "توثيق الشريك والأنشطة",
                            "Partner & activity verification"
                        )}
                    </h2>

                    <p>
                        {t(
                            "إدارة التحقق والتراخيص والموافقات.",
                            "Manage verification, licenses and approvals."
                        )}
                    </p>
                </div>
            </div>

            {/* Partner account */}

            <div className="partner-verification-card">
                <div>
                    <h3>
                        {t("حساب الشريك", "Partner account")}
                    </h3>

                    <p>{partner.partner_number}</p>

                    <p>
                        {t("حالة الحساب", "Account status")}
                        :{" "}
                        {statusName(partner.status)}
                    </p>

                    <p>
                        {t("حالة التحقق", "Verification")}
                        :{" "}
                        {statusName(
                            partner.verification_status
                        )}
                    </p>
                </div>

                {canManage &&
                    partner.verification_status !== "verified" && (
                        <button
                            type="button"
                            className="account-primary"
                            onClick={() =>
                                setTarget({
                                    type: "partner",
                                    public_id: partner.public_id,
                                    name:
                                        partner.name ||
                                        partner.partner_number,
                                })
                            }
                        >
                            {t(
                                "توثيق الشريك",
                                "Verify partner"
                            )}
                        </button>
                    )}
            </div>

            {/* Activities */}

            <div className="partner-activities-heading">
                <Sprout size={23} />

                <h3>
                    {t(
                        "الأنشطة المسجلة",
                        "Registered activities"
                    )}
                </h3>
            </div>

            {activities.length === 0 && (
                <div className="account-notice">
                    {t(
                        "لا توجد أنشطة مسجلة حالياً.",
                        "No registered activities."
                    )}
                </div>
            )}

            {activities.map((activity) => {
                const licenseInvalid =
                    invalidLicense(activity);

                const operational =
                    activity.operational === true;

                const needsVerification =
                    activity.verification_status !==
                        "verified" ||
                    licenseInvalid;

                return (
                    <div
                        className="partner-verification-card"
                        key={activity.public_id}
                    >
                        <div>
                            <h3>{activityName(activity)}</h3>

                            <div
                                className={
                                    `partner-operational-status ${
                                        operational
                                            ? "operational"
                                            : "limited"
                                    }`
                                }
                            >
                                {operational
                                    ? <CheckCircle size={16} />
                                    : <Clock size={16} />}

                                {operational
                                    ? t(
                                        "جاهز للعمل",
                                        "Operational"
                                    )
                                    : t(
                                        "وصول محدود",
                                        "Limited access"
                                    )}
                            </div>

                            <div className="partner-status-grid">
                                <div>
                                    <small>
                                        {t(
                                            "حالة النشاط",
                                            "Activity status"
                                        )}
                                    </small>

                                    <strong>
                                        {statusName(
                                            activity.status
                                        )}
                                    </strong>
                                </div>

                                <div>
                                    <small>
                                        {t(
                                            "التوثيق",
                                            "Verification"
                                        )}
                                    </small>

                                    <strong>
                                        {statusName(
                                            activity.verification_status
                                        )}
                                    </strong>
                                </div>

                                <div>
                                    <small>
                                        {t(
                                            "الموافقة",
                                            "Approval"
                                        )}
                                    </small>

                                    <strong>
                                        {statusName(
                                            activity.approval_status
                                        )}
                                    </strong>
                                </div>

                                {requiresLicense(activity) && (
                                    <div>
                                        <small>
                                            {t(
                                                "انتهاء الترخيص",
                                                "License expiry"
                                            )}
                                        </small>

                                        <strong>
                                            {activity.license_expires_at
                                                ? String(
                                                    activity.license_expires_at
                                                ).slice(0, 10)
                                                : t(
                                                    "غير متوفر",
                                                    "Not available"
                                                )}
                                        </strong>
                                    </div>
                                )}
                            </div>

                            {licenseInvalid && (
                                <p className="partner-license-warning">
                                    {t(
                                        "الترخيص المطلوب غير متوفر أو منتهي الصلاحية.",
                                        "The required license is missing or expired."
                                    )}
                                </p>
                            )}
                        </div>

                        {canManage && needsVerification && (
                            <button
                                type="button"
                                className="account-secondary"
                                onClick={() =>
                                    setTarget({
                                        type: "partner_activity",

                                        public_id:
                                            activity.public_id,

                                        name:
                                            activityName(activity),
                                    })
                                }
                            >
                                {licenseInvalid &&
                                    activity.license_expires_at
                                    ? t(
                                        "تجديد التوثيق",
                                        "Renew verification"
                                    )
                                    : t(
                                        "توثيق النشاط",
                                        "Verify activity"
                                    )}
                            </button>
                        )}
                    </div>
                );
            })}

            {/* Verification request form */}

            {canManage && target && (
                <FormDialog
                    ar={ar}
                    title={t(
                        "إنشاء طلب تحقق",
                        "Create verification request"
                    )}
                    onClose={() => setTarget(null)}
                >

                    <VerificationRequestForm
                        key={
                            `${target.type}:${target.public_id}`
                        }
                        target={target}
                        onCreated={handleCreated}
                        onCancel={() => setTarget(null)}
                    />
                </FormDialog>
            )}

            <Link
                to="/account/verification"
                className="account-secondary"
            >
                {t(
                    "طلبات التحقق التي أنشأتها",
                    "My verification requests"
                )}
            </Link>
        </section>
    );
}