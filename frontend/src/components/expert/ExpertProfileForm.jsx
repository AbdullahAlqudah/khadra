import { useState } from "react";
import { useTranslation } from "react-i18next";
import { useMutation } from "@tanstack/react-query";

import {
    Save,
    Pencil,
    X,
    CircleAlert,
} from "lucide-react";

import expertService from "../../services/expertService";
import { normalizeApiError } from "../../utils/apiErrors";

function initialForm(profile) {
    const specializations =
        profile?.specializations || [];

    return {
        professional_title_ar:
            profile?.professional_title_ar || "",

        professional_title_en:
            profile?.professional_title_en || "",

        bio_ar: profile?.bio_ar || "",

        bio_en: profile?.bio_en || "",

        years_of_experience:
            profile?.years_of_experience ?? 0,

        offers_online_consultations:
            Boolean(profile?.offers_online_consultations),

        offers_field_consultations:
            Boolean(profile?.offers_field_consultations),

        specializations: specializations.map(
            (item) => Number(item.id)
        ),

        primary_specialization_id:
            specializations.find(
                (item) =>
                    item.is_primary === true ||
                    Number(item.is_primary) === 1
            )?.id ?? "",
    };
}

export default function ExpertProfileForm({
    profile,
    specializations = [],
    onSaved,
}) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [form, setForm] = useState(
        () => initialForm(profile)
    );

    const [editing, setEditing] = useState(!profile);
    const [confirming, setConfirming] = useState(false);
    const [error, setError] = useState(null);
    const [success, setSuccess] = useState("");

    const mutation = useMutation({
        mutationFn: expertService.saveProfile,

        onSuccess: (result) => {
            setForm(initialForm(result));
            setEditing(false);
            setConfirming(false);
            setError(null);

            setSuccess(
                t(
                    "تم حفظ الملف المهني بنجاح.",
                    "Expert profile saved successfully."
                )
            );

            onSaved?.(result);
        },

        onError: (failure) => {
            setConfirming(false);
            setError(normalizeApiError(failure));
        },
    });

    const busy = mutation.isPending;

    const canEdit =
        !profile ||
        ["pending", "active"].includes(profile.status);

    function change(name, value) {
        setForm((previous) => ({
            ...previous,
            [name]: value,
        }));

        setSuccess("");
        setConfirming(false);
    }

    function toggleSpecialization(id) {
        id = Number(id);

        setForm((previous) => {
            const selected =
                previous.specializations.includes(id);

            if (
                !selected &&
                previous.specializations.length >= 10
            ) {
                return previous;
            }

            const items = selected
                ? previous.specializations.filter(
                    (item) => item !== id
                )
                : [...previous.specializations, id];

            return {
                ...previous,

                specializations: items,

                primary_specialization_id:
                    items.includes(
                        Number(
                            previous.primary_specialization_id
                        )
                    )
                        ? previous.primary_specialization_id
                        : items[0] ?? "",
            };
        });

        setConfirming(false);
    }

    function save() {
        if (busy || !editing || !canEdit) return;

        mutation.mutate({
            professional_title_ar:
                form.professional_title_ar.trim(),

            professional_title_en:
                form.professional_title_en.trim() || null,

            bio_ar: form.bio_ar.trim() || null,

            bio_en: form.bio_en.trim() || null,

            years_of_experience:
                Number(form.years_of_experience),

            offers_online_consultations:
                form.offers_online_consultations,

            offers_field_consultations:
                form.offers_field_consultations,

            specializations:
                form.specializations.map(Number),

            primary_specialization_id:
                Number(form.primary_specialization_id),
        });
    }

    function submit(event) {
        event.preventDefault();

        if (!editing || busy || !canEdit) return;

        setError(null);
        setSuccess("");

        if (
            form.specializations.length === 0 ||
            !form.specializations.includes(
                Number(form.primary_specialization_id)
            )
        ) {
            setError({
                message: t(
                    "اختر تخصصاً واحداً على الأقل وحدد التخصص الأساسي.",
                    "Select at least one specialization and a primary specialization."
                ),
            });

            return;
        }

        if (profile) {
            setConfirming(true);
            return;
        }

        save();
    }

    const textFields = [
        {
            name: "professional_title_ar",
            label: t(
                "المسمى المهني بالعربية",
                "Arabic professional title"
            ),
            maxLength: 150,
            required: true,
        },
        {
            name: "professional_title_en",
            label: t(
                "المسمى المهني بالإنجليزية",
                "English professional title"
            ),
            maxLength: 150,
        },
    ];

    return (
        <form
            className="expert-form"
            onSubmit={submit}
        >
            <div className="expert-toolbar">
                <div>
                    <h3>
                        {t(
                            "الملف المهني",
                            "Professional profile"
                        )}
                    </h3>

                    {profile && (
                        <small>
                            {t("الحالة", "Status")}
                            : {profile.status}
                            {" — "}
                            {profile.verification_status}
                        </small>
                    )}
                </div>

                {canEdit && !editing && (
                    <button
                        type="button"
                        className="account-secondary"
                        onClick={() => {
                            setEditing(true);
                            setSuccess("");
                        }}
                    >
                        <Pencil size={17} />

                        {t("تعديل الملف", "Edit profile")}
                    </button>
                )}
            </div>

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

            {success && (
                <div
                    className="account-success"
                    role="status"
                >
                    {success}
                </div>
            )}

            <fieldset
                disabled={!editing || busy || !canEdit}
                className="expert-grid"
            >
                {textFields.map((field) => (
                    <label
                        className="expert-field"
                        key={field.name}
                    >
                        <span>{field.label}</span>

                        <input
                            required={field.required}
                            maxLength={field.maxLength}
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

                {["bio_ar", "bio_en"].map((name) => (
                    <label
                        className="expert-field full"
                        key={name}
                    >
                        <span>
                            {name === "bio_ar"
                                ? t(
                                    "النبذة بالعربية",
                                    "Arabic biography"
                                )
                                : t(
                                    "النبذة بالإنجليزية",
                                    "English biography"
                                )}
                        </span>

                        <textarea
                            rows={4}
                            maxLength={5000}
                            value={form[name]}
                            dir={
                                name === "bio_ar"
                                    ? "rtl"
                                    : "ltr"
                            }
                            onChange={(event) =>
                                change(
                                    name,
                                    event.target.value
                                )
                            }
                        />
                    </label>
                ))}

                <label className="expert-field">
                    <span>
                        {t(
                            "سنوات الخبرة",
                            "Years of experience"
                        )}
                    </span>

                    <input
                        type="number"
                        min={0}
                        max={80}
                        step={1}
                        required
                        value={form.years_of_experience}
                        onChange={(event) =>
                            change(
                                "years_of_experience",
                                event.target.value
                            )
                        }
                    />
                </label>

                <div className="expert-field full">
                    <strong>
                        {t(
                            "أنواع الاستشارات",
                            "Consultation types"
                        )}
                    </strong>

                    {[
                        {
                            name: "offers_online_consultations",
                            label: t(
                                "استشارات عن بعد",
                                "Online consultations"
                            ),
                        },
                        {
                            name: "offers_field_consultations",
                            label: t(
                                "استشارات ميدانية",
                                "Field consultations"
                            ),
                        },
                    ].map((field) => (
                        <label
                            key={field.name}
                            className="expert-checkbox"
                        >
                            <input
                                type="checkbox"
                                checked={form[field.name]}
                                onChange={(event) =>
                                    change(
                                        field.name,
                                        event.target.checked
                                    )
                                }
                            />

                            {field.label}
                        </label>
                    ))}
                </div>

                <div className="expert-field full">
                    <strong>
                        {t(
                            "التخصصات المهنية",
                            "Professional specializations"
                        )}
                        {" "}
                        ({form.specializations.length}/10)
                    </strong>

                    {specializations.length === 0 && (
                        <p className="account-notice">
                            {t(
                                "لا توجد تخصصات فعالة متاحة.",
                                "No active specializations are available."
                            )}
                        </p>
                    )}

                    <div className="expert-specializations">
                        {specializations.map((item) => (
                            <label
                                className="expert-checkbox"
                                key={item.id}
                            >
                                <input
                                    type="checkbox"
                                    checked={
                                        form.specializations.includes(
                                            Number(item.id)
                                        )
                                    }
                                    onChange={() =>
                                        toggleSpecialization(
                                            item.id
                                        )
                                    }
                                />

                                {ar
                                    ? item.name_ar
                                    : item.name_en}
                            </label>
                        ))}
                    </div>
                </div>

                <label className="expert-field full">
                    <span>
                        {t(
                            "التخصص الأساسي",
                            "Primary specialization"
                        )}
                    </span>

                    <select
                        required
                        value={
                            form.primary_specialization_id
                        }
                        onChange={(event) =>
                            change(
                                "primary_specialization_id",
                                Number(event.target.value)
                            )
                        }
                    >
                        <option value="">
                            {t("اختر التخصص", "Select")}
                        </option>

                        {specializations
                            .filter((item) =>
                                form.specializations.includes(
                                    Number(item.id)
                                )
                            )
                            .map((item) => (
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
            </fieldset>

            {editing && canEdit && !confirming && (
                <div className="expert-actions">
                    <button
                        type="submit"
                        className="account-primary"
                        disabled={
                            busy ||
                            specializations.length === 0
                        }
                    >
                        <Save size={18} />

                        {busy
                            ? t("جاري الحفظ...", "Saving...")
                            : t("حفظ الملف", "Save profile")}
                    </button>

                    {profile && (
                        <button
                            type="button"
                            className="account-secondary"
                            disabled={busy}
                            onClick={() => {
                                setForm(initialForm(profile));
                                setEditing(false);
                                setError(null);
                            }}
                        >
                            <X size={18} />

                            {t("إلغاء", "Cancel")}
                        </button>
                    )}
                </div>
            )}

            {confirming && (
                <div className="expert-confirmation">
                    <CircleAlert size={24} />

                    <div>
                        <strong>
                            {t(
                                "تأكيد تعديل الملف المهني",
                                "Confirm profile changes"
                            )}
                        </strong>

                        <p>
                            {t(
                                "سيعاد الملف للمراجعة وسيتم إلغاء نشره لحين اعتماده مجدداً.",
                                "Your profile will return to review and become private until approved again."
                            )}
                        </p>

                        <div className="expert-actions">
                            <button
                                type="button"
                                className="account-primary"
                                disabled={busy}
                                onClick={save}
                            >
                                {busy
                                    ? t("جاري الحفظ...", "Saving...")
                                    : t("تأكيد الحفظ", "Confirm save")}
                            </button>

                            <button
                                type="button"
                                className="account-secondary"
                                disabled={busy}
                                onClick={() =>
                                    setConfirming(false)
                                }
                            >
                                {t("رجوع", "Back")}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </form>
    );
}