import RoleOperationsPanel from "../../components/workforce/RoleOperationsPanel";
import SupplierManagementPanel from "../../components/partner/SupplierManagementPanel";
import CommercialWorkspace from "../../components/partner/CommercialWorkspace";
import BusinessReadiness from "../../components/partner/BusinessReadiness";
import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";

import {
    RefreshCw,
    Building2,
    CircleAlert,
} from "lucide-react";

import DashboardOverview from "../../components/dashboard/DashboardOverview";
import PartnerVerificationPanel from "../../components/partner/PartnerVerificationPanel";
import PartnerActivityProfiles from "../../components/partner/PartnerActivityProfiles";
import ExpertManagementPanel from "../../components/expert/ExpertManagementPanel";

import { useWorkspaceStore } from "../../stores/workspaceStore";
import { normalizeApiError } from "../../utils/apiErrors";

import "../../styles/account.css";
import "../../styles/verification.css";
import "../../styles/partner.css";
import "../../styles/expert.css";

export default function PartnerDashboard() {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const workspace = useWorkspaceStore(
        (state) => state.activeWorkspace
    );

    const loadWorkspaces = useWorkspaceStore(
        (state) => state.loadWorkspaces
    );

    const [refreshing, setRefreshing] = useState(false);
    const [error, setError] = useState("");

    useEffect(() => {
        function refreshVisibleWorkspace() {
            if (document.visibilityState === "visible") {
                loadWorkspaces().catch(() => {
                    // Store exposes the normalized request error.
                });
            }
        }

        window.addEventListener("focus", refreshVisibleWorkspace);

        return () => {
            window.removeEventListener("focus", refreshVisibleWorkspace);
        };
    }, [loadWorkspaces]);

    if (!workspace || workspace.type !== "partner") {
        return null;
    }

    const canManage =
        workspace.owner_type === "individual" ||
        (
            workspace.owner_type === "organization" &&
            ["owner", "manager"].includes(
                workspace.membership_role
            )
        );

    const partner = {
        public_id: workspace.public_id,
        partner_number: workspace.reference_number,
        verification_status: workspace.verification_status,
        status: workspace.status,
        name: workspace.name,
    };

    const activities = Array.isArray(workspace.activities)
        ? workspace.activities
        : [];

    const isExpert =
        workspace.owner_type === "individual" &&
        activities.some(
            (activity) =>
                activity.code === "agricultural_expert"
        );

    async function refresh() {
        if (refreshing) return;

        setRefreshing(true);
        setError("");

        try {
            await loadWorkspaces();
        } catch (failure) {
            setError(
                normalizeApiError(failure).message
            );
        } finally {
            setRefreshing(false);
        }
    }

    return (
        <div className="partner-dashboard-stack">
            <BusinessReadiness
                workspace={workspace}
                canManage={canManage}
            />
            <CommercialWorkspace
                workspace={workspace}
                canManage={canManage}
            />
            <SupplierManagementPanel
                workspace={workspace}
                canManage={canManage}
            />
            <RoleOperationsPanel workspace={workspace} canManage={canManage} />
            <DashboardOverview type="partner" />

            <div className="partner-dashboard-toolbar">
                <div>
                    <h2>
                        {t(
                            "إدارة حساب الشريك",
                            "Partner account management"
                        )}
                    </h2>

                    <p>
                        {t(
                            "متابعة حالة الحساب والأنشطة والتوثيق.",
                            "Manage account status, activities and verification."
                        )}
                    </p>
                </div>

                <button
                    type="button"
                    className="account-secondary"
                    disabled={refreshing}
                    onClick={refresh}
                >
                    <RefreshCw
                        size={18}
                        className={
                            refreshing ? "animate-spin" : ""
                        }
                    />

                    {refreshing
                        ? t("جاري التحديث...", "Refreshing...")
                        : t("تحديث البيانات", "Refresh data")}
                </button>
            </div>

            {error && (
                <div className="account-error" role="alert">
                    {error}
                </div>
            )}

            {!canManage && (
                <div className="dashboard-notice">
                    <CircleAlert size={20} />

                    <span>
                        {t(
                            "صلاحيتك الحالية تسمح بعرض بيانات الشريك دون تعديلها.",
                            "Your current membership allows viewing partner information without managing it."
                        )}
                    </span>
                </div>
            )}

            {workspace.organization_public_id && (
                <section className="account-panel">
                    <div className="account-panel-heading">
                        <Building2 size={26} />

                        <div>
                            <h2>
                                {t(
                                    "المؤسسة المرتبطة",
                                    "Associated organization"
                                )}
                            </h2>

                            <p>{workspace.name}</p>
                        </div>
                    </div>

                    <Link
                        className="account-secondary"
                        to={
                            `/account/organizations/${workspace.organization_public_id}`
                        }
                    >
                        {t(
                            "عرض بيانات المؤسسة",
                            "View organization"
                        )}
                    </Link>
                </section>
            )}

            <PartnerVerificationPanel
                key={partner.public_id}
                partner={partner}
                activities={activities}
                canManage={canManage}
            />

            <PartnerActivityProfiles
                partnerId={partner.public_id}
                activities={activities}
                canManage={canManage}
            />

            {isExpert && (
                <section id="kh-expert-profile" tabIndex={-1}
                    aria-label={t("ملف الخبير والمواعيد", "Expert profile and appointments")}>
                    <ExpertManagementPanel key={partner.public_id} />
                </section>
            )}
        </div>
    );
}