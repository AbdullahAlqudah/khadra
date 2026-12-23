import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import api from "../../services/api";
import ResourceForm from "../agriculture/ResourceForm";

export default function WarrantyIssueForm({ ar, userKey, pending, onSubmit }) {
    const t = (en, arabic) => ar ? arabic : en;
    const [input, setInput] = useState("");
    const [order, setOrder] = useState("");
    const valid = /^[0-9A-HJKMNP-TV-Z]{26}$/.test(input);
    const lines = useQuery({
        queryKey: ["warranty-eligible-lines", userKey, order],
        queryFn: async () => (await api.get("/admin/customer-care/warranties/order-lines", { params: { order } })).data.data,
        enabled: Boolean(order),
        retry: false,
        gcTime: 0,
    });
    const options = (lines.data || []).map(row => ({
        value: String(row.line_id),
        label: `${ar ? row.name_ar : row.name_en} · ${row.sku} · ${t("Retained", "الكمية المحتفظ بها")}: ${row.retained_quantity}`,
    }));

    return <section className="rounded-xl border p-4 account-stack">
        <form className="account-stack" onSubmit={event => {
            event.preventDefault();
            if (!valid || pending) return;
            if (order === input) lines.refetch();
            else setOrder(input);
        }}>
            <label className="account-field">{t("Order reference", "مرجع الطلب")}
                <input value={input} dir="ltr" maxLength={26} required disabled={pending} onChange={event => {
                    setInput(event.target.value.trim().toUpperCase());
                    setOrder("");
                }} />
            </label>
            <button className="account-secondary" type="submit" disabled={!valid || pending || lines.isFetching}>
                {t("Find eligible delivered items", "عرض البنود المستلمة المؤهلة")}
            </button>
        </form>
        {order && lines.isFetching && <p role="status">{t("Loading…", "جارٍ التحميل…")}</p>}
        {order && lines.isError && <p role="alert">{t("Order not found or unavailable.", "الطلب غير موجود أو تعذر عرضه.")}</p>}
        {order && lines.isSuccess && options.length === 0 && <p>{t("No eligible items without a warranty.", "لا توجد بنود مؤهلة دون ضمان.")}</p>}
        {order && lines.isSuccess && options.length > 0 && <ResourceForm
            key={order}
            fields={[
                { key: "marketplace_order_line_id", type: "select", label: t("Delivered item", "البند المستلم"), options, required: true },
                { key: "terms", type: "textarea", label: t("Warranty terms", "شروط الضمان"), maxLength: 10000, required: true },
                { key: "starts_on", type: "date", label: t("Start date", "تاريخ البداية"), required: true },
                { key: "ends_on", type: "date", label: t("End date", "تاريخ الانتهاء"), required: true },
            ]}
            pending={pending || lines.isFetching}
            label={t("Issue warranty", "إصدار الضمان")}
            onSubmit={onSubmit}
        />}
    </section>;
}
