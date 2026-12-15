import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import operationsWorkflowService from "../../services/operationsWorkflowService";
import { workflowLabels } from "../../utils/operationsWorkflow";
import "./ErpActionCenter.css";

export default function OperationsWorkflowPanel({ userId }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");

    const query = useQuery({
        queryKey: ["operations-workflow-audit", userId],
        queryFn: operationsWorkflowService.audit,
        enabled: Boolean(userId),
        retry: false,
        gcTime: 300000,
        staleTime: 0,
    });

    const report = query.data;

    const sections = report ? [
        {
            title: ar ? "مخالفات تشغيلية" : "Integrity violations",
            records: report.violations,
        },
        {
            title: ar ? "تحتاج متابعة" : "Needs attention",
            records: report.attention,
        },
    ] : [];

    return (
        <section
            className="kea-workspace"
            dir={ar ? "rtl" : "ltr"}
        >
            <header className="kea-header">
                <div>
                    <small>ERP / Equipment & Logistics</small>

                    <h2>
                        {ar
                            ? "المعدات والصيانة واللوجستيات"
                            : "Equipment, maintenance and logistics"}
                    </h2>
                </div>

                <button
                    type="button"
                    disabled={query.isFetching}
                    onClick={() => query.refetch()}
                >
                    {ar ? "تحديث" : "Refresh"}
                </button>
            </header>

            {query.isPending && (
                <p>{ar ? "جاري التحميل..." : "Loading..."}</p>
            )}

            {query.isError && (
                <p role="alert">
                    {ar
                        ? "تعذر تحميل التقرير."
                        : "Unable to load workflow report."}
                </p>
            )}

            {report && (
                <>
                    <div className="kea-notice">
                        {report.healthy
                            ? (ar
                                ? "لا توجد مخالفات ضمن قواعد الفحص الحالية."
                                : "No violations detected by the current checks.")
                            : (ar
                                ? "توجد مخالفات تشغيلية تتطلب المراجعة."
                                : "Operational violations require review.")}
                    </div>

                    {sections.map((section) => (
                        <div key={section.title}>
                            <h3>{section.title}</h3>

                            <div className="kea-list">
                                {Object.entries(section.records).map(
                                    ([code, count]) => (
                                        <article
                                            className="kea-row"
                                            key={code}
                                        >
                                            <div>
                                                <strong>
                                                    {workflowLabels[code]?.[ar ? 1 : 0] ?? code}
                                                </strong>
                                            </div>

                                            <strong
                                                className={`kea-count ${
                                                    count > 0
                                                        ? "kea-critical"
                                                        : ""
                                                }`}
                                            >
                                                {count}
                                            </strong>
                                        </article>
                                    )
                                )}
                            </div>
                        </div>
                    ))}

                    <small>
                        {ar ? "آخر فحص: " : "Last checked: "}
                        {report.checked_at}
                    </small>
                </>
            )}
        </section>
    );
}