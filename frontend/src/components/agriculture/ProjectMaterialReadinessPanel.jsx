import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { useAuthStore } from "../../stores/authStore";
import { formatMilli } from "../../utils/erpActionCenter";
import Pagination from "../common/Pagination";
import api from "../../services/api";

export default function ProjectMaterialReadinessPanel({
    projectId,
    ar,
}) {
    const user = useAuthStore(state => state.user);
    const permissions = user?.permissions ?? [];
    const allowed = permissions.includes("projects.view")
        && permissions.includes("inventory.view");

    const [expanded, setExpanded] = useState(false);
    const [page, setPage] = useState(1);

    const t = (a, e) => ar ? a : e;

    const query = useQuery({
        queryKey: ["projects", "material-readiness", user?.id, projectId, page],
        queryFn: async () => (
            await api.get(
                `/admin/projects/${projectId}/material-readiness`,
                { params: { page } }
            )
        ).data.data,
        enabled: allowed && expanded && Boolean(projectId),
        retry: false,
        gcTime: 0,
    });

    if (!allowed) return null;

    const labels = {
        available: t("كافٍ", "Available"),
        shortage: t("نقص في المواد", "Material shortage"),
        unavailable: t("الصنف غير متاح", "Item unavailable"),
        inventory_inconsistent: t("المخزون يحتاج مراجعة", "Inventory review required"),
    };

    return (
        <section className="account-panel account-stack">
            <div className="flex flex-wrap justify-between gap-3">
                <h3 className="font-bold">
                    {t("جاهزية مواد المشروع", "Project material readiness")}
                </h3>

                <button type="button" className="account-secondary"
                    aria-expanded={expanded}
                    onClick={() => setExpanded(!expanded)}>
                    {expanded ? t("إخفاء", "Hide") : t("فحص المواد", "Inspect materials")}
                </button>
            </div>

            {expanded && <>
                <p>
                    {t(
                        "المخزون المؤهل للتنفيذ هو مؤشر تخطيطي وليس حجزاً أو صرفاً.",
                        "Eligible stock is a planning indicator, not a reservation or material issue."
                    )}
                </p>

                <button type="button" className="account-secondary"
                    disabled={query.isFetching} onClick={() => query.refetch()}>
                    {t("تحديث", "Refresh")}
                </button>

                {query.isPending &&
                    <p role="status">{t("جار التحميل", "Loading")}</p>}

                {query.isError &&
                    <p role="alert">{t("تعذر فحص المواد", "Unable to inspect materials")}</p>}

                {query.data?.data?.length === 0 &&
                    <p>{t("لا توجد مواد مخططة", "No planned materials")}</p>}

                {query.data?.data?.map(row => (
                    <article key={row.public_id}
                        className="rounded-xl border p-4 space-y-2">
                        <strong>
                            {row.item?.[ar ? "name_ar" : "name_en"]
                                || row.item?.sku
                                || row.public_id}
                        </strong>

                        <p>{labels[row.status]}</p>

                        {[
                            ["required_milli", t("المطلوب", "Required")],
                            ["eligible_milli", t("المؤهل", "Eligible stock")],
                            ["shortage_milli", t("النقص", "Shortage")],
                        ].map(([key, label]) => (
                            <p key={key}>
                                {label}:{" "}
                                <bdi>{formatMilli(row[key])} {row.item?.unit}</bdi>
                            </p>
                        ))}
                    </article>
                ))}

                <Pagination meta={query.data}
                    onChange={setPage}
                    disabled={query.isFetching} />
            </>}
        </section>
    );
}