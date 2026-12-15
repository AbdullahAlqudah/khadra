import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";

import organizationService from "../../services/organizationService";
import referenceService from "../../services/referenceService";

import {
    partnerActivities,
} from "../../services/partnerService";

import { normalizeApiError } from "../../utils/apiErrors";

const initialForm = {
    legal_name: "",
    commercial_name: "",
    registration_number: "",
    tax_number: "",
    legal_structure: "",
    country_id: "",
    business_email: "",
    business_phone: "",
    organization_kind: "company",
    register_as_customer: true,
    register_as_partner: false,
    activities: [],
};

export default function OrganizationRegistrationForm({
    onCreated,
    onCancel,
}) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [form, setForm] = useState(initialForm);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");

    const countries = useQuery({
        queryKey: ["reference", "countries"],
        queryFn: referenceService.countries,
    });

    function update(field, value) {
        setForm((previous) => ({
            ...previous,
            [field]: value,
        }));
    }

    function toggleActivity(code) {
        setForm((previous) => ({
            ...previous,

            activities: previous.activities.includes(code)
                ? previous.activities.filter(
                    (item) => item !== code
                )
                : [...previous.activities, code],
        }));
    }

    async function submit(event) {
        event.preventDefault();

        if (busy) return;

        setError("");

        if (
            !form.register_as_customer &&
            !form.register_as_partner
        ) {
            setError(t(
                "اختر نوع حساب واحداً على الأقل.",
                "Select at least one account type."
            ));

            return;
        }

        if (
            form.register_as_partner &&
            !form.activities.length
        ) {
            setError(t(
                "اختر نشاطاً واحداً على الأقل للشركة.",
                "Select at least one company activity."
            ));

            return;
        }

        const payload = {
            legal_name: form.legal_name.trim(),

            commercial_name:
                form.commercial_name.trim() || null,

            registration_number:
                form.registration_number.trim(),

            tax_number:
                form.tax_number.trim() || null,

            legal_structure:
                form.legal_structure.trim() || null,

            country_id: Number(form.country_id),

            business_email:
                form.business_email.trim(),

            business_phone:
                form.business_phone.trim() || null,

            organization_kind: "company",

            register_as_customer:
                form.register_as_customer,

            register_as_partner:
                form.register_as_partner,
        };

        if (form.register_as_partner) {
            payload.activities = form.activities;
        }

        setBusy(true);

        try {
            const organization =
                await organizationService.create(payload);

            onCreated?.(organization);
        } catch (exception) {
            const normalized = normalizeApiError(exception);

            const messages = Object.values(
                normalized.errors || {}
            ).flat();

            setError(
                messages.length
                    ? messages.join(" — ")
                    : normalized.message
            );
        } finally {
            setBusy(false);
        }
    }

    const fields = [
        {
            name: "legal_name",
            label: t("الاسم القانوني", "Legal name"),
            required: true,
            maxLength: 255,
        },
        {
            name: "commercial_name",
            label: t("الاسم التجاري", "Commercial name"),
            maxLength: 255,
        },
        {
            name: "registration_number",
            label: t("رقم تسجيل الشركة", "Registration number"),
            required: true,
            maxLength: 100,
        },
        {
            name: "tax_number",
            label: t("الرقم الضريبي", "Tax number"),
            maxLength: 100,
        },
        {
            name: "legal_structure",
            label: t("الشكل القانوني", "Legal structure"),
            maxLength: 50,
        },
        {
            name: "business_email",
            label: t("البريد الإلكتروني للشركة", "Business email"),
            type: "email",
            required: true,
            maxLength: 255,
        },
        {
            name: "business_phone",
            label: t("هاتف الشركة", "Business phone"),
            type: "tel",
            placeholder: "+962790000000",
            maxLength: 16,
        },
    ];

    return (
        <form className="account-form" onSubmit={submit}>
            {error && (
                <div className="account-error" role="alert">
                    {error}
                </div>
            )}

            <div className="account-grid">
                {fields.map((field) => (
                    <label
                        className="account-field"
                        key={field.name}
                    >
                        <span>
                            {field.label}
                            {field.required ? " *" : ""}
                        </span>

                        <input
                            type={field.type || "text"}
                            required={field.required}
                            maxLength={field.maxLength}
                            placeholder={field.placeholder}
                            value={form[field.name]}
                            disabled={busy}
                            onChange={(event) =>
                                update(
                                    field.name,
                                    event.target.value
                                )
                            }
                        />
                    </label>
                ))}

                <label className="account-field">
                    <span>{t("الدولة", "Country")} *</span>

                    <select
                        required
                        value={form.country_id}
                        disabled={busy || countries.isPending}
                        onChange={(event) =>
                            update("country_id", event.target.value)
                        }
                    >
                        <option value="">
                            {countries.isPending
                                ? t("جاري التحميل...", "Loading...")
                                : t("اختر الدولة", "Select country")}
                        </option>

                        {(countries.data || []).map((country) => (
                            <option
                                key={country.id}
                                value={country.id}
                            >
                                {ar
                                    ? country.name_ar
                                    : country.name_en}
                            </option>
                        ))}
                    </select>
                </label>
            </div>

            {countries.isError && (
                <div className="account-error">
                    {normalizeApiError(countries.error).message}

                    <button
                        type="button"
                        className="account-secondary"
                        onClick={() => countries.refetch()}
                    >
                        {t("إعادة المحاولة", "Retry")}
                    </button>
                </div>
            )}

            <div className="account-section-heading">
                <h3>
                    {t("نوع حساب المؤسسة", "Organization account type")}
                </h3>
            </div>

            <label className="account-toggle">
                <span>
                    {t(
                        "عميل — شراء المنتجات وطلب الخدمات",
                        "Customer — purchase products and request services"
                    )}
                </span>

                <input
                    type="checkbox"
                    checked={form.register_as_customer}
                    disabled={busy}
                    onChange={(event) =>
                        update(
                            "register_as_customer",
                            event.target.checked
                        )
                    }
                />
            </label>

            <label className="account-toggle">
                <span>
                    {t(
                        "شريك — تقديم المنتجات والخدمات",
                        "Partner — provide products and services"
                    )}
                </span>

                <input
                    type="checkbox"
                    checked={form.register_as_partner}
                    disabled={busy}
                    onChange={(event) =>
                        update(
                            "register_as_partner",
                            event.target.checked
                        )
                    }
                />
            </label>

            {form.register_as_partner && (
                <>
                    <div className="account-section-heading">
                        <h3>
                            {t("أنشطة المؤسسة", "Organization activities")}
                        </h3>
                    </div>

                    {partnerActivities.map((activity) => (
                        <label
                            key={activity.code}
                            className="account-toggle"
                        >
                            <span>
                                {ar ? activity.ar : activity.en}
                            </span>

                            <input
                                type="checkbox"
                                checked={
                                    form.activities.includes(
                                        activity.code
                                    )
                                }
                                disabled={busy}
                                onChange={() =>
                                    toggleActivity(activity.code)
                                }
                            />
                        </label>
                    ))}
                </>
            )}

            <div className="account-notice">
                {t(
                    "تخضع المؤسسة لإجراءات التحقق قبل تفعيل العمليات التجارية.",
                    "The organization must complete verification before commercial operations are activated."
                )}
            </div>

            <div className="onboarding-actions">
                <button
                    className="account-primary"
                    disabled={
                        busy ||
                        countries.isPending ||
                        countries.isError
                    }
                >
                    {busy
                        ? t("جاري التسجيل...", "Registering...")
                        : t("تسجيل المؤسسة", "Register organization")}
                </button>

                <button
                    type="button"
                    className="account-secondary"
                    disabled={busy}
                    onClick={onCancel}
                >
                    {t("إلغاء", "Cancel")}
                </button>
            </div>
        </form>
    );
}