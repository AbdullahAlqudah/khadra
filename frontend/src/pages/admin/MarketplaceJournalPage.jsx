import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import FormError from "../../components/common/FormError";
import Pagination from "../../components/common/Pagination";
import { marketplaceService } from "../../services/marketplaceService";
import { useAuthStore } from "../../stores/authStore";
import { normalizeApiError } from "../../utils/apiErrors";
import "../../styles/account.css";

export default function MarketplaceJournalPage() {
    const { i18n } = useTranslation();
    const canRead = useAuthStore((state) => Boolean(state.user?.permissions?.includes("finance.view")));
    const [criteria, setCriteria] = useState({ order: "", page: 1 });
    const arabic = i18n.language.startsWith("ar");
    const t = (ar, en) => arabic ? ar : en;
    const units = new Intl.NumberFormat(i18n.language);
    const query = useQuery({
        queryKey: ["marketplace-journal", criteria],
        queryFn: () => marketplaceService.journal(criteria.order, criteria.page),
        enabled: canRead,
    });
    if (!canRead) return <Navigate to="/forbidden" replace />;

    const types = {
        capture: t("تحصيل تجريبي", "Sandbox capture"),
        refund: t("استرداد تجريبي", "Sandbox refund"),
        settlement: t("تسوية تجريبية", "Sandbox settlement"),
    };
    const failure = query.error && normalizeApiError(query.error);

    return <main className="account-panel account-stack">
        <h1 className="text-xl font-bold">{t("دفتر القيود التجريبي", "Sandbox journal")}</h1>
        <form className="onboarding-actions" onSubmit={(event) => {
            event.preventDefault();
            setCriteria({ order: String(new FormData(event.currentTarget).get("order") || "").trim(), page: 1 });
        }}>
            <label className="account-field">{t("معرّف الطلب", "Order ID")}
                <input name="order" dir="ltr" maxLength={26} minLength={26} />
            </label>
            <button type="submit" className="account-primary">{t("تصفية", "Filter")}</button>
        </form>
        {query.isPending && <p role="status">{t("جارٍ التحميل…", "Loading…")}</p>}
        {failure && <FormError message={Object.values(failure.errors).flat()[0] || failure.message} />}
        {query.isSuccess && !query.data.data.length && <p>{t("لا توجد قيود.", "No journal entries found.")}</p>}
        {query.isSuccess && <ul className="account-stack">{query.data.data.map((entry) => <li key={entry.source_public_id} className="account-panel account-stack">
            <h2>{types[entry.source_type]} · <bdi>{entry.currency}</bdi></h2>
            <p>{t("الطلب", "Order")} <bdi>{entry.order_public_id}</bdi> · <bdi>{entry.occurred_at} UTC</bdi></p>
            {!entry.lines.length ? <p>{t("قيد صفري", "Zero-value entry")}</p> :
                <div className="overflow-x-auto"><table className="w-full text-start">
                    <caption className="text-start">{t("المبالغ بأصغر وحدة للعملة", "Amounts in minor currency units")}</caption>
                    <thead><tr><th scope="col">{t("الحساب", "Account")}</th>
                        <th scope="col">{t("مدين", "Debit")}</th><th scope="col">{t("دائن", "Credit")}</th></tr></thead>
                    <tbody>{entry.lines.map((line) => <tr key={line.account_code}>
                        <td>{arabic ? line.name_ar : line.name_en}</td><td>{units.format(line.debit_minor)}</td>
                        <td>{units.format(line.credit_minor)}</td>
                    </tr>)}</tbody>
                </table></div>}
        </li>)}</ul>}
        <Pagination meta={query.data?.meta} onChange={(page) => setCriteria((previous) => ({ ...previous, page }))} />
    </main>;
}
