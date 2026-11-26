import {
    Routes,
    Route,
    Navigate,
} from "react-router-dom";

import SystemHealthPage from "../pages/public/SystemHealthPage";

export default function AppRouter() {
    return (
        <Routes>

            <Route
                path="/"
                element={<SystemHealthPage />}
            />

            <Route
                path="/system-health"
                element={<SystemHealthPage />}
            />

            <Route
                path="*"
                element={
                    <Navigate to="/" replace />
                }
            />

        </Routes>
    );
}