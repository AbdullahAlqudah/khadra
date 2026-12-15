import { useQuery } from "@tanstack/react-query";
import { Navigate, Outlet } from "react-router-dom";
import { useTranslation } from "react-i18next";

import { useAuthStore } from "../../stores/authStore";
import legalService from "../../services/legalService";
import PageLoader from "../common/PageLoader";
import FormError from "../common/FormError";
import { normalizeApiError } from "../../utils/apiErrors";

export default function LegalConsentGuard() {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";

    const user = useAuthStore((state) => state.user);

    const query = useQuery({
        queryKey: ["legal", "pending", user?.id],
        queryFn: async () => {
            const data = await legalService.pending();

            if (
                typeof data?.requires_action !== "boolean" ||
                !Array.isArray(data?.policies)
            ) {
                throw new Error("Invalid consent response.");
            }

            return data;
        },
        enabled: Boolean(user?.id),
        staleTime: 30000,
        retry: false,
        refetchOnMount: true,
    });

    if (query.isPending) {
        return <PageLoader />;
    }

    if (query.isError) {
        return (
            <main className="max-w-lg mx-auto p-8 space-y-4">
                <FormError
                    message={normalizeApiError(query.error).message}
                />

                <button
                    type="button"
                    className="auth-submit"
                    onClick={() => query.refetch()}
                >
                    {ar ? "إعادة المحاولة" : "Retry"}
                </button>
            </main>
        );
    }

    if (query.data.requires_action) {
        return <Navigate to="/legal/consents" replace />;
    }

    return <Outlet />;
}