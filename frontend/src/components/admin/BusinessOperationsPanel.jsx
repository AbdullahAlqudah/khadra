import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import api from "../../services/api";

const labels = {
    fully_accepted: ["Fully accepted", "مقبول بالكامل"],
    partially_accepted: ["Partially accepted", "مقبول جزئيا"],
    fully_rejected: ["Fully rejected", "مرفوض بالكامل"],
    invalid: ["Invalid receipt lines", "بنود استلام غير صحيحة"],
};

export default function BusinessOperationsPanel({ userId }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");
    const t = (en, arabic) => ar ? arabic : en;

    const query = useQuery({
        queryKey: ["erp-business-operations", userId],
        queryFn: async () => {
            const response = await api.get(
                "/admin/erp/business-operations"
            );

            return response.data.data;
        },
        enabled: Boolean(userId),
        retry: false,
        gcTime: 300000,
        staleTime: 0,
    });

    const report = query.data;
    const quality = report?.procurement?.quality;

    return (
        <section className="account-panel account-stack">
            <header className="flex flex-wrap justify-between gap-3">
                <h2 className="text-xl font-bold">
                    {t(
                        "Procurement and workforce operations",
                        "عمليات المشتريات والموارد البشرية"
                    )}
                </h2>

                <button
                    type="button"
                    className="account-secondary"
                    disabled={query.isFetching}
                    onClick={() => query.refetch()}
                >
                    {t("Refresh", "تحديث")}
                </button>
            </header>

            {query.isPending && (
                <p role="status">{t("Loading...", "جاري التحميل...")}</p>
            )}

            {query.isError && (
                <p role="alert">
                    {t("Unable to load report.", "تعذر تحميل التقرير.")}
                </p>
            )}

            {report && quality && (
                <>
                    <div className="grid gap-3 md:grid-cols-3">
                        <article className="rounded-xl border p-4">
                            <p>{t("Overdue orders", "أوامر شراء متأخرة")}</p>
                            <strong className="text-2xl">
                                {report.procurement.overdue_orders}
                            </strong>
                        </article>

                        <article className="rounded-xl border p-4">
                            <p>{t("Receipt lines", "بنود الاستلام")}</p>
                            <strong className="text-2xl">
                                {quality.total_lines}
                            </strong>
                        </article>

                        <article className="rounded-xl border p-4">
                            <p>{t("Workforce integrity", "سلامة بيانات الموظفين")}</p>
                            <strong>
                                {report.workforce.healthy
                                    ? t("Healthy", "سليم")
                                    : t("Review required", "يحتاج مراجعة")}
                            </strong>
                        </article>
                    </div>

                    <h3 className="font-bold">
                        {t("Receipt quality", "جودة الاستلام")}
                    </h3>

                    <div className="grid gap-3 md:grid-cols-2">
                        {Object.entries(quality.counts).map(
                            ([code, count]) => (
                                <article
                                    key={code}
                                    className="rounded-xl border p-4 flex justify-between"
                                >
                                    <span>
                                        {labels[code]?.[ar ? 1 : 0] ?? code}
                                    </span>
                                    <strong>{count}</strong>
                                </article>
                            )
                        )}
                    </div>

                    <p>
                        {t(
                            "Fully accepted line rate",
                            "نسبة البنود المقبولة بالكامل"
                        )}:{" "}
                        {quality.fully_accepted_line_rate == null
                            ? "—"
                            : `${quality.fully_accepted_line_rate}%`}
                    </p>

                    <p className="text-sm opacity-70">
                        {t(
                            "Rates are based on receipt line counts, not combined product quantities.",
                            "النسب مبنية على عدد بنود الاستلام وليس جمع كميات المنتجات المختلفة."
                        )}
                    </p>

                    <h3 className="font-bold">
                        {t("Purchase order status", "حالات أوامر الشراء")}
                    </h3>

                    {report.procurement.orders_by_status.map(row => (
                        <div
                            key={row.status}
                            className="flex justify-between border-b py-2"
                        >
                            <span>{row.status.replaceAll("_", " ")}</span>
                            <strong>{row.count}</strong>
                        </div>
                    ))}

                    <small>{report.checked_at}</small>
                </>
            )}
        </section>
    );
}