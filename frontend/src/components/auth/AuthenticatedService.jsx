import { Navigate, useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useAuthStore } from "../../stores/authStore";
import PageLoader from "../common/PageLoader";
import FormError from "../common/FormError";

export default function AuthenticatedService({ children }) {
    const status = useAuthStore(state => state.status);
    const initialized = useAuthStore(state => state.initialized);
    const error = useAuthStore(state => state.error);

    const location = useLocation();
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");

    if (!initialized || status === "idle") {
        return <PageLoader />;
    }

    if (status === "authenticated") {
        return children;
    }

    if (status === "two_factor_required") {
        return <Navigate to="/auth/two-factor" replace />;
    }

    if (status === "unavailable") {
        return (
            <main className="max-w-lg mx-auto p-8 space-y-4">
                <FormError message={error?.message} />

                <button
                    type="button"
                    className="account-primary"
                    onClick={() => window.location.reload()}
                >
                    {ar ? "إعادة المحاولة" : "Retry"}
                </button>
            </main>
        );
    }

    return (
        <Navigate
            to="/auth/login"
            state={{ from: location }}
            replace
        />
    );
}