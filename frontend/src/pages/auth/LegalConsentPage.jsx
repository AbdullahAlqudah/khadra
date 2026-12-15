import { useState } from "react";
import {
    useQuery,
    useQueryClient,
} from "@tanstack/react-query";

import { useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { FileCheck, LogOut } from "lucide-react";

import legalService from "../../services/legalService";
import { useAuthStore } from "../../stores/authStore";
import FormError from "../../components/common/FormError";
import PageLoader from "../../components/common/PageLoader";
import AuthSubmit from "../../components/auth/AuthSubmit";
import { normalizeApiError } from "../../utils/apiErrors";

export default function LegalConsentPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";
    const language = ar ? "ar" : "en";

    const navigate = useNavigate();
    const queryClient = useQueryClient();

    const user = useAuthStore((state) => state.user);
    const logout = useAuthStore((state) => state.logout);

    const [accepted, setAccepted] = useState({});
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    const query = useQuery({
        queryKey: ["legal", "consent-page", user?.id, language],

        queryFn: async () => {
            const pending = await legalService.pending();
            const current = await legalService.policies(language);

            if (
                !Array.isArray(pending?.policies) ||
                !Array.isArray(current)
            ) {
                throw new Error("Invalid legal policies response.");
            }

            return pending.policies.map((item) => {
                const policy = current.find(
                    (entry) =>
                        entry.public_id === item.public_id
                );

                if (!policy) {
                    throw new Error(
                        "Policy version changed or is unavailable."
                    );
                }

                return policy;
            });
        },

        retry: false,
        staleTime: 0,
    });

    const policies = query.data || [];

    const allAccepted = policies.every(
        (policy) =>
            accepted[policy.public_id] ===
            `${policy.language}:${policy.content_checksum}`
    );

    async function submit(event) {
        event.preventDefault();

        if (loading || !allAccepted) return;

        setLoading(true);
        setError(null);

        try {
            for (const policy of policies) {
                await legalService.record(policy.public_id, {
                    language: policy.language,
                    decision: "accepted",
                    content_checksum: policy.content_checksum,
                });
            }

            const remaining = await legalService.pending();

            await queryClient.invalidateQueries({
                queryKey: ["legal", "pending"],
            });

            if (remaining.requires_action === false) {
                navigate("/workspaces", { replace: true });
            } else {
                await query.refetch();
            }
        } catch (failure) {
            setError(normalizeApiError(failure));
        } finally {
            setLoading(false);
        }
    }

    async function signOut() {
        setLoading(true);

        try {
            await logout();
            queryClient.clear();

            navigate("/auth/login", { replace: true });
        } catch (failure) {
            setError(normalizeApiError(failure));
        } finally {
            setLoading(false);
        }
    }

    if (query.isPending) {
        return <PageLoader />;
    }

    return (
        <main className="min-h-screen bg-khadra-cream p-6 md:p-12">
            <section className="max-w-3xl mx-auto bg-white border border-gray-200 rounded-3xl p-6 md:p-10">
                <FileCheck
                    size={44}
                    className="text-green-700 mb-5"
                />

                <h1 className="auth-title">
                    {ar ? "السياسات والموافقات" : "Policies and consent"}
                </h1>

                <p className="auth-description">
                    {ar
                        ? "راجع السياسات المطلوبة قبل المتابعة."
                        : "Review the required policies before continuing."}
                </p>

                <FormError
                    message={
                        error?.message ||
                        (query.isError
                            ? normalizeApiError(query.error).message
                            : null)
                    }
                />

                {query.isError ? (
                    <button
                        type="button"
                        className="auth-link my-4"
                        onClick={() => query.refetch()}
                    >
                        {ar ? "إعادة المحاولة" : "Retry"}
                    </button>
                ) : (
                    <form className="auth-form" onSubmit={submit}>
                        {policies.map((policy) => (
                            <article
                                key={policy.public_id}
                                className="auth-policy"
                            >
                                <h2 className="font-bold text-lg">
                                    {policy.title}
                                </h2>

                                <p className="text-xs text-gray-500">
                                    {ar ? "الإصدار: " : "Version: "}
                                    {policy.version}
                                </p>

                                <div className="auth-policy-content">
                                    {policy.content}
                                </div>

                                <label className="flex items-start gap-3 text-sm">
                                    <input
                                        type="checkbox"
                                        required
                                        disabled={loading}
                                        checked={
                                            accepted[policy.public_id] ===
                                            `${policy.language}:${policy.content_checksum}`
                                        }
                                        onChange={(event) =>
                                            setAccepted((previous) => ({
                                                ...previous,
                                                [policy.public_id]:
                                                    event.target.checked
                                                        ? `${policy.language}:${policy.content_checksum}`
                                                        : null,
                                            }))
                                        }
                                    />

                                    {ar
                                        ? "قرأت السياسة وأوافق عليها."
                                        : "I have read and accept this policy."}
                                </label>
                            </article>
                        ))}

                        <AuthSubmit
                            loading={loading}
                            disabled={!allAccepted}
                        >
                            {ar ? "الموافقة والمتابعة" : "Accept and continue"}
                        </AuthSubmit>
                    </form>
                )}

                <button
                    type="button"
                    disabled={loading}
                    onClick={signOut}
                    className="flex items-center justify-center gap-2 w-full mt-6 text-red-700 text-sm"
                >
                    <LogOut size={18} />

                    {ar ? "تسجيل الخروج" : "Sign out"}
                </button>
            </section>
        </main>
    );
}