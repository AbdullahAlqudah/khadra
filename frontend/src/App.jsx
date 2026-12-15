import { useEffect } from "react";
import { useQueryClient } from "@tanstack/react-query";

import AppRouter from "./routes/AppRouter";
import PageLoader from "./components/common/PageLoader";
import RouteErrorBoundary from "./components/common/RouteErrorBoundary";

import { useAuthStore } from "./stores/authStore";
import { useWorkspaceStore } from "./stores/workspaceStore";
import { installInterceptors } from "./services/installInterceptors";

import "./styles/auth.css";
import "./styles/experience.css";
import "./styles/platform-experience.css";
import RouteExperience from "./components/common/RouteExperience";

installInterceptors();

export default function App() {
    const queryClient = useQueryClient();

    const initialize = useAuthStore(
        (state) => state.initialize
    );

    const initialized = useAuthStore(
        (state) => state.initialized
    );

    useEffect(() => {
        const unsubscribeAuth = useAuthStore.subscribe(
            (current, previous) => {
                if (
                    current.user?.id !== previous.user?.id ||
                    current.status === "guest" &&
                    previous.status !== "guest"
                ) {
                    queryClient.clear();
                }
            }
        );

        const unsubscribeWorkspace = useWorkspaceStore.subscribe(
            (current, previous) => {
                if (
                    current.activeWorkspace?.key !==
                    previous.activeWorkspace?.key
                ) {
                    queryClient.clear();
                }
            }
        );

        initialize();

        return () => {
            unsubscribeAuth();
            unsubscribeWorkspace();
        };
    }, [initialize, queryClient]);

    if (!initialized) {
        return <PageLoader />;
    }

    return (
        <RouteErrorBoundary>
            <RouteExperience />
            <AppRouter />
        </RouteErrorBoundary>
    );
}
