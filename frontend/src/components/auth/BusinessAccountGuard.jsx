import { Navigate, Outlet } from "react-router-dom";
import { useAuthStore } from "../../stores/authStore";
import {
    hasBusinessAccountAccess,
} from "../../utils/workspaceAccessRules";

export default function BusinessAccountGuard() {
    const user = useAuthStore(state => state.user);
    const status = useAuthStore(state => state.status);

    if (status !== "authenticated") {
        return <Navigate to="/auth/login" replace />;
    }

    return hasBusinessAccountAccess(user?.roles)
        ? <Outlet />
        : <Navigate to="/forbidden" replace />;
}