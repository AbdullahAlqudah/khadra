import {
    CheckCircle2,
    Clock3,
    FileText,
    ShieldAlert,
} from "lucide-react";

import {
    documentReadiness,
} from "../../utils/verificationExperience";

export default function VerificationReadiness({
    documents,
    ar = false,
}) {
    const t = (a, e) => ar ? a : e;
    const readiness = documentReadiness(documents);

    const messages = {
        empty: [
            "أضف الوثائق المطلوبة",
            "Add required documents",
            "ارفع الوثائق المناسبة لنوع طلب التحقق.",
            "Upload the documents required for this verification type.",
        ],
        pending: [
            "الفحص الأمني قيد التنفيذ",
            "Security scan in progress",
            "يتم تحديث حالة الوثائق دوريا. يمكنك العودة لاحقا.",
            "Document status refreshes periodically. You can return later.",
        ],
        failed: [
            "تعذر إكمال الفحص",
            "Security scan could not complete",
            "حدث البيانات أو تواصل مع الدعم إذا استمرت المشكلة.",
            "Refresh or contact support if the problem persists.",
        ],
        infected: [
            "وثيقة غير آمنة",
            "Unsafe document detected",
            "احذف الوثيقة المتأثرة إذا كان الطلب قابلا للتعديل وارفع نسخة آمنة.",
            "Remove the affected document if editing is available and upload a safe copy.",
        ],
        unknown: [
            "حالة الفحص غير مؤكدة",
            "Security status unavailable",
            "حدث البيانات أو تواصل مع الدعم.",
            "Refresh the data or contact support.",
        ],
        ready: [
            "اجتازت الوثائق المرفوعة الفحص",
            "Uploaded documents passed scanning",
            "تأكد من إرفاق جميع الوثائق المطلوبة قبل إرسال الطلب.",
            "Ensure all required documents are attached before submission.",
        ],
    };

    const message = messages[readiness.state];

    const Icon = readiness.state === "ready"
        ? CheckCircle2
        : readiness.state === "pending"
            ? Clock3
            : readiness.state === "empty"
                ? FileText
                : ShieldAlert;

    return (
        <section
            className={
                `kh-verification-readiness is-${readiness.state}`
            }
            aria-live="polite"
        >
            <div className="kh-readiness-heading">
                <Icon size={24} aria-hidden="true" />

                <div>
                    <h3>{t(message[0], message[1])}</h3>
                    <p>{t(message[2], message[3])}</p>
                </div>
            </div>

            {readiness.total > 0 && (
                <>
                    <progress
                        value={readiness.clean}
                        max={readiness.total}
                        aria-label={t(
                            "تقدم الفحص الأمني",
                            "Security scan progress"
                        )}
                    />

                    <div className="kh-readiness-counts">
                        <span>
                            {t("اجتازت الفحص", "Passed")}
                            {" "}{readiness.clean}/{readiness.total}
                        </span>

                        <span>
                            {t("قيد الفحص", "Pending")}
                            {" "}{readiness.pending}
                        </span>

                        <span>
                            {t("تحتاج متابعة", "Needs attention")}
                            {" "}
                            {readiness.failed +
                                readiness.infected +
                                readiness.unknown}
                        </span>
                    </div>
                </>
            )}
        </section>
    );
}