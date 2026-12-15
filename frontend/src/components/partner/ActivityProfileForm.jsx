import { useState } from "react";
import { useTranslation } from "react-i18next";
import { useMutation } from "@tanstack/react-query";
import { Save, Pencil, X } from "lucide-react";

import partnerService from "../../services/partnerService";

import {
    activityProfileFields,
    buildProfileForm,
    buildProfilePayload,
} from "./activityProfileFields";

import { normalizeApiError } from "../../utils/apiErrors";

export default function ActivityProfileForm({
    partnerId,
    activity,
    profile,
    canManage,
    onSaved,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const fields = activityProfileFields[activity.code];

    const [form, setForm] = useState(() =>
        buildProfileForm(fields, profile)
    );

    const [editing, setEditing] = useState(false);
    const [error, setError] = useState(null);
    const [success, setSuccess] = useState("");

    const mutation = useMutation({
        mutationFn: (payload) =>
            partnerService.updateActivityProfile(
                partnerId,
                activity.public_id,
                activity.code,
                payload
            ),

        onSuccess: (result) => {
            setForm(
                buildProfileForm(
                    fields,
                    result.profile
                )
            );

            setEditing(false);
            setError(null);

            setSuccess(
                t(
                    "تم حفظ الملف بنجاح.",
                    "Profile saved successfully."
                )
            );

            onSaved?.(result);
        },

        onError: (failure) => {
            setError(normalizeApiError(failure));
        },
    });

    const busy = mutation.isPending;
    const disabled = !canManage || !editing || busy;

    function change(name, value) {
        setForm((previous) => ({
            ...previous,
            [name]: value,
        }));

        setSuccess("");
    }

    function cancel() {
        setForm(buildProfileForm(fields, profile));
        setEditing(false);
        setError(null);
        setSuccess("");
    }

    function submit(event) {
        event.preventDefault();

        if (disabled) return;

        setError(null);
        setSuccess("");

        mutation.mutate(
            buildProfilePayload(fields, form)
        );
    }

    function fieldError(name) {
        const value = error?.errors?.[name];

        return Array.isArray(value)
            ? value[0]
            : value;
    }

    return (
        <form
            className="activity-profile-form"
            onSubmit={submit}
        >
            <div className="activity-profile-toolbar">
                <span>
                    {profile
                        ? t(
                            "الملف المتخصص موجود",
                            "Profile exists"
                        )
                        : t(
                            "لم يتم إنشاء الملف بعد",
                            "Profile not created yet"
                        )}
                </span>

                {canManage && !editing && (
                    <button
                        type="button"
                        className="account-secondary"
                        onClick={() => {
                            setEditing(true);
                            setSuccess("");
                        }}
                    >
                        <Pencil size={17} />

                        {profile
                            ? t("تعديل الملف", "Edit profile")
                            : t("إنشاء الملف", "Create profile")}
                    </button>
                )}
            </div>

            {error?.message && (
                <div
                    className="account-error"
                    role="alert"
                >
                    {error.message}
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
                disabled={disabled}
                className="activity-profile-grid"
            >
                {fields.map((field) => {
                    const label = ar
                        ? field.ar
                        : field.en;

                    const message = fieldError(field.name);

                    return (
                        <label
                            key={field.name}
                            className={
                                field.type === "textarea"
                                    ? "activity-profile-field full"
                                    : field.type === "boolean"
                                        ? "activity-profile-toggle"
                                        : "activity-profile-field"
                            }
                        >
                            {field.type === "boolean" ? (
                                <>
                                    <input
                                        type="checkbox"
                                        checked={
                                            form[field.name]
                                        }
                                        onChange={(event) =>
                                            change(
                                                field.name,
                                                event.target.checked
                                            )
                                        }
                                    />

                                    <span>{label}</span>
                                </>
                            ) : (
                                <>
                                    <span>
                                        {label}

                                        {field.required && " *"}
                                    </span>

                                    {field.type === "textarea" ? (
                                        <textarea
                                            rows={4}
                                            maxLength={
                                                field.maxLength
                                            }
                                            value={
                                                form[field.name]
                                            }
                                            dir={
                                                field.name.endsWith("_ar")
                                                    ? "rtl"
                                                    : "ltr"
                                            }
                                            onChange={(event) =>
                                                change(
                                                    field.name,
                                                    event.target.value
                                                )
                                            }
                                        />
                                    ) : field.type === "select" ? (
                                        <select
                                            required={field.required}
                                            value={form[field.name]}
                                            onChange={(event) =>
                                                change(
                                                    field.name,
                                                    event.target.value
                                                )
                                            }
                                        >
                                            <option value="">
                                                {t(
                                                    "اختر",
                                                    "Select"
                                                )}
                                            </option>

                                            {field.options.map(
                                                (option) => (
                                                    <option
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {ar
                                                            ? option.ar
                                                            : option.en}
                                                    </option>
                                                )
                                            )}
                                        </select>
                                    ) : (
                                        <input
                                            type="number"
                                            min={field.min}
                                            max={field.max}
                                            step={1}
                                            required={field.required}
                                            value={form[field.name]}
                                            onChange={(event) =>
                                                change(
                                                    field.name,
                                                    event.target.value
                                                )
                                            }
                                        />
                                    )}
                                </>
                            )}

                            {message && (
                                <small className="activity-field-error">
                                    {message}
                                </small>
                            )}
                        </label>
                    );
                })}
            </fieldset>

            {editing && canManage && (
                <div className="activity-profile-actions">
                    <button
                        type="submit"
                        className="account-primary"
                        disabled={busy}
                    >
                        <Save size={18} />

                        {busy
                            ? t("جاري الحفظ...", "Saving...")
                            : t("حفظ البيانات", "Save changes")}
                    </button>

                    <button
                        type="button"
                        className="account-secondary"
                        disabled={busy}
                        onClick={cancel}
                    >
                        <X size={18} />

                        {t("إلغاء", "Cancel")}
                    </button>
                </div>
            )}
        </form>
    );
}