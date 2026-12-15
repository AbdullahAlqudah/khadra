import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { KeyRound } from "lucide-react";

import AuthInput from "../../components/auth/AuthInput";
import AuthSubmit from "../../components/auth/AuthSubmit";
import FormError from "../../components/common/FormError";
import useApiForm from "../../hooks/useApiForm";
import authService from "../../services/authService";
import { getFieldError } from "../../utils/apiErrors";

export default function ForgotPasswordPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";

    const form = useApiForm({
        email: "",
    });

    async function submit(event) {
        event.preventDefault();

        await form.execute(
            (values) =>
                authService.forgotPassword(values.email.trim()),
            ar
                ? "إذا كان البريد مسجلاً لدينا، فسيتم إرسال رابط استعادة كلمة المرور."
                : "If the email is registered, a password reset link will be sent."
        );
    }

    return (
        <>
            <KeyRound size={44} className="text-green-700 mb-5" />

            <h1 className="auth-title">
                {ar ? "نسيت كلمة المرور؟" : "Forgot password?"}
            </h1>

            <p className="auth-description">
                {ar
                    ? "أدخل بريدك الإلكتروني لاستعادة حسابك."
                    : "Enter your email address to recover your account."}
            </p>

            <form className="auth-form" onSubmit={submit}>
                <FormError message={form.error?.message} />

                {form.success && (
                    <div
                        role="status"
                        className="rounded-xl bg-green-50 p-4 text-sm text-green-800"
                    >
                        {form.success}
                    </div>
                )}

                <AuthInput
                    label={ar ? "البريد الإلكتروني" : "Email address"}
                    type="email"
                    name="email"
                    value={form.values.email}
                    onChange={(event) =>
                        form.update("email", event.target.value)
                    }
                    error={getFieldError(
                        form.error?.errors,
                        "email"
                    )}
                    autoComplete="email"
                    maxLength={255}
                    dir="ltr"
                    required
                />

                <AuthSubmit loading={form.loading}>
                    {ar ? "إرسال رابط الاستعادة" : "Send reset link"}
                </AuthSubmit>

                <Link
                    to="/auth/login"
                    className="auth-link text-center text-sm"
                >
                    {ar ? "العودة لتسجيل الدخول" : "Back to sign in"}
                </Link>
            </form>
        </>
    );
}