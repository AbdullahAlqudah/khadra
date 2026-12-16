import { useQuery } from "@tanstack/react-query";
import { procurementFinanceService } from "../../services/procurementFinanceService";
import { useAuthStore } from "../../stores/authStore";
import "./ProcurementFinancePanel.css";

export default function ProcurementReconciliationPanel({ organization, ar }) {
    const t = (a, e) => ar ? a : e;
    const actor = useAuthStore(state => state.user);
    const canRead = actor?.roles?.includes("super_admin") && actor?.permissions?.includes("procurement.view");
    const query = useQuery({
        queryKey: ["procurement-reconciliation", organization],
        queryFn: () => procurementFinanceService.reconciliation(organization),
        enabled: false,
        retry: false,
    });
    const data = query.data;
    const codes = {
        pending_balance_exceeded: t(
            "الدفعات المعلقة تتجاوز الرصيد المستحق",
            "Pending payments exceed outstanding balance"
        ),
        invalid_external_confirmation: t(
            "اعتماد خارجي غير صالح",
            "Invalid external payment confirmation"
        ),
        overpayment: t("دفعات تتجاوز القيمة المقبولة", "Overpayment"),
        outstanding_mismatch: t("عدم تطابق الرصيد المستحق", "Outstanding balance mismatch"),
        payment_total_mismatch: t("عدم تطابق إجمالي الدفعات المؤكدة", "Confirmed payment total mismatch"),
        status_mismatch: t("حالة مالية غير متطابقة", "Financial status mismatch"),
    };
    const issues = Array.isArray(data?.issues) ? data.issues : [];
    const valid = typeof data?.healthy === "boolean" && Number.isInteger(data?.checked) &&
        Array.isArray(data?.issues) && data.healthy === (issues.length === 0);
    if (!canRead) return null;
    return <section className="procurement-finance account-panel" dir={ar ? "rtl" : "ltr"}>
        <header>
            <h2>{t("التسوية المالية للمشتريات", "Procurement financial reconciliation")}</h2>
            <p>{t("تحقق من الأرصدة والدفعات المسجلة للمؤسسة دون تعديلها.", "Check recorded balances and payments for this organization without changing them.")}</p>
        </header>
        <button type="button" className="account-secondary" disabled={query.isFetching}
            onClick={() => query.refetch()}>
            {query.isFetching ? t("جارٍ التحقق…", "Checking…") : t("فحص التسوية المالية", "Check financial reconciliation")}
        </button>
        {query.isError && <p role="alert">{t("تعذر فحص التسوية. أعد المحاولة لاحقًا.", "Reconciliation could not be checked. Try again later.")}</p>}
        {!query.isError && data && (valid ? <>
            <p role={data.healthy ? "status" : "alert"}>{data.healthy
                ? t("لم تظهر اختلافات في الفحص الأخير.", "No discrepancies in the last check.")
                : t("تم اكتشاف اختلافات تحتاج إلى مراجعة.", "Discrepancies require review.")}</p>
            <div className="procurement-finance-grid">
                <article><span>{t("المستحقات المفحوصة", "Payables checked")}</span><strong>{data.checked}</strong></article>
                <article><span>{t("الاختلافات", "Discrepancies")}</span><strong>{issues.length}</strong></article>
            </div>
            <p>{t("وقت آخر فحص:", "Last checked:")} {new Date(query.dataUpdatedAt).toLocaleString(ar ? "ar-JO" : "en-GB")}</p>
            {!!issues.length && <ul className="account-stack">
                {issues.map((issue, index) => <li key={issue.payable + ":" + issue.code + ":" + index}>
                    <bdi>{issue.payable}</bdi> — {codes[issue.code] || issue.code}
                </li>)}
            </ul>}
        </> : <p role="alert">{t("استجابة الفحص غير مكتملة.", "Reconciliation response is incomplete.")}</p>)}
    </section>;
}
