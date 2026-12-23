const formatDate = (value) => value.toISOString().slice(0, 10);
const dayMs = 86400000;

export function utcReportRange(days = 30, now = new Date()) {
    const end = new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate()));
    const start = new Date(end.getTime() - (days - 1) * dayMs);
    return { from: formatDate(start), to: formatDate(end) };
}

export function validReportRange(from, to, now = new Date()) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(from) || !/^\d{4}-\d{2}-\d{2}$/.test(to)) return false;
    const start = new Date(`${from}T00:00:00Z`);
    const end = new Date(`${to}T00:00:00Z`);
    if (!Number.isFinite(start.getTime()) || !Number.isFinite(end.getTime()) ||
        formatDate(start) !== from || formatDate(end) !== to) return false;
    const days = (end - start) / dayMs + 1;
    return from >= "2000-01-01" && to <= formatDate(now) && days >= 1 && days <= 92;
}

export function csvCell(value) {
    if (value == null) return '""';
    if (typeof value === "number" && Number.isFinite(value)) return String(value);
    let text = String(value);
    // Never permit a text cell to become a spreadsheet formula.
    if (/^\s*[=+\-@]/u.test(text) || /^[\t\r\n]/u.test(text)) text = "'" + text;
    return '"' + text.replace(/"/g, '""') + '"';
}

export function buildOperationalReportCsv(report, arabic = false) {
    const locale = arabic ? "ar" : "en";
    const { period, generated_at: generatedAt, sections } = report;
    const headings = arabic
        ? ["نوع السجل", "المجال", "المؤشر", "اسم المؤشر", "من", "إلى", "بداية المقارنة", "نهاية المقارنة", "تاريخ التوليد UTC", "التاريخ UTC", "تاريخ المقارنة UTC", "العدد الحالي", "العدد السابق", "الفرق"]
        : ["record_type", "section", "metric", "metric_label", "from", "to", "previous_from", "previous_to", "generated_at_utc", "date_utc", "previous_date_utc", "current_count", "previous_count", "change"];
    const rows = [headings];
    const meta = [period.from, period.to, period.previous_from, period.previous_to, generatedAt];
    for (const section of sections) {
        for (const metric of section.metrics) {
            rows.push(["period_total", section.key, metric.key, metric.label[locale], ...meta, "", "", metric.count, metric.previous_count, metric.change]);
            period.dates.forEach((date, index) => {
                const current = metric.daily[index];
                const previous = metric.previous_daily[index];
                rows.push(["daily", section.key, metric.key, metric.label[locale], ...meta, date, period.previous_dates[index], current, previous, current - previous]);
            });
        }
        for (const queue of section.queues) {
            rows.push(["current_snapshot", section.key, queue.key, queue.label[locale], ...meta, generatedAt.slice(0, 10), "", queue.count, "", ""]);
        }
    }
    return "\uFEFF" + rows.map(row => row.map(csvCell).join(",")).join("\r\n") + "\r\n";
}

export function downloadOperationalReport(report, arabic = false) {
    const content = buildOperationalReportCsv(report, arabic);
    const blob = new Blob([content], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = `khadra-operational-report-${report.period.from}-${report.period.to}.csv`;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}
