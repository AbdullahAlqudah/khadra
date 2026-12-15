import { useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import { useTranslation } from "react-i18next";

import {
    useQuery,
    useQueryClient,
    useMutation,
} from "@tanstack/react-query";

import {
    GraduationCap,
    Plus,
    ShieldCheck,
    LoaderCircle,
} from "lucide-react";

import expertService from "../../services/expertService";
import QualificationForm from "./QualificationForm";
import Pagination from "../common/Pagination";

import { normalizeApiError } from "../../utils/apiErrors";

export default function QualificationsPanel({
    specializations = [],
}) {
    const { i18n } = useTranslation();
    const navigate = useNavigate();
    const queryClient = useQueryClient();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [page, setPage] = useState(1);
    const [creating, setCreating] = useState(false);
    const [confirming, setConfirming] = useState(null);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");

    const query = useQuery({
        queryKey: ["expert", "qualifications", page],

        queryFn: () =>
            expertService.qualifications(page),
    });

    const verification = useMutation({
        mutationFn: (publicId) =>
            expertService.requestQualificationVerification(
                publicId
            ),

        onSuccess: (result) => {
            setConfirming(null);

            queryClient.invalidateQueries({
                queryKey: ["expert", "qualifications"],
            });

            queryClient.invalidateQueries({
                queryKey: ["verification", "requests"],
            });

            navigate(
                `/account/verification/${result.verification_public_id}`
            );
        },

        onError: (failure) => {
            setConfirming(null);

            setError(
                normalizeApiError(failure).message
            );
        },
    });

    function handleCreated() {
        setCreating(false);
        setPage(1);

        setSuccess(
            t(
                "تم تسجيل المؤهل بنجاح. يمكنك الآن طلب توثيقه.",
                "Qualification created. You can now request verification."
            )
        );

        queryClient.invalidateQueries({
            queryKey: ["expert", "qualifications"],
        });
    }

    const statusNames = {
        verified: t("موثق", "Verified"),
        unverified: t("غير موثق", "Unverified"),
        pending: t("قيد الانتظار", "Pending"),
        rejected: t("مرفوض", "Rejected"),
        expired: t("منتهي الصلاحية", "Expired"),
    };

    const typeNames = {
        academic_degree:
            t("درجة أكاديمية", "Academic degree"),

        professional_certificate:
            t("شهادة مهنية", "Professional certificate"),

        professional_license:
            t("ترخيص مهني", "Professional license"),

        training_certificate:
            t("شهادة تدريب", "Training certificate"),

        other: t("أخرى", "Other"),
    };

    const items = query.data?.items || [];

    return (
        <section className="account-panel">
            <div className="expert-toolbar">
                <div className="account-panel-heading">
                    <GraduationCap size={28} />

                    <div>
                        <h2>
                            {t(
                                "المؤهلات العلمية والمهنية",
                                "Professional qualifications"
                            )}
                        </h2>

                        <p>
                            {t(
                                "إدارة الشهادات والتراخيص وطلبات التوثيق.",
                                "Manage certificates, licenses and verification."
                            )}
                        </p>
                    </div>
                </div>

                {!creating && (
                    <button
                        type="button"
                        className="account-primary"
                        onClick={() => {
                            setCreating(true);
                            setSuccess("");
                            setError("");
                        }}
                    >
                        <Plus size={18} />

                        {t(
                            "إضافة مؤهل",
                            "Add qualification"
                        )}
                    </button>
                )}
            </div>

            {error && (
                <div className="account-error" role="alert">
                    {error}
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

            {creating && (
                <QualificationForm
                    specializations={specializations}
                    onCreated={handleCreated}
                    onCancel={() => setCreating(false)}
                />
            )}

            {query.isPending && (
                <div
                    className="activity-profile-loading"
                    role="status"
                >
                    <LoaderCircle
                        className="animate-spin"
                        size={24}
                    />

                    {t("جاري التحميل...", "Loading...")}
                </div>
            )}

            {query.isError && (
                <div className="account-error">
                    {
                        normalizeApiError(
                            query.error
                        ).message
                    }

                    <button
                        type="button"
                        className="account-secondary"
                        onClick={() => query.refetch()}
                    >
                        {t("إعادة المحاولة", "Retry")}
                    </button>
                </div>
            )}

            {query.isSuccess && items.length === 0 && (
                <div className="account-notice">
                    {t(
                        "لا توجد مؤهلات مسجلة.",
                        "No qualifications registered."
                    )}
                </div>
            )}

            {items.map((item) => {
                const retryable = [
                    "rejected",
                    "cancelled",
                    "expired",
                ].includes(item.request_status);

                const canRequest =
                    item.verification_status !== "verified" &&
                    (
                        !item.verification_public_id ||
                        retryable
                    );

                return (
                    <article
                        className="expert-qualification-card"
                        key={item.public_id}
                    >
                        <div className="expert-toolbar">
                            <div>
                                <h3>
                                    {ar
                                        ? item.title_ar
                                        : item.title_en ||
                                            item.title_ar}
                                </h3>

                                <p>
                                    {item.issuing_institution}
                                </p>
                            </div>

                            <span className="expert-status">
                                {
                                    statusNames[
                                        item.verification_status
                                    ] ||
                                    item.verification_status
                                }
                            </span>
                        </div>

                        <div className="expert-qualification-meta">
                            <div>
                                <small>
                                    {t("النوع", "Type")}
                                </small>

                                <strong>
                                    {
                                        typeNames[
                                            item.qualification_type
                                        ] ||
                                        item.qualification_type
                                    }
                                </strong>
                            </div>

                            <div>
                                <small>
                                    {t(
                                        "التخصص",
                                        "Specialization"
                                    )}
                                </small>

                                <strong>
                                    {(ar
                                        ? item.specialization_ar
                                        : item.specialization_en
                                    ) || "—"}
                                </strong>
                            </div>

                            <div>
                                <small>
                                    {t(
                                        "تاريخ الإصدار",
                                        "Issue date"
                                    )}
                                </small>

                                <strong>
                                    {item.issued_at || "—"}
                                </strong>
                            </div>

                            <div>
                                <small>
                                    {t(
                                        "تاريخ الانتهاء",
                                        "Expiry date"
                                    )}
                                </small>

                                <strong>
                                    {item.expires_at || "—"}
                                </strong>
                            </div>
                        </div>

                        <div className="expert-actions">
                            {item.verification_public_id && (
                                <Link
                                    className="account-secondary"
                                    to={
                                        `/account/verification/${item.verification_public_id}`
                                    }
                                >
                                    {t(
                                        "عرض طلب التحقق",
                                        "View verification request"
                                    )}
                                </Link>
                            )}

                            {canRequest && (
                                <button
                                    type="button"
                                    className="account-primary"
                                    disabled={
                                        verification.isPending
                                    }
                                    onClick={() => {
                                        setError("");
                                        setConfirming(
                                            item.public_id
                                        );
                                    }}
                                >
                                    <ShieldCheck size={18} />

                                    {retryable
                                        ? t(
                                            "إعادة طلب التوثيق",
                                            "Request verification again"
                                        )
                                        : t(
                                            "طلب التوثيق",
                                            "Request verification"
                                        )}
                                </button>
                            )}
                        </div>

                        {confirming === item.public_id && (
                            <div className="expert-confirmation">
                                <div>
                                    <strong>
                                        {t(
                                            "تأكيد إنشاء طلب تحقق",
                                            "Confirm verification request"
                                        )}
                                    </strong>

                                    <p>
                                        {t(
                                            "سيتم إنشاء طلب تحقق لتتمكن من إرفاق الوثائق المطلوبة.",
                                            "A verification request will be created so you can attach the required documents."
                                        )}
                                    </p>

                                    <div className="expert-actions">
                                        <button
                                            type="button"
                                            className="account-primary"
                                            disabled={
                                                verification.isPending
                                            }
                                            onClick={() =>
                                                verification.mutate(
                                                    item.public_id
                                                )
                                            }
                                        >
                                            {verification.isPending
                                                ? t(
                                                    "جاري الإنشاء...",
                                                    "Creating..."
                                                )
                                                : t(
                                                    "تأكيد",
                                                    "Confirm"
                                                )}
                                        </button>

                                        <button
                                            type="button"
                                            className="account-secondary"
                                            disabled={
                                                verification.isPending
                                            }
                                            onClick={() =>
                                                setConfirming(null)
                                            }
                                        >
                                            {t("إلغاء", "Cancel")}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        )}
                    </article>
                );
            })}

            <Pagination
                meta={query.data?.meta}
                onChange={setPage}
                disabled={
                    query.isFetching ||
                    verification.isPending
                }
            />
        </section>
    );
}