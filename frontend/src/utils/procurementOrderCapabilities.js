// Mirror the read-side workflow hints; the API remains the authority for all writes.
export function procurementOrderCapabilities(detail) {
    const order = detail?.order;
    const lines = Array.isArray(detail?.lines) ? detail.lines : [];
    const status = detail?.supplier_response?.status ?? null;
    const mapped = lines.filter(line =>
        line.supplier_product_id != null &&
        typeof line.supplier_unit === "string" &&
        line.supplier_unit.trim() !== ""
    ).length;
    const anyMapping = lines.some(line => line.supplier_product_id != null || line.supplier_unit != null);
    const mapping = !lines.length ? "incomplete" : mapped === lines.length ? "managed"
        : anyMapping ? "incomplete" : "manual";
    const receiptStatus = ["ordered", "partially_received"].includes(order?.status);
    const canReceive = receiptStatus && (
        mapping === "managed" ? status === "dispatched"
            : mapping === "manual" && [null, "accepted", "preparing", "dispatched"].includes(status)
    );
    return {
        mapping,
        canReceive,
        canCancel: Boolean(order && detail?.workflow?.can_cancel === true &&
            ["draft", "ordered"].includes(order.status)),
    };
}
