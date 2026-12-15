import { useState, useRef } from "react";
import { useTranslation } from "react-i18next";
import { UploadCloud, FileText } from "lucide-react";

import verificationService from "../../services/verificationService";
import { normalizeApiError } from "../../utils/apiErrors";

const documentTypes = [
    ["national_id", "الهوية الشخصية", "National ID"],
    ["passport", "جواز السفر", "Passport"],
    ["organization_registration", "تسجيل المؤسسة", "Organization registration"],
    ["commercial_registration", "السجل التجاري", "Commercial registration"],
    ["tax_certificate", "الشهادة الضريبية", "Tax certificate"],
    ["professional_license", "الرخصة المهنية", "Professional license"],
    ["supplier_license", "رخصة المورد", "Supplier license"],
    ["nursery_license", "رخصة المشتل", "Nursery license"],
    ["service_provider_license", "رخصة مقدم الخدمات", "Service provider license"],
    ["academic_certificate", "الشهادة الأكاديمية", "Academic certificate"],
    ["professional_certificate", "الشهادة المهنية", "Professional certificate"],
    ["authorization_letter", "كتاب التفويض", "Authorization letter"],
    ["other", "وثيقة أخرى", "Other document"],
];

const initialForm = {
    document_type: "",
    document_number: "",
    issuing_authority: "",
    issued_at: "",
    expires_at: "",
};

export default function VerificationDocumentForm({
    publicId,
    onUploaded,
}) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const inputRef = useRef(null);

    const [form, setForm] = useState(initialForm);
    const [file, setFile] = useState(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");

    function update(field, value) {
        setForm((previous) => ({
            ...previous,
            [field]: value,
        }));
    }

    function selectFile(event) {
        const selected = event.target.files?.[0];

        setFile(null);
        setError("");
        setSuccess("");

        if (!selected) return;

        const allowedTypes = [
            "application/pdf",
            "image/jpeg",
            "image/png",
        ];

        if (
            !allowedTypes.includes(selected.type) ||
            !/\.(pdf|jpg|jpeg|png)$/i.test(selected.name)
        ) {
            setError(t(
                "نوع الملف غير مدعوم.",
                "Unsupported file type."
            ));

            event.target.value = "";
            return;
        }

        if (selected.size > 10 * 1024 * 1024) {
            setError(t(
                "حجم الملف يتجاوز 10MB.",
                "File size exceeds 10MB."
            ));

            event.target.value = "";
            return;
        }

        setFile(selected);
    }

    async function submit(event) {
        event.preventDefault();

        if (busy || !file || !form.document_type) {
            return;
        }

        setBusy(true);
        setError("");
        setSuccess("");

        try {
            const document =
                await verificationService.uploadDocument(
                    publicId,
                    {
                        ...form,
                        file,
                    }
                );

            setForm(initialForm);
            setFile(null);

            if (inputRef.current) {
                inputRef.current.value = "";
            }

            setSuccess(t(
                "تم رفع الوثيقة وهي بانتظار الفحص.",
                "Document uploaded and awaiting security scan."
            ));

            onUploaded?.(document);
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

    return (
        <form className="account-form" onSubmit={submit}>
            {error && (
                <div className="account-error" role="alert">
                    {error}
                </div>
            )}

            {success && (
                <div className="account-success" role="status">
                    {success}
                </div>
            )}

            <label className="account-field">
                <span>{t("نوع الوثيقة", "Document type")} *</span>

                <select
                    required
                    value={form.document_type}
                    disabled={busy}
                    onChange={(event) =>
                        update(
                            "document_type",
                            event.target.value
                        )
                    }
                >
                    <option value="">
                        {t("اختر نوع الوثيقة", "Select document type")}
                    </option>

                    {documentTypes.map(([code, arabic, english]) => (
                        <option key={code} value={code}>
                            {ar ? arabic : english}
                        </option>
                    ))}
                </select>
            </label>

            <div className="account-grid">
                <label className="account-field">
                    <span>
                        {t("رقم الوثيقة", "Document number")}
                    </span>

                    <input
                        maxLength={255}
                        value={form.document_number}
                        disabled={busy}
                        onChange={(event) =>
                            update(
                                "document_number",
                                event.target.value
                            )
                        }
                    />
                </label>

                <label className="account-field">
                    <span>
                        {t("الجهة المصدرة", "Issuing authority")}
                    </span>

                    <input
                        maxLength={255}
                        value={form.issuing_authority}
                        disabled={busy}
                        onChange={(event) =>
                            update(
                                "issuing_authority",
                                event.target.value
                            )
                        }
                    />
                </label>

                <label className="account-field">
                    <span>
                        {t("تاريخ الإصدار", "Issue date")}
                    </span>

                    <input
                        type="date"
                        value={form.issued_at}
                        disabled={busy}
                        onChange={(event) =>
                            update(
                                "issued_at",
                                event.target.value
                            )
                        }
                    />
                </label>

                <label className="account-field">
                    <span>
                        {t("تاريخ الانتهاء", "Expiry date")}
                    </span>

                    <input
                        type="date"
                        min={form.issued_at || undefined}
                        value={form.expires_at}
                        disabled={busy}
                        onChange={(event) =>
                            update(
                                "expires_at",
                                event.target.value
                            )
                        }
                    />
                </label>
            </div>

            <label className="verification-upload">
                {file
                    ? <FileText size={36} />
                    : <UploadCloud size={36} />}

                <strong>
                    {file
                        ? file.name
                        : t("اختر الوثيقة", "Choose document")}
                </strong>

                <span>PDF, JPG, JPEG, PNG — Max 10MB</span>

                <input
                    ref={inputRef}
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    required
                    disabled={busy}
                    onChange={selectFile}
                />
            </label>

            <div className="account-notice">
                {t(
                    "تُحفظ الوثائق بشكل خاص وتخضع للفحص الأمني قبل استخدامها في إجراءات التحقق.",
                    "Documents are stored privately and require security scanning before verification."
                )}
            </div>

            <button
                className="account-primary"
                disabled={
                    busy ||
                    !file ||
                    !form.document_type
                }
            >
                <UploadCloud size={19} />

                {busy
                    ? t("جاري الرفع...", "Uploading...")
                    : t("رفع الوثيقة", "Upload document")}
            </button>
        </form>
    );
}