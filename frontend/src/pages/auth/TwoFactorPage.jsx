import { useState } from "react";
import { Navigate, useLocation, useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { ShieldCheck, LoaderCircle } from "lucide-react";

import AuthInput from "../../components/auth/AuthInput";
import FormError from "../../components/common/FormError";
import { useAuthStore } from "../../stores/authStore";
import { authenticatedDestination } from "../../utils/organizationInvitation";

export default function TwoFactorPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";

    const navigate = useNavigate();
    const { state } = useLocation();
    const destination = authenticatedDestination(state);

    const status = useAuthStore((state) => state.status);
    const complete = useAuthStore(
        (state) => state.completeTwoFactor
    );

    const loading = useAuthStore((state) => state.loading);
    const error = useAuthStore((state) => state.error);

    const [code, setCode] = useState("");
    const [recovery, setRecovery] = useState(false);

    if (status === "authenticated") {
        return <Navigate to={destination} state={state} replace />;
    }

    if (status !== "two_factor_required") {
        return <Navigate to="/auth/login" state={state} replace />;
    }

    async function submit(event) {
        event.preventDefault();

        if (loading) return;

        try {
            const user = await complete(
                recovery
                    ? { recovery_code: code.trim() }
                    : { code: code.trim() }
            );

            if (user) {
                navigate(destination, { replace: true, state });
            }
        } catch {
            // Errors are handled by the authentication store.
        }
    }

    return (
        <>
            <ShieldCheck
                size={48}
                className="text-green-700 mb-5"
            />

            <h1 className="auth-title">
                {ar ? "التحقق الثنائي" : "Two-factor authentication"}
            </h1>

            <p className="auth-description">
                {recovery
                    ? ar
                        ? "أدخل أحد رموز الاسترداد."
                        : "Enter one of your recovery codes."
                    : ar
                        ? "أدخل الرمز من تطبيق المصادقة."
                        : "Enter the code from your authenticator app."}
            </p>

            <form className="auth-form" onSubmit={submit}>
                <FormError message={error?.message} />

                <AuthInput
                    label={
                        recovery
                            ? ar ? "رمز الاسترداد" : "Recovery code"
                            : ar ? "رمز التحقق" : "Verification code"
                    }
                    value={code}
                    onChange={(event) => setCode(event.target.value)}
                    inputMode={recovery ? "text" : "numeric"}
                    autoComplete="one-time-code"
                    pattern={recovery ? undefined : "[0-9]{6}"}
                    maxLength={recovery ? 32 : 6}
                    dir="ltr"
                    required
                />

                <button
                    className="auth-submit"
                    type="submit"
                    disabled={loading}
                >
                    {loading && (
                        <LoaderCircle
                            size={20}
                            className="animate-spin"
                        />
                    )}

                    {ar ? "تحقق ومتابعة" : "Verify and continue"}
                </button>

                <button
                    type="button"
                    className="auth-link text-sm"
                    disabled={loading}
                    onClick={() => {
                        setRecovery(!recovery);
                        setCode("");
                    }}
                >
                    {recovery
                        ? ar ? "استخدام رمز التحقق" : "Use authenticator"
                        : ar ? "استخدام رمز الاسترداد" : "Use recovery code"}
                </button>
            </form>
        </>
    );
}
