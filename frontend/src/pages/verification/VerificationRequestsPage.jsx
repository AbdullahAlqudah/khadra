import { useState } from "react";
import {
    useQuery,
    useQueryClient,
} from "@tanstack/react-query";

import { useTranslation } from "react-i18next";
import { Link, useNavigate, useSearchParams } from "react-router-dom";

import {
    ShieldCheck,
    Plus,
    FileCheck,
    ArrowUpRight,
} from "lucide-react";

import verificationService from "../../services/verificationService";

import VerificationRequestForm from "../../components/verification/VerificationRequestForm";

import VerificationStatus from "../../components/verification/VerificationStatus";

import { normalizeApiError } from "../../utils/apiErrors";

import "../../styles/onboarding.css";
import "../../styles/verification.css";

export default function VerificationRequestsPage() {
    const { i18n } = useTranslation();
    const navigate = useNavigate();
    const queryClient = useQueryClient();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [pagination, setPagination] = useState({ scope: null, cursor: null });
    const [creating, setCreating] = useState(false);

    const [searchParams, setSearchParams] = useSearchParams();

    const targetType = searchParams.get("target_type");
    const targetPublicId = searchParams.get("target_public_id");

    const scoped = Boolean(targetType && targetPublicId);

    const validTarget = scoped &&
        ["user", "organization", "partner", "partner_activity"]
            .includes(targetType) &&
        /^[0-9A-HJKMNP-TV-Z]{26}$/.test(targetPublicId);

    const verificationTarget = validTarget ? {
        type: targetType,
        public_id: targetPublicId,
    } : null;

    const scopeKey = `${targetType || "all"}:${targetPublicId || "all"}`;

    const cursor = pagination.scope === scopeKey
        ? pagination.cursor
        : null;

    function setCursor(value) {
        setPagination({
            scope: scopeKey,
            cursor: value,
        });
    }

    const requests = useQuery({
        queryKey: [
            "verification",
            "requests",
            cursor,
            targetType,
            targetPublicId,
        ],

        queryFn: () =>
            verificationService.list(
                cursor,
                scoped ? {
                    target_type: targetType,
                    target_public_id: targetPublicId,
                } : {}
            ),
    });

    const types = useQuery({
        queryKey: ["verification", "types"],
        queryFn: verificationService.types,
    });

    const items = requests.data?.items || [];

    function typeName(code) {
        const type = (types.data || []).find(
            (item) => item.code === code
        );

        return type
            ? ar ? type.name_ar : type.name_en
            : code;
    }

    function formatDate(value) {
        if (!value) return "—";

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? "—"
            : date.toLocaleDateString(
                ar ? "ar-JO" : "en-GB"
            );
    }

    async function handleCreated(result) {
        setCreating(false);
        setCursor(null);

        await queryClient.invalidateQueries({
            queryKey: ["verification", "requests"],
        });

        if (result?.public_id) {
            navigate(
                `/account/verification/${result.public_id}`
            );
        }
    }

    return (
        <div className="account-stack">
            <section className="account-panel">
                <div className="account-panel-heading">
                    <ShieldCheck size={28} />

                    <div>
                        <h2>
                            {t("طلبات التحقق", "Verification requests")}
                        </h2>

                        <p>
                            {t(
                                "إدارة طلبات التحقق التي أنشأتها ومتابعة حالتها.",
                                "Manage verification requests you created and track their status."
                            )}
                        </p>
                    </div>
                </div>

                <button
                    className="account-primary"
                    onClick={() =>
                        setCreating(!creating)
                    }
                >
                    <Plus size={19} />

                    {t("طلب تحقق جديد", "New verification request")}
                </button>
            </section>

            {scoped && (
                <section className="account-panel account-stack">
                    <strong>
                        {t(
                            "طلبات التحقق للجهة المحددة",
                            "Verification requests for the selected target"
                        )}
                    </strong>

                    <p>{targetPublicId}</p>

                    <small>
                        {t(
                            "يتم عرض طلبات الجهة المحددة عبر جميع الصفحات.",
                            "Showing requests for this target across all pages."
                        )}
                    </small>

                    <button
                        type="button"
                        className="account-secondary"
                        onClick={() => {
                            setCreating(false);
                            setCursor(null);
                            setSearchParams({});
                        }}
                    >
                        {t("عرض جميع الطلبات", "Show all requests")}
                    </button>
                </section>
            )}

            {scoped && (!validTarget || requests.isError) && (
                <section className="account-panel">
                    <p role="alert">
                        {t(
                            "تعذر الوصول إلى الجهة المحددة. تحقق من صلاحياتك.",
                            "Unable to access the selected target. Check your permissions."
                        )}
                    </p>
                </section>
            )}

            {creating && (!scoped || (validTarget && requests.isSuccess)) && (
                <section className="account-panel">
                    <h2 className="onboarding-title">
                        {t("إنشاء طلب تحقق", "Create verification request")}
                    </h2>

                    <VerificationRequestForm
                    key={`${targetType || "user"}:${targetPublicId || "self"}`}
                    target={verificationTarget}
                        onCreated={handleCreated}
                        onCancel={() => setCreating(false)}
                    />
                </section>
            )}

            {requests.isPending && (
                <section
                    className="account-panel"
                    role="status"
                >
                    {t("جاري التحميل...", "Loading...")}
                </section>
            )}

            {requests.isError && (
                <section className="account-panel">
                    <div
                        className="account-error"
                        role="alert"
                    >
                        {normalizeApiError(
                            requests.error
                        ).message}
                    </div>

                    <button
                        className="account-secondary"
                        onClick={() => requests.refetch()}
                    >
                        {t("إعادة المحاولة", "Retry")}
                    </button>
                </section>
            )}

            {requests.isSuccess && !items.length && (
                <section className="account-panel onboarding-empty">
                    <FileCheck size={46} />

                    <h3>
                        {t(
                            "لا توجد طلبات متاحة في هذه الصفحة",
                            "No available requests on this page"
                        )}
                    </h3>
                </section>
            )}

            {items.map((request) => (
                <section
                    className="account-panel onboarding-organization"
                    key={request.public_id}
                >
                    <div className="onboarding-icon">
                        <ShieldCheck size={26} />
                    </div>

                    <div className="onboarding-organization-info">
                        <h3>
                            {typeName(request.verification_type)}
                        </h3>

                        <p>{request.request_number}</p>

                        <p>
                            {t("نوع الجهة", "Target type")}:{" "}
                            {request.target_type}
                        </p>

                        {request.target_public_id && (
                            <small>
                                {request.target_public_id}
                            </small>
                        )}

                        <p>
                            {t("تاريخ الإنشاء", "Created")}:{" "}
                            {formatDate(request.created_at)}
                        </p>

                        <VerificationStatus
                            status={request.status}
                        />
                    </div>

                    <Link
                        className="account-secondary"
                        to={
                            `/account/verification/${request.public_id}`
                        }
                    >
                        {t("التفاصيل", "Details")}

                        <ArrowUpRight size={17} />
                    </Link>
                </section>
            ))}

            {(requests.data?.previous_cursor ||
                requests.data?.next_cursor) && (
                <nav className="onboarding-pagination">
                    <button
                        className="account-secondary"
                        disabled={
                            requests.isFetching ||
                            !requests.data.previous_cursor
                        }
                        onClick={() =>
                            setCursor(
                                requests.data.previous_cursor
                            )
                        }
                    >
                        {t("السابق", "Previous")}
                    </button>

                    <button
                        className="account-secondary"
                        disabled={
                            requests.isFetching ||
                            !requests.data.next_cursor
                        }
                        onClick={() =>
                            setCursor(
                                requests.data.next_cursor
                            )
                        }
                    >
                        {t("التالي", "Next")}
                    </button>
                </nav>
            )}
        </div>
    );
}