import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import erpActionCenterService from "../../services/erpActionCenterService";
import { formatMilli } from "../../utils/erpActionCenter";

export default function ErpExceptionDetails({
    userId,
    target,
    ar,
    onClose,
}) {
    const [page, setPage] = useState(1);
    const stock = target.endpoint === "stock";

    const query = useQuery({
        queryKey: [
            "erp-action-center",
            userId,
            target.endpoint,
            target.type,
            page,
        ],
        queryFn: () => erpActionCenterService[
            target.endpoint
        ](target.type, page),
        enabled: Boolean(userId),
        retry: false,
        gcTime: 0,
    });

    const records = query.data?.data ?? [];

    return (
        <section className="kea-details">
            <header className="kea-header">
                <h3>{ar ? "تفاصيل السجلات" : "Record details"}</h3>

                <button type="button" onClick={onClose}>
                    {ar ? "إغلاق" : "Close"}
                </button>
            </header>

            {query.isPending && (
                <p>{ar ? "جاري التحميل..." : "Loading..."}</p>
            )}

            {query.isError && (
                <p role="alert">
                    {ar ? "تعذر تحميل السجلات." : "Unable to load records."}
                </p>
            )}

            {query.isSuccess && records.length === 0 && (
                <p>{ar ? "لا توجد سجلات." : "No records."}</p>
            )}

            {records.length > 0 && (
                <div className="kea-table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>

                                <th>
                                    {ar ? "الكمية" : "Quantity"}
                                </th>

                                <th>
                                    {stock
                                        ? (ar ? "المحجوز" : "Reserved")
                                        : (ar ? "تاريخ الانتهاء" : "Expiry")}
                                </th>

                                {!stock && (
                                    <th>{ar ? "الحالة" : "Status"}</th>
                                )}
                            </tr>
                        </thead>

                        <tbody>
                            {records.map((record) => (
                                <tr key={record.id}>
                                    <td>{record.id}</td>

                                    <td>
                                        {formatMilli(
                                            stock
                                                ? record.on_hand_milli
                                                : record.quantity_milli
                                        )}
                                    </td>

                                    <td>
                                        {stock
                                            ? formatMilli(record.reserved_milli)
                                            : record.expires_at}
                                    </td>

                                    {!stock && <td>{record.status}</td>}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <div className="kea-pagination">
                <button
                    type="button"
                    disabled={page <= 1 || query.isFetching}
                    onClick={() => setPage((value) => value - 1)}
                >
                    {ar ? "السابق" : "Previous"}
                </button>

                <span>
                    {page} / {query.data?.meta?.last_page ?? 1}
                </span>

                <button
                    type="button"
                    disabled={
                        page >= (query.data?.meta?.last_page ?? 1)
                        || query.isFetching
                    }
                    onClick={() => setPage((value) => value + 1)}
                >
                    {ar ? "التالي" : "Next"}
                </button>
            </div>
        </section>
    );
}