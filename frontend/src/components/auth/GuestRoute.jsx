import { Navigate, Outlet, useLocation } from "react-router-dom";
import { useAuthStore } from "../../stores/authStore";
import { authenticatedDestination } from "../../utils/organizationInvitation";
import PageLoader from "../common/PageLoader";

export default function GuestRoute() {
    const { state } = useLocation();
    const status = useAuthStore((state) => state.status);

    const initialized = useAuthStore(
        (state) => state.initialized
    );

    if (!initialized) {
        return <PageLoader />;
    }

    if (status === "authenticated") {
        return <Navigate to={authenticatedDestination(state)} state={state} replace />;
    }

    if (status === "two_factor_required") {
        return <Navigate to="/auth/two-factor" state={state} replace />;
    }

    return <Outlet />;
}
