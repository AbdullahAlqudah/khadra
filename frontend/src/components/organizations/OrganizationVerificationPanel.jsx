import FormDialog from "../ui/FormDialog";
import { useState } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { useNavigate, Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { ShieldCheck } from "lucide-react";

import VerificationRequestForm from "../verification/VerificationRequestForm";

export default function OrganizationVerificationPanel({
    organization,
    canManage,
}) {
    const { i18n } = useTranslation();
    const navigate = useNavigate();
    const queryClient = useQueryClient();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [creating, setCreating] = useState(false);

    const verified =
        organization.verification_status === "verified";

    async function handleCreated(request) {
        setCreating(false);

        await queryClient.invalidateQueries({
            queryKey: ["verification", "requests"],
        });

        if (request?.public_id) {
            navigate(
                `/account/verification/${request.public_id}`
            );
        }
    }

    return (
        <section className="account-panel">
            <div className="account-panel-heading">
                <ShieldCheck size={26} />

                <div>
                    <h2>
                        {t("توثيق المؤسسة", "Organization verification")}
                    </h2>

                    <p>
                        {t(
                            "إدارة التحقق من تسجيل المؤسسة ووثائقها الرسمية.",
                            "Manage verification of organization registration and official documents."
                        )}
                    </p>
                </div>
            </div>

            <div
                className={
                    verified
                        ? "account-success"
                        : "account-notice"
                }
            >
                {verified
                    ? t(
                        "المؤسسة موثقة.",
                        "The organization is verified."
                    )
                    : t(
                        "المؤسسة بحاجة إلى استكمال إجراءات التحقق.",
                        "The organization requires verification."
                    )}
            </div>

            <div className="account-notice">
                <strong>
                    {t("حالة التفعيل", "Activation status")}
                </strong>

                <p>{organization.status}</p>

                {verified && organization.status !== "active" && (
                    <p>
                        {t(
                            "تم التوثيق. بانتظار تفعيل المؤسسة من الإدارة.",
                            "Verification completed. Awaiting organization activation by administration."
                        )}
                    </p>
                )}

                {!verified && (
                    <p>
                        {t(
                            "يجب استكمال التوثيق قبل تفعيل المؤسسة.",
                            "Complete verification before organization activation."
                        )}
                    </p>
                )}
            </div>

            <div className="onboarding-actions">
                {canManage && !verified && !creating && (
                    <button
                        className="account-primary"
                        onClick={() => setCreating(true)}
                    >
                        {t(
                            "بدء توثيق المؤسسة",
                            "Start organization verification"
                        )}
                    </button>
                )}

                <Link
                    className="account-secondary"
                    to={`/account/verification?target_type=organization&target_public_id=${encodeURIComponent(organization.public_id)}`}
                >
                    {t(
                        "طلبات التحقق التي أنشأتها",
                        "My verification requests"
                    )}
                </Link>
            </div>

            {canManage && creating && (
                <FormDialog
                    ar={ar}
                    title={t(
                        "توثيق المؤسسة",
                        "Organization verification"
                    )}
                    onClose={() => setCreating(false)}
                >
                <VerificationRequestForm
                    target={{
                        type: "organization",

                        public_id: organization.public_id,

                        name:
                            organization.commercial_name ||
                            organization.legal_name,
                    }}
                    onCreated={handleCreated}
                    onCancel={() => setCreating(false)}
                />
                </FormDialog>
            )}
        </section>
    );
}