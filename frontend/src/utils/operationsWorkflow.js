export function canCancelRental(record) {
    if (!record) {
        return false;
    }

    return record.status === "requested"
        || (
            record.status === "confirmed"
            && /^(0+)$/.test(String(record.total_minor))
        );
}

export function validRentalDates(start, end) {
    const pattern = /^\d{4}-\d{2}-\d{2}$/;

    if (!pattern.test(start) || !pattern.test(end)) {
        return false;
    }

    const from = new Date(`${start}T00:00:00Z`);
    const to = new Date(`${end}T00:00:00Z`);

    if (
        Number.isNaN(from.getTime())
        || Number.isNaN(to.getTime())
        || from.toISOString().slice(0, 10) !== start
        || to.toISOString().slice(0, 10) !== end
    ) {
        return false;
    }

    const days = (to - from) / 86400000 + 1;

    return days >= 1 && days <= 365;
}

export const workflowLabels = {
    overlapping_rental_pairs: [
        "Overlapping rental pairs",
        "حجوزات معدات متعارضة",
    ],
    multiple_active_rentals: [
        "Multiple active rentals",
        "عمليات تأجير نشطة مكررة",
    ],
    maintenance_rental_conflicts: [
        "Maintenance and rental conflicts",
        "تعارض الصيانة والتأجير",
    ],
    invalid_delivery_assignments: [
        "Invalid delivery assignments",
        "تعيينات توصيل غير صحيحة",
    ],
    duplicate_vehicle_assignments: [
        "Duplicate vehicle assignments",
        "تعيينات مركبات مكررة",
    ],
    duplicate_driver_assignments: [
        "Duplicate driver assignments",
        "تعيينات سائقين مكررة",
    ],
    overdue_rentals: [
        "Overdue equipment returns",
        "معدات متأخرة في الإرجاع",
    ],
    expired_uncollected_rentals: [
        "Expired uncollected rentals",
        "حجوزات منتهية دون استلام",
    ],
    overdue_maintenance: [
        "Overdue maintenance",
        "صيانة متأخرة",
    ],
    overdue_deliveries: [
        "Overdue deliveries",
        "عمليات توصيل متأخرة",
    ],
    expired_driver_licenses: [
        "Expired driver licenses",
        "رخص قيادة منتهية",
    ],
};