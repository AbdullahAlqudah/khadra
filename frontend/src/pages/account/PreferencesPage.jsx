import { useState } from "react";
import {
    useQuery,
    useMutation,
    useQueryClient,
} from "@tanstack/react-query";

import { useTranslation } from "react-i18next";
import { Settings2, Bell } from "lucide-react";

import profileService from "../../services/profileService";
import { normalizeApiError } from "../../utils/apiErrors";

function PreferencesForm({ preferences, options }) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");

    const queryClient = useQueryClient();

    const [success, setSuccess] = useState(false);

    const [form, setForm] = useState({
        language_id:
            preferences.language_id ??
            preferences.language?.id ??
            "",

        currency_id:
            preferences.currency_id ??
            preferences.currency?.id ??
            "",

        timezone: preferences.timezone || "Asia/Amman",
        theme: preferences.theme || "system",

        email_notifications:
            Boolean(preferences.email_notifications),

        sms_notifications:
            Boolean(preferences.sms_notifications),

        push_notifications:
            Boolean(preferences.push_notifications),
    });

    const mutation = useMutation({
        mutationFn: profileService.updatePreferences,

        onSuccess: async (data, payload) => {
            queryClient.setQueryData(
                ["account", "preferences"],
                data
            );

            const language = options.languages.find(
                (item) =>
                    Number(item.id) === payload.language_id
            );

            if (language) {
                await i18n.changeLanguage(language.code);
            }

            setSuccess(true);
        },
    });

    function update(field, value) {
        setSuccess(false);

        setForm((previous) => ({
            ...previous,
            [field]: value,
        }));
    }

    function submit(event) {
        event.preventDefault();
        setSuccess(false);

        mutation.mutate({
            ...form,
            language_id: Number(form.language_id),
            currency_id: Number(form.currency_id),
        });
    }

    const notifications = [
        {
            field: "email_notifications",
            label: ar ? "إشعارات البريد الإلكتروني" : "Email notifications",
        },
        {
            field: "sms_notifications",
            label: ar ? "الرسائل النصية" : "SMS notifications",
        },
        {
            field: "push_notifications",
            label: ar ? "الإشعارات الفورية" : "Push notifications",
        },
    ];

    const themeLabels = {
        light: ar ? "فاتح" : "Light",
        dark: ar ? "داكن" : "Dark",
        system: ar ? "حسب النظام" : "System",
    };

    return (
        <section className="account-panel">
            <div className="account-panel-heading">
                <Settings2 size={24} />

                <div>
                    <h2>
                        {ar ? "تفضيلات المستخدم" : "User preferences"}
                    </h2>

                    <p>
                        {ar
                            ? "خصص تجربتك داخل خضراء"
                            : "Personalize your Khadra experience"}
                    </p>
                </div>
            </div>

            <form className="account-form" onSubmit={submit}>
                {mutation.isError && (
                    <div role="alert" className="account-error">
                        {normalizeApiError(mutation.error).message}
                    </div>
                )}

                {success && (
                    <div role="status" className="account-success">
                        {ar
                            ? "تم حفظ التفضيلات"
                            : "Preferences saved"}
                    </div>
                )}

                <div className="account-grid">
                    <label className="account-field">
                        <span>{ar ? "اللغة" : "Language"}</span>

                        <select
                            required
                            value={form.language_id}
                            onChange={(event) =>
                                update("language_id", event.target.value)
                            }
                        >
                            <option value="">
                                {ar ? "اختر اللغة" : "Select language"}
                            </option>

                            {options.languages.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.code === "ar"
                                        ? "العربية"
                                        : item.code === "en"
                                            ? "English"
                                            : item.code}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="account-field">
                        <span>{ar ? "العملة" : "Currency"}</span>

                        <select
                            required
                            value={form.currency_id}
                            onChange={(event) =>
                                update("currency_id", event.target.value)
                            }
                        >
                            <option value="">
                                {ar ? "اختر العملة" : "Select currency"}
                            </option>

                            {options.currencies.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.code}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="account-field">
                        <span>
                            {ar ? "المنطقة الزمنية" : "Timezone"}
                        </span>

                        <select
                            required
                            value={form.timezone}
                            onChange={(event) =>
                                update("timezone", event.target.value)
                            }
                        >
                            {options.timezones.map((timezone) => (
                                <option key={timezone} value={timezone}>
                                    {timezone}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="account-field">
                        <span>{ar ? "المظهر" : "Theme"}</span>

                        <select
                            required
                            value={form.theme}
                            onChange={(event) =>
                                update("theme", event.target.value)
                            }
                        >
                            {options.themes.map((theme) => (
                                <option key={theme} value={theme}>
                                    {themeLabels[theme] || theme}
                                </option>
                            ))}
                        </select>
                    </label>
                </div>

                <div className="account-section-heading">
                    <Bell size={21} />
                    <h3>{ar ? "الإشعارات" : "Notifications"}</h3>
                </div>

                {notifications.map(({ field, label }) => (
                    <label key={field} className="account-toggle">
                        <span>{label}</span>

                        <input
                            type="checkbox"
                            checked={form[field]}
                            onChange={(event) =>
                                update(field, event.target.checked)
                            }
                        />
                    </label>
                ))}

                <button
                    className="account-primary"
                    disabled={mutation.isPending}
                >
                    {mutation.isPending
                        ? ar ? "جاري الحفظ..." : "Saving..."
                        : ar ? "حفظ التفضيلات" : "Save preferences"}
                </button>
            </form>
        </section>
    );
}

export default function PreferencesPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");

    const preferences = useQuery({
        queryKey: ["account", "preferences"],
        queryFn: profileService.getPreferences,
    });

    const options = useQuery({
        queryKey: ["account", "preference-options"],
        queryFn: profileService.getPreferenceOptions,
    });

    if (preferences.isError || options.isError) {
        return (
            <section className="account-panel">
                <div role="alert" className="account-error">
                    {normalizeApiError(
                        preferences.error || options.error
                    ).message}
                </div>

                <button
                    className="account-secondary"
                    onClick={() => {
                        preferences.refetch();
                        options.refetch();
                    }}
                >
                    {ar ? "إعادة المحاولة" : "Retry"}
                </button>
            </section>
        );
    }

    if (preferences.isPending || options.isPending) {
        return (
            <section className="account-panel" role="status">
                {ar ? "جاري التحميل..." : "Loading..."}
            </section>
        );
    }

    return (
        <PreferencesForm
            preferences={preferences.data}
            options={options.data}
        />
    );
}