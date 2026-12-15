import {
    Link,
    useNavigate,
    useSearchParams,
} from "react-router-dom";

import { useTranslation } from "react-i18next";
import { LockKeyhole } from "lucide-react";

import AuthInput from "../../components/auth/AuthInput";
import AuthSubmit from "../../components/auth/AuthSubmit";
import FormError from "../../components/common/FormError";
import useApiForm from "../../hooks/useApiForm";
import authService from "../../services/authService";
import { getFieldError } from "../../utils/apiErrors";

export default function ResetPasswordPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";

    const navigate = useNavigate();
    const [params] = useSearchParams();

    const token = params.get("token") || "";

    const form = useApiForm({
        email: params.get("email") || "",
        password: "",
        password_confirmation: "",
    });

    async function submit(event) {
        event.preventDefault();

        if (
            form.values.password !==
            form.values.password_confirmation
        ) {
            form.setError({
                message: ar
                    ? "كلمتا المرور غير متطابقتين."
                    : "Passwords do not match.",
            });

            return;
        }

        if (
            new TextEncoder()
                .encode(form.values.password).length > 72
        ) {
            form.setError({
                message: ar
                    ? "كلمة المرور طويلة جداً."
                    : "Password exceeds the allowed length.",
            });

            return;
        }

        const result = await form.execute((values) =>
            authService.resetPassword({
                ...values,
                email: values.email.trim(),
                token,
            })
        );

        if (result?.success) {
            navigate("/auth/login", {
                replace: true,
            });
        }
    }

    return (
        <>
            <LockKeyhole
                size={44}
                className="text-green-700 mb-5"
            />

            <h1 className="auth-title">
                {ar ? "كلمة مرور جديدة" : "New password"}
            </h1>

            <p className="auth-description">
                {ar
                    ? "اختر كلمة مرور قوية لحماية حسابك."
                    : "Choose a strong password to protect your account."}
            </p>

            {!token ? (
                <div className="space-y-4">
                    <FormError
                        message={
                            ar
                                ? "رابط الاستعادة غير صالح."
                                : "Invalid password reset link."
                        }
                    />

                    <Link
                        to="/auth/forgot-password"
                        className="auth-link"
                    >
                        {ar ? "طلب رابط جديد" : "Request a new link"}
                    </Link>
                </div>
            ) : (
                <form className="auth-form" onSubmit={submit}>
                    <FormError message={form.error?.message} />

                    <AuthInput
                        label={ar ? "البريد الإلكتروني" : "Email"}
                        type="email"
                        value={form.values.email}
                        onChange={(event) =>
                            form.update("email", event.target.value)
                        }
                        autoComplete="email"
                        dir="ltr"
                        required
                        error={getFieldError(
                            form.error?.errors,
                            "email"
                        )}
                    />

                    {[
                        {
                            name: "password",
                            label: ar
                                ? "كلمة المرور الجديدة"
                                : "New password",
                        },
                        {
                            name: "password_confirmation",
                            label: ar
                                ? "تأكيد كلمة المرور"
                                : "Confirm password",
                        },
                    ].map((field) => (
                        <AuthInput
                            key={field.name}
                            label={field.label}
                            type="password"
                            value={form.values[field.name]}
                            onChange={(event) =>
                                form.update(
                                    field.name,
                                    event.target.value
                                )
                            }
                            autoComplete="new-password"
                            minLength={12}
                            maxLength={72}
                            required
                            error={getFieldError(
                                form.error?.errors,
                                field.name
                            )}
                        />
                    ))}

                    <AuthSubmit loading={form.loading}>
                        {ar ? "حفظ كلمة المرور" : "Reset password"}
                    </AuthSubmit>
                </form>
            )}
        </>
    );
}