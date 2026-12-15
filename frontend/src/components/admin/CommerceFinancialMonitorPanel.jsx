import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import {
    ShieldCheck,
    AlertTriangle,
    RefreshCw,
} from "lucide-react";

import {
    commerceFinancialMonitorService,
} from "../../services/commerceFinancialMonitorService";

import {
    financialHealth,
    financialViolationLabel,
} from "../../utils/commerceFinancialMonitor";

export default function CommerceFinancialMonitorPanel({
    userId,
}) {
    const { i18n } = useTranslation();

    const language = i18n.language?.startsWith("ar")
        ? "ar"
        : "en";

    const t = (ar, en) => language === "ar" ? ar : en;

    const query = useQuery({
        queryKey: ["commerce-financial-monitor", userId],
        queryFn: commerceFinancialMonitorService.inspect,
        enabled: Boolean(userId),
        retry: false,
        gcTime: 300000,
        staleTime: 60000,
        refetchOnWindowFocus: false,
    });

    const report = query.data;
    const health = financialHealth(report);

    const cards = [
        [
            t("المدفوعات المحصلة", "Captured payments"),
            report?.counts?.captured_payments,
        ],
        [
            t("المرتجعات المستردة", "Refunded returns"),
            report?.counts?.refunded_returns,
        ],
        [
            t("التسويات المالية", "Settlements"),
            report?.counts?.settlements,
        ],
        [
            t("القيود المحاسبية", "Journal entries"),
            report?.counts?.journal_entries,
        ],
    ];

    if (!userId) return null;

    return (
        <section
            className="space-y-5 rounded-2xl border border-slate-200 bg-white p-5"
            dir={language === "ar" ? "rtl" : "ltr"}
        >
            <header className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="text-lg font-bold text-slate-900">
                        {t("سلامة العمليات المالية", "Financial integrity")}
                    </h2>

                    <p className="mt-1 text-sm text-slate-500">
                        {t(
                            "تدقيق للقراءة فقط على معاملات السوق",
                            "Read-only marketplace transaction checks"
                        )}
                    </p>
                </div>

                <button
                    type="button"
                    disabled={query.isFetching}
                    onClick={() => query.refetch()}
                    className="flex items-center gap-2 rounded-xl border px-4 py-2 text-sm disabled:opacity-50"
                >
                    <RefreshCw
                        size={16}
                        className={query.isFetching ? "animate-spin" : ""}
                    />

                    {t("إعادة التدقيق", "Refresh checks")}
                </button>
            </header>

            {query.isPending && (
                <p role="status" className="text-sm text-slate-500">
                    {t("جار التدقيق...", "Checking financial records...")}
                </p>
            )}

            {query.isError && (
                <p role="alert" className="rounded-xl bg-red-50 p-4 text-sm text-red-800">
                    {t(
                        "تعذر التحقق من سلامة العمليات المالية.",
                        "Financial integrity could not be verified."
                    )}
                </p>
            )}

            {!query.isError && report && (
                <>
                    <div
                        role="status"
                        className={`flex items-center gap-3 rounded-xl p-4 ${
                            health === "healthy"
                                ? "bg-emerald-50 text-emerald-800"
                                : "bg-amber-50 text-amber-900"
                        }`}
                    >
                        {health === "healthy"
                            ? <ShieldCheck size={24} />
                            : <AlertTriangle size={24} />
                        }

                        <div>
                            <p className="font-semibold">
                                {health === "healthy"
                                    ? t("لا توجد مخالفات مكتشفة", "No violations detected")
                                    : health === "unknown"
                                        ? t("حالة غير معروفة", "Unknown status")
                                        : t("تحتاج إلى مراجعة", "Review required")
                                }
                            </p>

                            {report.checked_at && (
                                <p className="text-xs">
                                    {new Date(report.checked_at).toLocaleString(
                                        language === "ar" ? "ar-JO" : "en-GB",
                                        { timeZone: "Asia/Amman" }
                                    )}
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        {cards.map(([label, count]) => (
                            <div
                                key={label}
                                className="rounded-xl border border-slate-200 p-4"
                            >
                                <p className="text-sm text-slate-500">
                                    {label}
                                </p>

                                <p className="mt-2 text-2xl font-bold text-slate-900">
                                    {Number.isSafeInteger(count)
                                        ? count.toLocaleString()
                                        : "—"}
                                </p>
                            </div>
                        ))}
                    </div>

                    {Array.isArray(report.violations) &&
                        report.violations.length > 0 && (
                        <div className="space-y-2">
                            <h3 className="font-semibold">
                                {t("المخالفات المكتشفة", "Detected violations")}
                            </h3>

                            {report.violations.map((item, index) => (
                                <div
                                    key={`${item.type}-${index}`}
                                    className="flex justify-between gap-3 rounded-xl border border-red-100 bg-red-50 p-3 text-sm text-red-900"
                                >
                                    <span>
                                        {financialViolationLabel(
                                            item.type,
                                            language
                                        )}
                                    </span>

                                    <strong>{item.count}</strong>
                                </div>
                            ))}
                        </div>
                    )}
                </>
            )}
        </section>
    );
}