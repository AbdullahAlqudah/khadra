import { Navigate, Outlet, useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useAuthStore } from "../../stores/authStore";
import { useWorkspaceStore } from "../../stores/workspaceStore";
import PageLoader from "../common/PageLoader";
import FormError from "../common/FormError";

export default function ProtectedRoute({
    workspaceType = null,
    requireOperational = false,
}) {
    const { i18n } = useTranslation();
    const location = useLocation();

    const isArabic = i18n.language.startsWith("ar");

    const status = useAuthStore((state) => state.status);
    const initialized = useAuthStore(
        (state) => state.initialized
    );

    const error = useAuthStore((state) => state.error);

    const workspace = useWorkspaceStore(
        (state) => state.activeWorkspace
    );

    if (!initialized) {
        return <PageLoader />;
    }

    if (status === "unavailable") {
        return (
            <main className="max-w-lg mx-auto p-8">
                <FormError message={error?.message} />

                <button
                    type="button"
                    className="mt-4 rounded-lg bg-green-700 px-5 py-3 text-white"
                    onClick={() => window.location.reload()}
                >
                    {isArabic ? "إعادة المحاولة" : "Retry"}
                </button>
            </main>
        );
    }

    if (status === "two_factor_required") {
        return <Navigate to="/auth/two-factor" replace />;
    }

    if (status !== "authenticated") {
        return <Navigate to="/auth/login" replace />;
    }

    if (workspaceType && !workspace) {
        return <Navigate
            to="/workspaces"
            replace
            state={{
                returnTo: location.pathname + location.search + location.hash,
                workspaceType,
            }}
        />;
    }

    if (
        workspaceType &&
        workspace?.type !== workspaceType
    ) {
        return <Navigate
            to="/workspaces"
            replace
            state={{
                returnTo: location.pathname + location.search + location.hash,
                workspaceType,
            }}
        />;
    }

    if (
        requireOperational &&
        workspace?.operational !== true
    ) {
        return <Navigate to="/forbidden" replace />;
    }

    return <Outlet />;
}