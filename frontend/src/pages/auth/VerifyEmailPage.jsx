import { Link, useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { MailCheck } from "lucide-react";

import AuthInput from "../../components/auth/AuthInput";
import AuthSubmit from "../../components/auth/AuthSubmit";
import FormError from "../../components/common/FormError";
import useApiForm from "../../hooks/useApiForm";
import authService from "../../services/authService";

export default function VerifyEmailPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";

    const location = useLocation();

    const form = useApiForm({
        email: location.state?.email || "",
    });

    async function submit(event) {
        event.preventDefault();

        await form.execute(
            (values) =>
                authService.resendVerification(
                    values.email.trim()
                ),
            ar
                ? "إذا كان الحساب بحاجة إلى التحقق، فسيتم إرسال رابط جديد."
                : "If the account requires verification, a new link will be sent."
        );
    }

    return (
        <>
            <div className="w-20 h-20 rounded-2xl bg-green-50 flex items-center justify-center mb-6">
                <MailCheck
                    size={42}
                    className="text-green-700"
                />
            </div>

            <h1 className="auth-title">
                {ar ? "تحقق من بريدك الإلكتروني" : "Verify your email"}
            </h1>

            <p className="auth-description">
                {ar
                    ? "افتح رسالة التحقق واضغط على الرابط لتفعيل حسابك، ثم سجل الدخول."
                    : "Open the verification email and follow the link to activate your account, then sign in."}
            </p>

            <form className="auth-form" onSubmit={submit}>
                <FormError message={form.error?.message} />

                {form.success && (
                    <div
                        role="status"
                        className="rounded-xl bg-green-50 p-4 text-green-800 text-sm"
                    >
                        {form.success}
                    </div>
                )}

                <AuthInput
                    label={ar ? "البريد الإلكتروني" : "Email address"}
                    type="email"
                    value={form.values.email}
                    onChange={(event) =>
                        form.update("email", event.target.value)
                    }
                    autoComplete="email"
                    dir="ltr"
                    required
                />

                <AuthSubmit loading={form.loading}>
                    {ar ? "إعادة إرسال رابط التحقق" : "Resend verification link"}
                </AuthSubmit>

                <Link
                    to="/auth/login"
                    className="auth-link text-center"
                >
                    {ar ? "الانتقال لتسجيل الدخول" : "Continue to sign in"}
                </Link>
            </form>
        </>
    );
}