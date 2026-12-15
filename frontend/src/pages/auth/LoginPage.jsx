import { useState } from "react";
import { Link, useLocation, useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { LoaderCircle, LogIn } from "lucide-react";

import AuthInput from "../../components/auth/AuthInput";
import FormError from "../../components/common/FormError";
import { useAuthStore } from "../../stores/authStore";
import { getFieldError } from "../../utils/apiErrors";
import { authenticatedDestination } from "../../utils/organizationInvitation";

export default function LoginPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";

    const navigate = useNavigate();
    const { state } = useLocation();

    const login = useAuthStore((state) => state.login);
    const loading = useAuthStore((state) => state.loading);
    const error = useAuthStore((state) => state.error);

    const [form, setForm] = useState({
        email: "",
        password: "",
        remember: false,
    });

    function update(field, value) {
        setForm((previous) => ({
            ...previous,
            [field]: value,
        }));
    }

    async function submit(event) {
        event.preventDefault();

        if (loading) return;

        try {
            const result = await login({
                email: form.email.trim(),
                password: form.password,
                remember: form.remember,
            });

            if (!result) return;

            navigate(
                result.requiresTwoFactor
                    ? "/auth/two-factor"
                    : authenticatedDestination(state),
                { replace: true, state }
            );
        } catch {
            // The authentication store exposes the API error.
        }
    }

    return (
        <>
            <h1 className="auth-title">
                {ar ? "أهلاً بعودتك" : "Welcome back"}
            </h1>

            <p className="auth-description">
                {ar
                    ? "سجل دخولك إلى حسابك في خضراء."
                    : "Sign in to your KHADRA account."}
            </p>

            <form className="auth-form" onSubmit={submit}>
                <FormError message={error?.message} />

                <AuthInput
                    label={ar ? "البريد الإلكتروني" : "Email address"}
                    type="email"
                    name="email"
                    dir="ltr"
                    autoComplete="email"
                    value={form.email}
                    maxLength={255}
                    required
                    onChange={(event) =>
                        update("email", event.target.value)
                    }
                    error={getFieldError(error?.errors, "email")}
                />

                <AuthInput
                    label={ar ? "كلمة المرور" : "Password"}
                    type="password"
                    name="password"
                    autoComplete="current-password"
                    value={form.password}
                    required
                    onChange={(event) =>
                        update("password", event.target.value)
                    }
                    error={getFieldError(error?.errors, "password")}
                />

                <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
                    <label className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            checked={form.remember}
                            onChange={(event) =>
                                update("remember", event.target.checked)
                            }
                        />

                        {ar ? "تذكرني" : "Remember me"}
                    </label>

                    <Link
                        to="/auth/forgot-password"
                        className="auth-link"
                    >
                        {ar ? "نسيت كلمة المرور؟" : "Forgot password?"}
                    </Link>
                </div>

                <button
                    type="submit"
                    disabled={loading}
                    className="auth-submit"
                >
                    {loading
                        ? <LoaderCircle size={20} className="animate-spin" />
                        : <LogIn size={20} />}

                    {ar ? "تسجيل الدخول" : "Sign in"}
                </button>

                <p className="text-center text-sm">
                    {ar ? "ليس لديك حساب؟ " : "Don't have an account? "}

                    <Link
                        to="/auth/register"
                        className="auth-link"
                    >
                        {ar ? "أنشئ حساباً" : "Create an account"}
                    </Link>
                </p>
            </form>
        </>
    );
}
