const statuses = {
    submitted: ["Submitted", "تم التقديم"],
    under_review: ["Under review", "قيد المراجعة"],
    approved: ["Approved", "مقبولة"],
    rejected: ["Rejected", "مرفوضة"],
    resolved: ["Resolved", "تمت المعالجة"],
};
export function warrantyStatusLabel(status, ar) {
    return statuses[status]?.[ar ? 1 : 0] ?? status;
}
