import { registerBusiness } from "../../services/businessRegistrationService";
import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { Link, useNavigate, useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { LoaderCircle, UserPlus } from "lucide-react";

import AuthInput from "../../components/auth/AuthInput";
import FormError from "../../components/common/FormError";
import authService from "../../services/authService";
import legalService from "../../services/legalService";
import {
    normalizeApiError,
    getFieldError,
} from "../../utils/apiErrors";

export default function RegisterPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";
    const navigate = useNavigate();
    const [params] = useSearchParams();

    const [accountType, setAccountType] = useState(
        params.get("type") === "business"
            ? "business"
            : "customer"
    );

    const [form, setForm] = useState({
        name: "",
        email: "",
        phone: "",
        password: "",
        password_confirmation: "",
    });


    const [acceptanceRecords, setAcceptanceRecords] = useState({});


    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);
    const [reload, setReload] = useState(0);

    const policyQuery = useQuery({
        queryKey: [
            "registration-legal-policies",
            ar ? "ar" : "en",
            reload,
        ],

        queryFn: async () => {
            const data = await legalService.policies(
                ar ? "ar" : "en"
            );

            if (!Array.isArray(data)) {
                throw new Error("Invalid legal policies response.");
            }

            return data.filter(
                policy => policy.requires_acceptance
            );
        },

        retry: false,
        staleTime: 0,
        gcTime: 0,
        refetchOnWindowFocus: false,
    });

    const policies = policyQuery.data ?? [];

    const policiesLoading =
        policyQuery.isPending || policyQuery.isFetching;

    const policiesError = policyQuery.isError
        ? normalizeApiError(policyQuery.error)
        : null;

    function update(field, value) {
        setForm((previous) => ({
            ...previous,
            [field]: value,
        }));
    }

    const consentScope = `${ar ? "ar" : "en"}:${reload}`;

    const accepted = acceptanceRecords[consentScope] ?? {};

    function setAccepted(update) {
        setAcceptanceRecords(previous => {
            const current = previous[consentScope] ?? {};

            const next = typeof update === "function"
                ? update(current)
                : update;

            return {
                ...previous,
                [consentScope]: next,
            };
        });
    }

    const allAccepted = policies.every(
        (policy) =>
            accepted[policy.public_id] === policy.content_checksum
    );

    async function submit(event) {
        event.preventDefault();

        if (
            loading ||
            policiesLoading ||
            policiesError ||
            !allAccepted
        ) return;

        setError(null);

        if (form.password !== form.password_confirmation) {
            setError({
                message: ar
                    ? "كلمتا المرور غير متطابقتين."
                    : "Passwords do not match.",
            });

            return;
        }

        if (new TextEncoder().encode(form.password).length > 72) {
            setError({
                message: ar
                    ? "كلمة المرور تتجاوز الحد المسموح."
                    : "Password exceeds the allowed byte length.",
            });

            return;
        }

        setLoading(true);

        try {
            const register = accountType === "business"
                ? registerBusiness
                : (data) => authService.registerCustomer(data);

            await register({
                ...form,
                name: form.name.trim(),
                email: form.email.trim(),
                phone: form.phone.trim() || null,

                consents: policies.map((policy) => ({
                    policy_public_id: policy.public_id,
                    language: policy.language,
                    decision: "accepted",
                    content_checksum: policy.content_checksum,
                })),
            });

            navigate("/auth/verify-email", {
                replace: true,
                state: {
                    email: form.email.trim(),
                },
            });
        } catch (failure) {
            setError(normalizeApiError(failure));
        } finally {
            setLoading(false);
        }
    }

    const fields = [
        {
            name: "name",
            label: ar ? "الاسم الكامل" : "Full name",
            type: "text",
            autoComplete: "name",
            required: true,
            minLength: 2,
            maxLength: 150,
        },
        {
            name: "email",
            label: ar ? "البريد الإلكتروني" : "Email address",
            type: "email",
            autoComplete: "email",
            required: true,
            maxLength: 255,
            dir: "ltr",
        },
        {
            name: "phone",
            label: ar ? "رقم الهاتف (اختياري)" : "Phone (optional)",
            type: "tel",
            autoComplete: "tel",
            placeholder: "+9627XXXXXXXX",
            pattern: "\\+[1-9][0-9]{7,14}",
            dir: "ltr",
        },
        {
            name: "password",
            label: ar ? "كلمة المرور" : "Password",
            type: "password",
            autoComplete: "new-password",
            required: true,
            minLength: 12,
            maxLength: 72,
        },
        {
            name: "password_confirmation",
            label: ar ? "تأكيد كلمة المرور" : "Confirm password",
            type: "password",
            autoComplete: "new-password",
            required: true,
            minLength: 12,
            maxLength: 72,
        },
    ];

    return (
        <>
            <fieldset
                disabled={loading}
                className="mb-6 grid grid-cols-2 gap-3"
            >
                <legend className="mb-3 font-bold text-green-900">
                    {ar ? "اختر نوع حسابك" : "Choose your account type"}
                </legend>

                {[
                    {
                        value: "customer",
                        title: ar ? "حساب عميل" : "Customer",
                        description: ar
                            ? "شراء المنتجات وطلب الخدمات"
                            : "Shop and request services",
                        icon: "🛒",
                    },
                    {
                        value: "business",
                        title: ar ? "حساب أعمال" : "Business",
                        description: ar
                            ? "تاجر، مشتل، مورد أو مستشار"
                            : "Seller, nursery, supplier or expert",
                        icon: "🌱",
                    },
                ].map((option) => (
                    <label
                        key={option.value}
                        className={`cursor-pointer rounded-xl border-2 p-4 transition-colors ${
                            accountType === option.value
                                ? "border-green-600 bg-green-50"
                                : "border-gray-200 bg-white"
                        }`}
                    >
                        <input
                            type="radio"
                            name="accountType"
                            value={option.value}
                            checked={accountType === option.value}
                            onChange={() => {
                                setAccountType(option.value);
                                setError(null);
                            }}
                            className="accent-green-700"
                        />

                        <span className="block text-2xl my-2">
                            {option.icon}
                        </span>

                        <strong className="block text-green-900">
                            {option.title}
                        </strong>

                        <span className="block text-xs text-gray-600 mt-2">
                            {option.description}
                        </span>
                    </label>
                ))}
            </fieldset>

            <h1 className="auth-title">
                {ar ? "أنشئ حسابك" : "Create your account"}
            </h1>

            <p className="auth-description">
                {ar
                    ? "ابدأ رحلتك الزراعية مع خضراء."
                    : "Start your agricultural journey with KHADRA."}
            </p>

            <form className="auth-form" onSubmit={submit}>
                <FormError message={error?.message} />

                {fields.map((field) => (
                    <AuthInput
                        key={field.name}
                        {...field}
                        value={form[field.name]}
                        onChange={(event) =>
                            update(field.name, event.target.value)
                        }
                        error={getFieldError(error?.errors, field.name)}
                    />
                ))}

                <p className="text-xs text-gray-500 leading-6">
                    {ar
                        ? "12 حرفاً على الأقل، تشمل أحرفاً كبيرة وصغيرة وأرقاماً ورموزاً."
                        : "At least 12 characters, including uppercase, lowercase, numbers and symbols."}
                </p>

                {policiesLoading && (
                    <p role="status" className="text-sm">
                        {ar
                            ? "جاري تحميل السياسات..."
                            : "Loading legal policies..."}
                    </p>
                )}

                {policiesError && (
                    <>
                        <FormError message={policiesError.message} />

                        <button
                            type="button"
                            className="auth-link"
                            onClick={() => setReload((value) => value + 1)}
                        >
                            {ar ? "إعادة المحاولة" : "Retry"}
                        </button>
                    </>
                )}

                {policies.map((policy) => (
                    <section
                        className="auth-policy"
                        key={policy.public_id}
                    >
                        <h2 className="font-bold">
                            {policy.title}
                        </h2>

                        <div className="auth-policy-content">
                            {policy.content}
                        </div>

                        <label className="flex items-start gap-3 text-sm">
                            <input
                                type="checkbox"
                                required
                                checked={
                                    accepted[policy.public_id] ===
                                    policy.content_checksum
                                }
                                onChange={(event) =>
                                    setAccepted((previous) => ({
                                        ...previous,
                                        [policy.public_id]:
                                            event.target.checked
                                                ? policy.content_checksum
                                                : null,
                                    }))
                                }
                            />

                            {ar
                                ? "قرأت هذه السياسة وأوافق عليها."
                                : "I have read and accept this policy."}
                        </label>
                    </section>
                ))}

                <button
                    className="auth-submit"
                    type="submit"
                    disabled={
                        loading ||
                        policiesLoading ||
                        Boolean(policiesError) ||
                        !allAccepted
                    }
                >
                    {loading
                        ? <LoaderCircle size={20} className="animate-spin" />
                        : <UserPlus size={20} />}

                    {ar ? "إنشاء حساب" : "Create account"}
                </button>

                <p className="text-center text-sm">
                    {ar ? "لديك حساب بالفعل؟ " : "Already registered? "}

                    <Link to="/auth/login" className="auth-link">
                        {ar ? "تسجيل الدخول" : "Sign in"}
                    </Link>
                </p>
            </form>
        </>
    );
}