import { useState } from "react";
import {
    useQuery,
    useMutation,
    useQueryClient,
} from "@tanstack/react-query";

import { useTranslation } from "react-i18next";
import { UserRound, ShieldCheck } from "lucide-react";

import profileService from "../../services/profileService";
import { normalizeApiError } from "../../utils/apiErrors";
import { useAuthStore } from "../../stores/authStore";

function ProfileForm({ profile }) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");

    const queryClient = useQueryClient();

    const [name, setName] = useState(profile.name || "");
    const [success, setSuccess] = useState(false);

    const mutation = useMutation({
        mutationFn: profileService.updateProfile,

        onSuccess: (updatedProfile) => {
            queryClient.setQueryData(
                ["account", "profile"],
                updatedProfile
            );

            const currentUser = useAuthStore.getState().user;

            if (currentUser) {
                useAuthStore.setState({
                    user: {
                        ...currentUser,
                        name: updatedProfile.name,
                    },
                });
            }

            setSuccess(true);
        },
    });

    const error = mutation.error
        ? normalizeApiError(mutation.error)
        : null;

    function submit(event) {
        event.preventDefault();
        setSuccess(false);
        mutation.mutate({ name });
    }

    return (
        <section className="account-panel">
            <div className="account-panel-heading">
                <UserRound size={24} />

                <div>
                    <h2>
                        {ar ? "الملف الشخصي" : "Personal profile"}
                    </h2>

                    <p>
                        {ar
                            ? "إدارة معلومات حسابك الأساسية"
                            : "Manage your basic account information"}
                    </p>
                </div>
            </div>

            <div className="account-avatar">
                <UserRound size={38} />
            </div>

            <form className="account-form" onSubmit={submit}>
                {error && (
                    <div role="alert" className="account-error">
                        {error.message}

                        {Object.values(error.errors || {})
                            .flat()
                            .map((message, index) => (
                                <div key={index}>{message}</div>
                            ))}
                    </div>
                )}

                {success && (
                    <div role="status" className="account-success">
                        {ar
                            ? "تم حفظ البيانات بنجاح"
                            : "Profile saved successfully"}
                    </div>
                )}

                <label className="account-field">
                    <span>{ar ? "الاسم الكامل" : "Full name"}</span>

                    <input
                        value={name}
                        onChange={(event) => {
                            setName(event.target.value);
                            setSuccess(false);
                        }}
                        required
                        minLength={2}
                        maxLength={150}
                        autoComplete="name"
                    />
                </label>

                <label className="account-field">
                    <span>{ar ? "البريد الإلكتروني" : "Email"}</span>

                    <input
                        type="email"
                        value={profile.email || ""}
                        readOnly
                        dir="ltr"
                    />
                </label>

                <label className="account-field">
                    <span>{ar ? "رقم الهاتف" : "Phone number"}</span>

                    <input
                        value={profile.phone || ""}
                        readOnly
                        dir="ltr"
                    />
                </label>

                <div className="account-notice">
                    <ShieldCheck size={20} />

                    <span>
                        {ar
                            ? "تعديل البريد والهاتف يتطلب إجراءات تحقق منفصلة."
                            : "Email and phone changes require separate verification."}
                    </span>
                </div>

                <button
                    className="account-primary"
                    disabled={
                        mutation.isPending ||
                        name.trim().length < 2 ||
                        name.trim() === profile.name
                    }
                >
                    {mutation.isPending
                        ? ar ? "جاري الحفظ..." : "Saving..."
                        : ar ? "حفظ التغييرات" : "Save changes"}
                </button>
            </form>
        </section>
    );
}

export default function ProfilePage() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");

    const query = useQuery({
        queryKey: ["account", "profile"],
        queryFn: profileService.getProfile,
    });

    if (query.isPending) {
        return (
            <div className="account-panel" role="status">
                {ar ? "جاري التحميل..." : "Loading..."}
            </div>
        );
    }

    if (query.isError) {
        return (
            <div className="account-panel">
                <div className="account-error" role="alert">
                    {normalizeApiError(query.error).message}
                </div>

                <button
                    className="account-secondary"
                    onClick={() => query.refetch()}
                >
                    {ar ? "إعادة المحاولة" : "Retry"}
                </button>
            </div>
        );
    }

    return <ProfileForm profile={query.data} />;
}