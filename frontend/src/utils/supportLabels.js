const labels = {
    open: ['Open', 'مفتوحة'], in_progress: ['In progress', 'قيد المعالجة'],
    waiting_customer: ['Waiting for customer', 'بانتظار العميل'], resolved: ['Resolved', 'تم الحل'], closed: ['Closed', 'مغلقة'],
    low: ['Low', 'منخفضة'], normal: ['Normal', 'عادية'], high: ['High', 'مرتفعة'], urgent: ['Urgent', 'عاجلة'],
    technical: ['Technical', 'تقنية'], order: ['Order', 'طلب'], payment: ['Payment', 'دفع'],
    service: ['Service', 'خدمة'], complaint: ['Complaint', 'شكوى'], other: ['Other', 'أخرى'],
    ticket_created: ['Your support ticket was received.', 'تم استلام تذكرة الدعم.'],
    staff_replied: ['Support replied to your ticket.', 'رد فريق الدعم على تذكرتك.'],
    customer_replied: ['A customer replied to an assigned ticket.', 'رد عميل على تذكرة مسندة إليك.'],
    status_changed: ['Your ticket status changed.', 'تم تحديث حالة تذكرتك.'],
};
export function supportLabel(code, ar) {
    return labels[code]?.[ar ? 1 : 0] || code || '—';
}
