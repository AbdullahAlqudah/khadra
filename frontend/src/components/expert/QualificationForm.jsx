import { useState } from "react";
import { useTranslation } from "react-i18next";
import { useMutation } from "@tanstack/react-query";

import { Save, X } from "lucide-react";

import expertService from "../../services/expertService";
import { normalizeApiError } from "../../utils/apiErrors";

const qualificationTypes = [
    {
        value: "academic_degree",
        ar: "درجة أكاديمية",
        en: "Academic degree",
    },
    {
        value: "professional_certificate",
        ar: "شهادة مهنية",
        en: "Professional certificate",
    },
    {
        value: "professional_license",
        ar: "ترخيص مهني",
        en: "Professional license",
    },
    {
        value: "training_certificate",
        ar: "شهادة تدريب",
        en: "Training certificate",
    },
    {
        value: "other",
        ar: "أخرى",
        en: "Other",
    },
];

const initial = {
    specialization_id: "",
    qualification_type: "",
    title_ar: "",
    title_en: "",
    issuing_institution: "",
    certificate_number: "",
    issued_at: "",
    expires_at: "",
};

export default function QualificationForm({
    specializations = [],
    onCreated,
    onCancel,
}) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [form, setForm] = useState(initial);
    const [error, setError] = useState(null);

    const mutation = useMutation({
        mutationFn: expertService.createQualification,

        onSuccess: (result) => {
            setForm(initial);
            setError(null);
            onCreated?.(result);
        },

        onError: (failure) =>
            setError(normalizeApiError(failure)),
    });

    function change(name, value) {
        setForm((previous) => ({
            ...previous,
            [name]: value,
        }));
    }

    function submit(event) {
        event.preventDefault();

        if (mutation.isPending) return;

        setError(null);

        mutation.mutate({
            specialization_id:
                form.specialization_id
                    ? Number(form.specialization_id)
                    : null,

            qualification_type:
                form.qualification_type,

            title_ar: form.title_ar.trim(),

            title_en:
                form.title_en.trim() || null,

            issuing_institution:
                form.issuing_institution.trim(),

            certificate_number:
                form.certificate_number.trim() || null,

            issued_at: form.issued_at || null,

            expires_at: form.expires_at || null,
        });
    }

    const fields = [
        {
            name: "title_ar",
            label: t(
                "اسم المؤهل بالعربية",
                "Arabic qualification title"
            ),
            required: true,
        },
        {
            name: "title_en",
            label: t(
                "اسم المؤهل بالإنجليزية",
                "English qualification title"
            ),
        },
        {
            name: "issuing_institution",
            label: t(
                "الجهة المانحة",
                "Issuing institution"
            ),
            required: true,
        },
        {
            name: "certificate_number",
            label: t(
                "رقم الشهادة",
                "Certificate number"
            ),
        },
    ];

    return (
        <form
            className="expert-form expert-qualification-form"
            onSubmit={submit}
        >
            <h3>
                {t(
                    "إضافة مؤهل جديد",
                    "Add qualification"
                )}
            </h3>

            {error?.message && (
                <div className="account-error" role="alert">
                    {error.message}

                    {Object.entries(
                        error.errors || {}
                    ).map(([field, messages]) => (
                        <p key={field}>
                            {Array.isArray(messages)
                                ? messages.join(" — ")
                                : String(messages)}
                        </p>
                    ))}
                </div>
            )}

            <fieldset
                disabled={mutation.isPending}
                className="expert-grid"
            >
                <label className="expert-field">
                    <span>
                        {t(
                            "نوع المؤهل",
                            "Qualification type"
                        )}
                    </span>

                    <select
                        required
                        value={form.qualification_type}
                        onChange={(event) =>
                            change(
                                "qualification_type",
                                event.target.value
                            )
                        }
                    >
                        <option value="">
                            {t("اختر النوع", "Select type")}
                        </option>

                        {qualificationTypes.map((item) => (
                            <option
                                key={item.value}
                                value={item.value}
                            >
                                {ar ? item.ar : item.en}
                            </option>
                        ))}
                    </select>
                </label>

                <label className="expert-field">
                    <span>
                        {t(
                            "التخصص المرتبط",
                            "Related specialization"
                        )}
                    </span>

                    <select
                        value={form.specialization_id}
                        onChange={(event) =>
                            change(
                                "specialization_id",
                                event.target.value
                            )
                        }
                    >
                        <option value="">
                            {t(
                                "بدون تخصص محدد",
                                "No specific specialization"
                            )}
                        </option>

                        {specializations.map((item) => (
                            <option
                                key={item.id}
                                value={item.id}
                            >
                                {ar
                                    ? item.name_ar
                                    : item.name_en}
                            </option>
                        ))}
                    </select>
                </label>

                {fields.map((field) => (
                    <label
                        className="expert-field"
                        key={field.name}
                    >
                        <span>{field.label}</span>

                        <input
                            required={field.required}
                            maxLength={255}
                            value={form[field.name]}
                            onChange={(event) =>
                                change(
                                    field.name,
                                    event.target.value
                                )
                            }
                        />
                    </label>
                ))}

                <label className="expert-field">
                    <span>
                        {t("تاريخ الإصدار", "Issue date")}
                    </span>

                    <input
                        type="date"
                        value={form.issued_at}
                        onChange={(event) =>
                            change(
                                "issued_at",
                                event.target.value
                            )
                        }
                    />
                </label>

                <label className="expert-field">
                    <span>
                        {t("تاريخ الانتهاء", "Expiry date")}
                    </span>

                    <input
                        type="date"
                        min={form.issued_at || undefined}
                        value={form.expires_at}
                        onChange={(event) =>
                            change(
                                "expires_at",
                                event.target.value
                            )
                        }
                    />
                </label>
            </fieldset>

            <div className="expert-actions">
                <button
                    type="submit"
                    className="account-primary"
                    disabled={mutation.isPending}
                >
                    <Save size={18} />

                    {mutation.isPending
                        ? t("جاري الحفظ...", "Saving...")
                        : t("حفظ المؤهل", "Save qualification")}
                </button>

                <button
                    type="button"
                    className="account-secondary"
                    disabled={mutation.isPending}
                    onClick={onCancel}
                >
                    <X size={18} />

                    {t("إلغاء", "Cancel")}
                </button>
            </div>
        </form>
    );
}