import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { Link } from "react-router-dom";
import { LayoutDashboard, Download, RefreshCw } from "lucide-react";
import api from "../../services/api";
import { useAuthStore } from "../../stores/authStore";
import { utcReportRange, validReportRange, downloadOperationalReport } from "../../utils/operationalReport";

const scopes = [
    ["all", "All areas", "جميع المجالات"],
    ["commerce", "Marketplace", "السوق الإلكتروني"],
    ["supply", "Procurement and inventory", "المشتريات والمخزون"],
    ["services", "Services and projects", "الخدمات والمشاريع"],
    ["after_sales", "Equipment and customer care", "المعدات وخدمة العملاء"],
    ["digital", "Garden, AI and subscriptions", "الحدائق والذكاء الاصطناعي والاشتراكات"],
];

export default function AdminReportsPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");
    const user = useAuthStore(state => state.user);
    const userKey = user?.public_id ?? user?.id;
    if (!userKey || !user?.roles?.includes("super_admin")) {
        return <p role="alert">{ar ? "غير مصرح بالوصول." : "Access denied."}</p>;
    }
    return <ReportWorkspace key={userKey} userKey={userKey} ar={ar} />;
}

function ReportWorkspace({ userKey, ar }) {
    const t = (en, arabic) => ar ? arabic : en;
    const locale = ar ? "ar" : "en";
    const number = new Intl.NumberFormat(ar ? "ar-JO" : "en-US");
    const [draft, setDraft] = useState(() => ({ ...utcReportRange(30), scope: "all" }));
    const [applied, setApplied] = useState(draft);
    const [metricKey, setMetricKey] = useState("");
    const [exportError, setExportError] = useState(false);
    const valid = validReportRange(draft.from, draft.to);
    const today = utcReportRange(1).to;
    const query = useQuery({
        queryKey: ["operational-activity-report", userKey, applied.from, applied.to, applied.scope],
        queryFn: async () => (await api.get("/admin/reports/operational-activity", { params: applied })).data.data,
        retry: false,
        gcTime: 0,
        staleTime: 0,
    });
    const report = query.data;
    const metrics = report?.sections.flatMap(section => section.metrics) ?? [];
    const selected = metrics.find(metric => metric.key === metricKey) ?? metrics[0];
    const chartMax = Math.max(1, ...(selected?.daily ?? []), ...(selected?.previous_daily ?? []));

    function apply(event) {
        event.preventDefault();
        if (!valid) return;
        setExportError(false);
        setMetricKey("");
        if (applied.from === draft.from && applied.to === draft.to && applied.scope === draft.scope) {
            query.refetch();
        } else {
            setApplied({ ...draft });
        }
    }

    return <main className="account-stack" dir={ar ? "rtl" : "ltr"}>
        <header className="rounded-3xl bg-green-950 p-8 text-white">
            <LayoutDashboard size={40} aria-hidden="true" />
            <h1 className="mt-4 text-3xl font-bold">{t("Operational reports", "التقارير التشغيلية")}</h1>
            <p className="mt-2 text-green-100">{t("Compare recorded activity and review current operational queues.", "قارن النشاط المسجل وتابع قوائم العمل الحالية.")}</p>
        </header>

        <form className="account-panel account-stack" onSubmit={apply}>
            <div className="grid gap-4 md:grid-cols-3">
                <label className="account-field">
                    <span>{t("From (UTC)", "من تاريخ (UTC)")}</span>
                    <input type="date" value={draft.from} min="2000-01-01" max={today} required onChange={event => setDraft(value => ({ ...value, from: event.target.value }))} />
                </label>
                <label className="account-field">
                    <span>{t("To (UTC)", "إلى تاريخ (UTC)")}</span>
                    <input type="date" value={draft.to} min={draft.from || "2000-01-01"} max={today} required onChange={event => setDraft(value => ({ ...value, to: event.target.value }))} />
                </label>
                <label className="account-field">
                    <span>{t("Area", "المجال")}</span>
                    <select value={draft.scope} onChange={event => setDraft(value => ({ ...value, scope: event.target.value }))}>
                        {scopes.map(([key, en, arabic]) => <option key={key} value={key}>{t(en, arabic)}</option>)}
                    </select>
                </label>
            </div>
            <div className="flex flex-wrap items-center gap-2">
                {[7, 30, 90].map(days => <button key={days} type="button" className="account-secondary" onClick={() => setDraft(value => ({ ...value, ...utcReportRange(days) }))}>
                    {ar ? `آخر ${number.format(days)} أيام` : `Last ${days} days`}
                </button>)}
                <button type="submit" className="account-primary" disabled={!valid || query.isFetching}>{t("Apply filters", "تطبيق الفلاتر")}</button>
            </div>
            {!valid && <p role="alert" className="text-red-700">{t("Select a valid date range of at most 92 days, ending no later than today.", "اختر فترة صحيحة لا تتجاوز 92 يوماً ولا تمتد بعد اليوم.")}</p>}
        </form>

        {query.isPending && <p role="status">{t("Loading report…", "جارٍ تحميل التقرير…")}</p>}
        {query.isError && <section className="account-panel account-stack" role="alert">
            <p>{query.error?.response?.status === 403
                ? t("Report access requires the authorized administrator role and permissions.", "التقرير يتطلب دور المسؤول والصلاحيات المعتمدة.")
                : t("Could not load the report. Please try again.", "تعذر تحميل التقرير. حاول مجدداً.")}</p>
            <button type="button" className="account-secondary" disabled={query.isFetching} onClick={() => query.refetch()}>{t("Retry", "إعادة المحاولة")}</button>
        </section>}

        {report && !query.isError && <>
            <section className="account-panel account-stack">
                <div className="flex flex-wrap justify-between items-center gap-3">
                    <div>
                        <h2 className="text-xl font-bold">{t("Selected reporting period", "الفترة المحددة للتقرير")}</h2>
                        <p><bdi>{report.period.from} — {report.period.to}</bdi> · {number.format(report.period.days)} {t("days", "يوم")}</p>
                        <p className="text-sm">{t("Previous equal period", "الفترة السابقة المساوية")}: <bdi>{report.period.previous_from} — {report.period.previous_to}</bdi></p>
                        <p className="text-sm">{t("Generated at (UTC)", "وقت التوليد (UTC)")}: <bdi>{report.generated_at}</bdi></p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <button type="button" className="account-secondary" disabled={query.isFetching} onClick={() => query.refetch()}>
                            <RefreshCw size={16} aria-hidden="true" /> {t("Refresh", "تحديث")}
                        </button>
                        <button type="button" className="account-primary" disabled={query.isFetching} onClick={() => {
                            try { downloadOperationalReport(report, ar); setExportError(false); }
                            catch { setExportError(true); }
                        }}><Download size={16} aria-hidden="true" /> {t("Export CSV", "تصدير CSV")}</button>
                    </div>
                </div>
                {exportError && <p role="alert">{t("Export failed. Try again.", "تعذر التصدير. حاول مجدداً.")}</p>}
                {report.period.includes_today && <p className="text-sm text-amber-800">{t("Today is a partial day; comparison totals may change.", "اليوم لم ينتهِ بعد؛ قد تتغير أرقام المقارنة.")}</p>}
                <p className="text-sm">{t("These are counts of stored records and milestones, not unique customers, historical status reconstructions or financial totals.", "هذه أعداد السجلات والمراحل المسجلة، وليست أعداد عملاء فريدين أو إعادة بناء للحالات التاريخية أو إجماليات مالية.")}</p>
            </section>

            {report.sections.map(section => <section key={section.key} className="account-panel account-stack">
                <h2 className="text-xl font-bold">{section.label[locale]}</h2>
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    {section.metrics.map(metric => <article key={metric.key} className="rounded-xl border border-slate-200 p-4 account-stack">
                        <h3 className="font-medium">{metric.label[locale]}</h3>
                        <strong className="text-3xl font-semibold text-green-800">{number.format(metric.count)}</strong>
                        <p className="text-sm">{t("Previous", "السابق")}: {number.format(metric.previous_count)}</p>
                        <p className="text-sm">{t("Change", "الفرق")}: <bdi>{metric.change > 0 ? "+" : ""}{number.format(metric.change)}</bdi></p>
                        <button type="button" className="account-secondary" onClick={() => { setMetricKey(metric.key); document.getElementById("daily-report-comparison")?.scrollIntoView({ block: "start" }); }}>
                            {t("Show daily counts", "عرض الأعداد اليومية")}
                        </button>
                    </article>)}
                </div>
                {section.queues.length > 0 && <>
                    <h3 className="font-semibold">{t("Current queues — not filtered by period", "قوائم العمل الحالية — غير مقيّدة بالفترة")}</h3>
                    <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {section.queues.map(queue => <div key={queue.key} className="rounded-xl bg-slate-50 p-4">
                            <dt>{queue.label[locale]}</dt><dd className="text-2xl font-bold">{number.format(queue.count)}</dd>
                        </div>)}
                    </dl>
                </>}
            </section>)}

            {selected && <section id="daily-report-comparison" className="account-panel account-stack">
                <h2 className="text-xl font-bold">{t("Daily comparison", "المقارنة اليومية")}</h2>
                <label className="account-field">{t("Metric", "المؤشر")}
                    <select value={selected.key} onChange={event => setMetricKey(event.target.value)}>
                        {metrics.map(metric => <option value={metric.key} key={metric.key}>{metric.label[locale]}</option>)}
                    </select>
                </label>
                <div className="max-h-[32rem] overflow-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="sticky top-0 bg-slate-100">
                            <tr><th scope="col" className="p-2 text-start">{t("Date", "التاريخ")}</th>
                                <th scope="col" className="p-2 text-start">{t("Current", "الحالي")}</th>
                                <th scope="col" className="p-2 text-start">{t("Previous date", "التاريخ السابق")}</th>
                                <th scope="col" className="p-2 text-start">{t("Previous", "السابق")}</th></tr>
                        </thead>
                        <tbody>{report.period.dates.map((date, i) => <tr className="border-t" key={date}>
                            <td className="p-2"><bdi>{date}</bdi></td>
                            <td className="p-2 min-w-24">
                                <span>{number.format(selected.daily[i])}</span>
                                <div className="mt-1 h-2 rounded-full bg-slate-100" aria-hidden="true">
                                    <div className="h-2 rounded-full bg-green-700" style={{ width: `${selected.daily[i] / chartMax * 100}%` }} />
                                </div>
                            </td>
                            <td className="p-2"><bdi>{report.period.previous_dates[i]}</bdi></td>
                            <td className="p-2 min-w-24">
                                <span>{number.format(selected.previous_daily[i])}</span>
                                <div className="mt-1 h-2 rounded-full bg-slate-100" aria-hidden="true">
                                    <div className="h-2 rounded-full bg-slate-500" style={{ width: `${selected.previous_daily[i] / chartMax * 100}%` }} />
                                </div>
                            </td>
                        </tr>)}</tbody>
                    </table>
                </div>
            </section>}
            <section className="account-panel account-stack">
                <h2 className="text-lg font-semibold">{t("Related reports", "تقارير مرتبطة")}</h2>
                <div className="flex flex-wrap gap-2">
                    <Link to="/admin/unified-finance" className="account-secondary">{t("Financial overview", "المتابعة المالية")}</Link>
                    <Link to="/admin/inventory" className="account-secondary">{t("Inventory control", "رقابة المخزون")}</Link>
                    <Link to="/admin/modules" className="account-secondary">{t("Management center", "مركز الإدارة")}</Link>
                </div>
            </section>
        </>}
    </main>;
}
