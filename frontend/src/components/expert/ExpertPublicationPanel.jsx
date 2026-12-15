import { useState } from "react";
import { useTranslation } from "react-i18next";
import { Globe, EyeOff, ShieldCheck } from "lucide-react";
import expertPublicationService from "../../services/expertPublicationService";
import "../../styles/expert-publication.css";

export default function ExpertPublicationPanel({
    profile,
    onChanged,
}) {
    const { i18n } = useTranslation();

    const isArabic = i18n.language.startsWith("ar");

    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");
    const [confirming, setConfirming] = useState(false);

    if (!profile?.public_id) {
        return null;
    }

    const isPublic =
        profile.is_public === true ||
        profile.is_public === 1 ||
        profile.is_public === "1";

    const isApproved =
        profile.status === "active" &&
        profile.verification_status === "verified";

    const canChange = isPublic || isApproved;

    async function changePublication() {
        setBusy(true);
        setError("");
        setSuccess("");

        try {
            const result =
                await expertPublicationService.updatePublication(
                    !isPublic
                );

            setConfirming(false);

            setSuccess(
                result.is_public
                    ? isArabic
                        ? "تم نشر الملف المهني بنجاح."
                        : "Expert profile published successfully."
                    : isArabic
                        ? "تم إلغاء نشر الملف المهني."
                        : "Expert profile unpublished successfully."
            );

            await onChanged?.(result);

        } catch (err) {
            setError(
                err.response?.data?.errors?.profile?.[0] ||
                err.response?.data?.message ||
                (isArabic
                    ? "تعذر تحديث حالة النشر."
                    : "Unable to update publication status.")
            );
        } finally {
            setBusy(false);
        }
    }

    return (
        <section className="expert-publication-panel">
            <div className="expert-publication-heading">
                <div className="expert-publication-icon">
                    {isPublic ? <Globe /> : <EyeOff />}
                </div>

                <div>
                    <h3>
                        {isArabic
                            ? "نشر الملف المهني"
                            : "Profile Publication"}
                    </h3>

                    <p>
                        {isPublic
                            ? isArabic
                                ? "ملفك المهني منشور."
                                : "Your professional profile is published."
                            : isArabic
                                ? "ملفك المهني غير منشور."
                                : "Your professional profile is private."}
                    </p>
                </div>
            </div>

            {!isApproved && !isPublic && (
                <div className="expert-publication-notice">
                    <ShieldCheck size={20} />

                    <span>
                        {isArabic
                            ? "يجب اعتماد ملفك المهني قبل نشره."
                            : "Your profile must be approved before publication."}
                    </span>
                </div>
            )}

            {error && (
                <div
                    className="expert-publication-error"
                    role="alert"
                >
                    {error}
                </div>
            )}

            {success && (
                <div
                    className="expert-publication-success"
                    role="status"
                >
                    {success}
                </div>
            )}

            {canChange && !confirming && (
                <button
                    type="button"
                    className="expert-publication-button"
                    disabled={busy}
                    onClick={() => setConfirming(true)}
                >
                    {isPublic
                        ? isArabic
                            ? "إلغاء النشر"
                            : "Unpublish Profile"
                        : isArabic
                            ? "نشر الملف المهني"
                            : "Publish Profile"}
                </button>
            )}

            {confirming && (
                <div className="expert-publication-confirm">
                    <p>
                        {isPublic
                            ? isArabic
                                ? "هل أنت متأكد من إلغاء نشر ملفك المهني؟"
                                : "Are you sure you want to unpublish your profile?"
                            : isArabic
                                ? "هل أنت متأكد من نشر ملفك المهني؟"
                                : "Are you sure you want to publish your profile?"}
                    </p>

                    <div className="expert-publication-actions">
                        <button
                            type="button"
                            className="expert-publication-button"
                            disabled={busy}
                            onClick={changePublication}
                        >
                            {busy
                                ? isArabic
                                    ? "جاري الحفظ..."
                                    : "Saving..."
                                : isArabic
                                    ? "تأكيد"
                                    : "Confirm"}
                        </button>

                        <button
                            type="button"
                            className="expert-publication-cancel"
                            disabled={busy}
                            onClick={() => setConfirming(false)}
                        >
                            {isArabic ? "إلغاء" : "Cancel"}
                        </button>
                    </div>
                </div>
            )}
        </section>
    );
}