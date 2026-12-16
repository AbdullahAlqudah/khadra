import BusinessOperationsPanel from "./BusinessOperationsPanel";
import OperationsWorkflowPanel from "./OperationsWorkflowPanel";
import { useState } from "react";
import { Link } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import erpActionCenterService from "../../services/erpActionCenterService";
import {
    findingLabel,
    detailTarget,
} from "../../utils/erpActionCenter";
import ErpExceptionDetails from "./ErpExceptionDetails";
import "./ErpActionCenter.css";

const priorities = {
    critical: ["Critical", "حرج"],
    warning: ["Needs attention", "يحتاج متابعة"],
    information: ["Information", "معلومات"],
    clear: ["Clear", "سليم"],
};

export default function ErpActionCenter({ userId }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");

    const [filter, setFilter] = useState("all");
    const [selected, setSelected] = useState(null);

    const query = useQuery({
        queryKey: ["erp-action-center", userId, "overview"],
        queryFn: erpActionCenterService.overview,
        enabled: Boolean(userId),
        retry: false,
        refetchOnWindowFocus: false,
        gcTime: 300000,
        staleTime: 60000,
    });

    const report = query.data;

    const findings = (report?.findings ?? []).filter(
        (finding) =>
            filter === "all" || finding.priority === filter
    );

    const target = selected ? detailTarget(selected) : null;

    return (
        <section
            className="kea-workspace"
            dir={ar ? "rtl" : "ltr"}
        >
            <header className="kea-header">
                <div>
                    <small>ERP / Operations</small>

                    <h2>
                        {ar
                            ? "مركز العمليات التشغيلية"
                            : "Operations control center"}
                    </h2>
                </div>

                <button
                    type="button"
                    disabled={query.isFetching}
                    onClick={() => query.refetch()}
                >
                    {ar ? "تحديث البيانات" : "Refresh data"}
                </button>
            </header>

            {query.isPending && (
                <p>{ar ? "جاري التحميل..." : "Loading..."}</p>
            )}

            {query.isError && (
                <p role="alert">
                    {ar
                        ? "تعذر تحميل تقرير العمليات."
                        : "Unable to load operations report."}
                </p>
            )}

            {report && (
                <>
                    <div className="kea-grid">
                        {Object.entries(report.summary).map(
                            ([key, value]) => (
                                <button
                                    key={key}
                                    type="button"
                                    aria-pressed={filter === key}
                                    className={`kea-card kea-${key}`}
                                    onClick={() => {
                                        setFilter(
                                            filter === key ? "all" : key
                                        );
                                        setSelected(null);
                                    }}
                                >
                                    <span>
                                        {priorities[key]?.[ar ? 1 : 0]}
                                    </span>

                                    <strong>{value}</strong>
                                </button>
                            )
                        )}
                    </div>

                    <div className="kea-notice">
                        {ar
                            ? "الأرقام تمثل نتائج قواعد الفحص، وقد تتداخل السجلات بين أكثر من قاعدة."
                            : "Counts represent audit findings. Records may overlap across checks."}
                    </div>

                    <div className="kea-list">
                        {findings.map((finding) => (
                            <article
                                key={finding.code}
                                className="kea-row"
                            >
                                <div>
                                    <strong>
                                        {findingLabel(finding.code, ar)}
                                    </strong>

                                    <small>
                                        {priorities[
                                            finding.priority
                                        ]?.[ar ? 1 : 0]}
                                    </small>
                                </div>

                                <strong className="kea-count">
                                    {finding.count}
                                </strong>

                                {finding.code.startsWith("procurement_")
                                    && finding.count > 0 && (
                                        <Link to="/admin/procurement"
                                            className="account-secondary">
                                            {ar ? "متابعة المشتريات" : "Manage procurement"}
                                        </Link>
                                )}

                                {detailTarget(finding.code)
                                    && finding.count > 0 && (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setSelected(finding.code)
                                        }
                                    >
                                        {ar ? "التفاصيل" : "Details"}
                                    </button>
                                )}
                            </article>
                        ))}

                        {findings.length === 0 && (
                            <p>
                                {ar
                                    ? "لا توجد نتائج ضمن هذا التصنيف."
                                    : "No findings in this category."}
                            </p>
                        )}
                    </div>

                    {target && (
                        <ErpExceptionDetails
                            key={selected}
                            userId={userId}
                            target={target}
                            ar={ar}
                            onClose={() => setSelected(null)}
                        />
                    )}

                    <small>
                        {ar ? "آخر تحديث: " : "Last checked: "}
                        {report.checked_at}
                    </small>
                </>
            )}
            <OperationsWorkflowPanel
        key={`workflow-${userId}`}
        userId={userId}
    />
            <BusinessOperationsPanel
                key={`business-${userId}`}
                userId={userId}
            />
</section>
    );
}