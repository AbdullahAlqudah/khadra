import { useState } from "react";
import {
    useQuery,
    useQueryClient,
} from "@tanstack/react-query";

import { useTranslation } from "react-i18next";
import { Link, useNavigate } from "react-router-dom";

import {
    Building2,
    Plus,
    Mail,
    ArrowUpRight,
} from "lucide-react";

import organizationService from "../../services/organizationService";

import OrganizationRegistrationForm from "../../components/organizations/OrganizationRegistrationForm";

import OrganizationInvitationForm from "../../components/organizations/OrganizationInvitationForm";

import Pagination from "../../components/common/Pagination";

import { normalizeApiError } from "../../utils/apiErrors";
import { useWorkspaceStore } from "../../stores/workspaceStore";

import "../../styles/onboarding.css";

export default function OrganizationsPage() {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const navigate = useNavigate();
    const queryClient = useQueryClient();

    const [page, setPage] = useState(1);
    const [mode, setMode] = useState(null);

    const organizations = useQuery({
        queryKey: ["account", "organizations", page],
        queryFn: () => organizationService.list(page),
    });

    const statusLabels = {
        active: t("نشطة", "Active"),
        pending: t("قيد الانتظار", "Pending"),
        suspended: t("موقوفة", "Suspended"),
        verified: t("موثقة", "Verified"),
        unverified: t("غير موثقة", "Unverified"),
        rejected: t("مرفوضة", "Rejected"),
    };

    async function refreshOrganizations() {
        useWorkspaceStore.getState().clear();

        await queryClient.invalidateQueries({
            queryKey: ["account", "organizations"],
        });
    }

    async function handleCreated(organization) {
        setMode(null);

        await refreshOrganizations();

        if (organization?.public_id) {
            navigate(
                `/account/organizations/${organization.public_id}`
            );
        }
    }

    async function handleAccepted(result) {
        setMode(null);

        await refreshOrganizations();

        if (result?.organization_public_id) {
            navigate(
                `/account/organizations/${result.organization_public_id}`
            );
        }
    }

    const items = organizations.data?.items || [];

    return (
        <div className="account-stack">
            <section className="account-panel">
                <div className="account-panel-heading">
                    <Building2 size={26} />

                    <div>
                        <h2>{t("مؤسساتي", "My organizations")}</h2>

                        <p>
                            {t(
                                "إدارة الشركات والمؤسسات المرتبطة بحسابك.",
                                "Manage organizations associated with your account."
                            )}
                        </p>
                    </div>
                </div>

                <div className="onboarding-actions">
                    <button
                        className="account-primary"
                        onClick={() =>
                            setMode(
                                mode === "create" ? null : "create"
                            )
                        }
                    >
                        <Plus size={19} />

                        {t("مؤسسة جديدة", "New organization")}
                    </button>

                    <button
                        className="account-secondary"
                        onClick={() =>
                            setMode(
                                mode === "invite" ? null : "invite"
                            )
                        }
                    >
                        <Mail size={19} />

                        {t("قبول دعوة", "Accept invitation")}
                    </button>
                </div>
            </section>

            {mode === "create" && (
                <section className="account-panel">
                    <h2 className="onboarding-title">
                        {t("تسجيل مؤسسة", "Register organization")}
                    </h2>

                    <OrganizationRegistrationForm
                        onCreated={handleCreated}
                        onCancel={() => setMode(null)}
                    />
                </section>
            )}

            {mode === "invite" && (
                <section className="account-panel">
                    <h2 className="onboarding-title">
                        {t("الانضمام إلى مؤسسة", "Join organization")}
                    </h2>

                    <OrganizationInvitationForm
                        onAccepted={handleAccepted}
                        onCancel={() => setMode(null)}
                    />
                </section>
            )}

            {organizations.isPending && (
                <section className="account-panel" role="status">
                    {t("جاري التحميل...", "Loading...")}
                </section>
            )}

            {organizations.isError && (
                <section className="account-panel">
                    <div className="account-error" role="alert">
                        {normalizeApiError(
                            organizations.error
                        ).message}
                    </div>

                    <button
                        className="account-secondary"
                        onClick={() => organizations.refetch()}
                    >
                        {t("إعادة المحاولة", "Retry")}
                    </button>
                </section>
            )}

            {organizations.isSuccess && !items.length && (
                <section className="account-panel onboarding-empty">
                    <Building2 size={45} />

                    <h3>
                        {t(
                            "لا توجد مؤسسات مرتبطة بحسابك",
                            "No organizations associated with your account"
                        )}
                    </h3>

                    <p>
                        {t(
                            "يمكنك تسجيل مؤسسة جديدة أو قبول دعوة.",
                            "Register a new organization or accept an invitation."
                        )}
                    </p>
                </section>
            )}

            {items.map((organization) => (
                <section
                    className="account-panel onboarding-organization"
                    key={organization.public_id}
                >
                    <div className="onboarding-icon">
                        <Building2 size={28} />
                    </div>

                    <div className="onboarding-organization-info">
                        <h3>
                            {organization.commercial_name ||
                                organization.legal_name}
                        </h3>

                        <p>{organization.legal_name}</p>

                        <p>{organization.business_email}</p>

                        <div className="onboarding-statuses">
                            <span
                                className={`onboarding-status ${organization.status}`}
                            >
                                {statusLabels[organization.status] ||
                                    organization.status}
                            </span>

                            <span
                                className={`onboarding-status ${organization.verification_status}`}
                            >
                                {statusLabels[
                                    organization.verification_status
                                ] || organization.verification_status}
                            </span>
                        </div>
                    </div>

                    <Link
                        className="account-secondary"
                        to={
                            `/account/organizations/${organization.public_id}`
                        }
                    >
                        {t("التفاصيل", "Details")}
                        <ArrowUpRight size={17} />
                    </Link>
                </section>
            ))}

            <Pagination
                meta={organizations.data?.meta}
                onChange={setPage}
                disabled={organizations.isFetching}
            />
        </div>
    );
}