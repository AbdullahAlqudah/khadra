import { Link, useLocation, useNavigate } from "react-router-dom";
import { useQueryClient } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import OrganizationInvitationForm from "../../components/organizations/OrganizationInvitationForm";
import PageLoader from "../../components/common/PageLoader";
import { useAuthStore } from "../../stores/authStore";
import { useWorkspaceStore } from "../../stores/workspaceStore";
import { validInvitationToken } from "../../utils/organizationInvitation";
import "../../styles/onboarding.css";

export default function AcceptInvitationPage() {
    const { i18n } = useTranslation();
    const arabic = i18n.language.startsWith("ar");
    const { hash, state } = useLocation();
    const navigate = useNavigate();
    const queryClient = useQueryClient();
    const initialized = useAuthStore((auth) => auth.initialized);
    const status = useAuthStore((auth) => auth.status);
    const user = useAuthStore((auth) => auth.user);
    const token = new URLSearchParams(hash.slice(1)).get("token")
        ?? state?.invitationToken;

    if (!initialized) return <PageLoader />;

    if (!validInvitationToken(token)) {
        return (
            <>
                <p role="alert">
                    {arabic ? "رابط الدعوة غير صالح." : "This invitation link is invalid."}
                </p>
                <Link to="/account/organizations" className="auth-link">
                    {arabic ? "مؤسساتي" : "My organizations"}
                </Link>
            </>
        );
    }

    if (status !== "authenticated") {
        return (
            <>
                <h1 className="auth-title">
                    {arabic ? "دعوة للانضمام إلى مؤسسة" : "Organization invitation"}
                </h1>
                <p className="auth-description">
                    {arabic
                        ? "سجّل الدخول بالبريد الإلكتروني الذي تلقّيت الدعوة عليه."
                        : "Sign in using the email address that received the invitation."}
                </p>
                <Link
                    to={status === "two_factor_required" ? "/auth/two-factor" : "/auth/login"}
                    state={{ invitationToken: token }}
                    replace
                    className="auth-link"
                >
                    {arabic ? "متابعة" : "Continue"}
                </Link>
            </>
        );
    }

    async function accepted(result) {
        useWorkspaceStore.getState().clear();
        await queryClient.invalidateQueries({ queryKey: ["account", "organizations"] });
        const id = result?.organization_public_id;
        navigate(id ? `/account/organizations/${id}` : "/account/organizations", {
            replace: true,
        });
    }

    return (
        <>
            <h1 className="auth-title">
                {arabic ? "قبول دعوة مؤسسة" : "Accept organization invitation"}
            </h1>
            <p className="auth-description" dir="auto">{user?.email}</p>
            <OrganizationInvitationForm
                key={token}
                initialToken={token}
                onAccepted={accepted}
                onCancel={() => navigate("/account/organizations", { replace: true })}
            />
        </>
    );
}
