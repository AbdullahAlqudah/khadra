import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import FormError from "../../components/common/FormError";
import Pagination from "../../components/common/Pagination";
import adminBusinessService from "../../services/adminBusinessService";
import { procurementService } from "../../services/procurementService";
import { useAuthStore } from "../../stores/authStore";
import { normalizeApiError } from "../../utils/apiErrors";
import "../../styles/account.css";
import "../../styles/onboarding.css";

function Failure({ error }) {
    if (!error) return null;
    const failure = normalizeApiError(error);
    return <FormError message={Object.values(failure.errors).flat()[0] || failure.message} />;
}

export default function ProcurementPage() {
    const { i18n } = useTranslation();
    const user = useAuthStore((state) => state.user);
    const [organization, setOrganization] = useState("");
    const [page, setPage] = useState(1);
    const permissions = user?.permissions ?? [];
    const canRead = user?.roles?.includes("super_admin") && permissions.includes("organizations.view") && permissions.includes("procurement.view");
    const organizations = useQuery({
        queryKey: ["procurement-organizations", page], queryFn: () => adminBusinessService.organizations({ page }), enabled: canRead,
    });
    if (!canRead) return <Navigate to="/forbidden" replace />;

    const arabic = i18n.language.startsWith("ar");
    const t = (ar, en) => arabic ? ar : en;
    return <main className="account-stack">
        <section className="account-panel account-stack">
            <h1 className="text-xl font-bold">{t("المشتريات", "Procurement")}</h1>
            <Failure error={organizations.error} />
            <label className="account-field">{t("المؤسسة", "Organization")}
                <select value={organization} onChange={(event) => setOrganization(event.target.value)}>
                    <option value="">{t("اختر مؤسسة", "Select organization")}</option>
                    {organizations.data?.items.map((item) => <option key={item.public_id} value={item.public_id}>{item.commercial_name || item.legal_name}</option>)}
                </select>
            </label>
            <Pagination meta={organizations.data?.meta} onChange={(value) => { setOrganization(""); setPage(value); }} />
        </section>
        {organization && <Workspace key={organization} organization={organization} actor={user} arabic={arabic} t={t} />}
    </main>;
}

const names = {
    requests: ["طلبات الشراء", "Purchase requests"],
    orders: ["أوامر الشراء", "Purchase orders"],
    receipts: ["إيصالات الاستلام", "Goods receipts"],
};

function Workspace({ organization, actor, arabic, t }) {
    const [tab, setTab] = useState("requests");
    const [page, setPage] = useState(1);
    const [record, setRecord] = useState("");
    const [action, setAction] = useState(null);
    const client = useQueryClient();
    const key = ["procurement", organization];
    const can = (permission) => actor.permissions.includes(permission);
    const list = useQuery({ queryKey: [...key, tab, page], queryFn: () => procurementService.read(organization, tab, { page }), enabled: !record });
    const detail = useQuery({ queryKey: [...key, tab, record], queryFn: () => procurementService.read(organization, `${tab}/${record}`), enabled: !!record });
    const item = detail.data?.request ?? detail.data?.order ?? detail.data?.receipt;
    const canCreate = can("procurement.create");
    const labels = {
        draft: t("مسودة", "Draft"), submitted: t("مقدّم", "Submitted"), approved: t("معتمد", "Approved"),
        rejected: t("مرفوض", "Rejected"), ordered: t("صادر", "Issued"), cancelled: t("ملغى", "Cancelled"),
        partially_received: t("استلام جزئي", "Partially received"), received: t("مستلم", "Received"), posted: t("مسجل", "Posted"),
    };

    function open(nextTab, id = "") {
        setTab(nextTab); setPage(1); setRecord(id); setAction(null);
    }

    function button(label, kind) {
        return <button type="button" className="account-secondary" onClick={() => setAction({ kind, requestKey: crypto.randomUUID() })}>{label}</button>;
    }

    return <section className="account-panel account-stack">
        <nav className="onboarding-actions" aria-label={t("المشتريات", "Procurement")}>
            {Object.entries(names).map(([name, label]) => <button type="button" key={name} aria-pressed={tab === name}
                className={tab === name ? "account-primary" : "account-secondary"} onClick={() => open(name)}>{t(...label)}</button>)}
        </nav>
        {!record && !action && <>
            {tab === "requests" && canCreate && button(t("طلب شراء جديد", "New purchase request"), "request")}
            {list.isPending && <p role="status">{t("جارٍ التحميل…", "Loading…")}</p>}
            <Failure error={list.error} />
            {list.isSuccess && !list.data.data.length && <p>{t("لا توجد سجلات.", "No records found.")}</p>}
            <ul className="account-stack">{list.data?.data.map((entry) => <li key={entry.public_id} className="account-panel">
                <button type="button" className="auth-link" onClick={() => setRecord(entry.public_id)}><bdi>{entry.reference}</bdi></button>
                <p>{labels[entry.status]}</p>
            </li>)}</ul>
            <Pagination meta={list.data} onChange={setPage} />
        </>}
        {record && !action && <>
            <button type="button" className="auth-link" onClick={() => open(tab)}>{t("العودة للقائمة", "Back to list")}</button>
            {detail.isPending && <p role="status">{t("جارٍ التحميل…", "Loading…")}</p>}
            <Failure error={detail.error} />
            {item && <>
                <h2><bdi>{item.reference}</bdi> · {labels[item.status]}</h2>
                {item.notes && <p>{item.notes}</p>}
                {item.decision_reason && <p>{item.decision_reason}</p>}
                <ul className="account-stack">{detail.data.lines.map((line) => <li key={line.id}>
                    <bdi>{line.sku || line.purchase_order_line_id}</bdi> {arabic ? line.name_ar : line.name_en} ·{" "}
                    {line.quantity_milli ?? line.received_milli} {t("جزء من الألف", "thousandths")}
                    {line.accepted_milli != null && <span> · {t("مقبول", "Accepted")} {line.accepted_milli} · {t("مرفوض", "Rejected")} {line.rejected_milli}</span>}
                    {tab === "orders" && <span> · {t("مستلم", "Received")} {line.received_milli}</span>}
                </li>)}</ul>
                <div className="onboarding-actions">
                    {tab === "requests" && item.status === "draft" && can("procurement.update") && button(t("تقديم الطلب", "Submit request"), "submit")}
                    {tab === "requests" && item.status === "submitted" && can("procurement.approve") && button(t("مراجعة الطلب", "Review request"), "review")}
                    {tab === "requests" && item.status === "approved" && canCreate && button(t("إنشاء أمر شراء", "Create purchase order"), "order")}
                    {tab === "orders" && item.status === "draft" && can("procurement.approve") && button(t("إصدار الأمر", "Issue order"), "issue")}
                    {tab === "orders" && ["ordered", "partially_received"].includes(item.status) && canCreate && can("inventory.update")
                        && button(t("تسجيل الاستلام", "Record goods receipt"), "receipt")}
                    {tab !== "receipts" && ["draft", tab === "requests" ? "submitted" : "ordered"].includes(item.status) && can("procurement.update")
                        && button(t("إلغاء", "Cancel"), "cancel")}
                </div>
            </>}
        </>}
        {action && <Action key={action.requestKey} action={action} tab={tab} record={record} detail={detail.data}
            organization={organization} arabic={arabic} t={t} cancel={() => setAction(null)} done={(result) => {
                const type = result.receipt ? "receipts" : result.order ? "orders" : "requests";
                open(type, (result.receipt ?? result.order ?? result.request).public_id);
                client.invalidateQueries({ queryKey: key });
            }} />}
    </section>;
}

function Action({ action, tab, record, detail, organization, arabic, t, cancel, done }) {
    const [search, setSearch] = useState("");
    const [term, setTerm] = useState("");
    const [chosen, setChosen] = useState({});
    const [variants, setVariants] = useState([]);
    const [error, setError] = useState("");
    const { kind, requestKey } = action;
    const options = useQuery({
        queryKey: ["procurement-options", organization, term],
        queryFn: () => procurementService.read(organization, "options", { search: term }), enabled: ["request", "order"].includes(kind),
        placeholderData: (previous) => previous,
    });
    const save = useMutation({ mutationFn: ({ path, fields }) => procurementService.write(organization, path, fields), onSuccess: done });
    const choices = options.data;
    const info = (line) => `${arabic ? line.name_ar : line.name_en} · ${line.sku}`;

    function submit(event) {
        event.preventDefault();
        const data = new FormData(event.currentTarget);
        const notes = data.get("notes") || null;
        setError("");
        if (kind === "request") {
            if (!variants.length) { setError(t("أضف بنداً واحداً على الأقل.", "Add at least one line.")); return; }
            save.mutate({ path: "requests", fields: { notes, required_at: data.get("date") || null,
                lines: variants.map((variant) => ({ product_variant_id: variant.id, quantity_milli: Number(data.get(`qty-${variant.id}`)) })) } });
        } else if (kind === "order") {
            const lines = detail.lines.map((line) => ({ purchase_request_line_id: line.id,
                quantity_milli: Number(data.get(`qty-${line.id}`)), unit_price: data.get(`price-${line.id}`) || "0" }))
                .filter((line) => line.quantity_milli > 0);
            if (!lines.length) { setError(t("أضف كمية إلى بند واحد على الأقل.", "Enter a quantity for at least one line.")); return; }
            save.mutate({ path: "orders", fields: {
                purchase_request_public_id: record, supplier_profile_id: chosen.supplier.id,
                warehouse_id: chosen.warehouse.id, currency_id: Number(data.get("currency")),
                request_key: requestKey, expected_delivery_at: data.get("date") || null, lines, notes,
            } });
        } else if (kind === "receipt") {
            const lines = detail.lines.map((line) => {
                const accepted = Number(data.get(`accepted-${line.id}`));
                const rejected = Number(data.get(`rejected-${line.id}`));
                return {
                    purchase_order_line_id: line.id, received_milli: accepted + rejected,
                    accepted_milli: accepted, rejected_milli: rejected,
                    inspection_notes: data.get(`inspection-${line.id}`) || null,
                    batch_number: data.get(`batch-${line.id}`) || null,
                    manufactured_at: data.get(`manufactured-${line.id}`) || null,
                    expires_at: data.get(`expires-${line.id}`) || null,
                };
            }).filter((line) => line.received_milli > 0);
            if (!lines.length) { setError(t("أدخل كمية مستلمة.", "Enter a received quantity.")); return; }
            save.mutate({ path: "receipts", fields: { purchase_order_public_id: record, request_key: requestKey, lines, notes } });
        } else {
            const fields = kind === "review" ? { decision: data.get("decision"), reason: data.get("reason") || null } : {};
            save.mutate({ path: `${tab}/${record}/${kind === "review" ? "decision" : kind}`, fields });
        }
    }

    function picker(key, label, items, display) {
        const current = chosen[key];
        const visible = current && !items.some((item) => item.id === current.id) ? [current, ...items] : items;
        return <label className="account-field">{label}<select value={current?.id ?? ""} required onChange={(event) => {
            setChosen((previous) => ({ ...previous, [key]: visible.find((item) => String(item.id) === event.target.value) }));
        }}><option value="">{t("اختر", "Select")}</option>{visible.map((item) => <option key={item.id} value={item.id}>{display(item)}</option>)}</select></label>;
    }

    return <div className="account-stack">
        {["request", "order"].includes(kind) && <form className="onboarding-actions" onSubmit={(event) => { event.preventDefault(); setTerm(search.trim()); }}>
            <label className="account-field">{t("بحث في الخيارات", "Search options")}<input value={search} maxLength={100} onChange={(event) => setSearch(event.target.value)} /></label>
            <button type="submit" className="account-secondary">{t("بحث", "Search")}</button>
        </form>}
        <Failure error={options.error || save.error} />
        {error && <p role="alert">{error}</p>}
        <form className="account-form" onSubmit={submit}>
            {kind === "request" && <>
                <label className="account-field">{t("أضف صنفاً", "Add variant")}<select value="" onChange={(event) => {
                    const variant = choices?.variants.find((item) => String(item.id) === event.target.value);
                    if (variant) setVariants((current) => [...current, variant]);
                }}><option value="">{t("اختر", "Select")}</option>
                    {choices?.variants.filter((item) => !variants.find((variant) => variant.id === item.id))
                        .map((item) => <option key={item.id} value={item.id}>{info(item)}</option>)}
                </select></label>
                {variants.map((item) => <div className="account-panel account-stack" key={item.id}>
                    <label className="account-field">{info(item)}<input name={`qty-${item.id}`} type="number" min="1" max="1000000000" defaultValue="1000" required /></label>
                    <button type="button" className="account-secondary" onClick={() => setVariants((current) => current.filter(({ id }) => id !== item.id))}>
                        {t("إزالة البند", "Remove line")}
                    </button>
                </div>)}
            </>}
            {kind === "order" && <>
                {picker("supplier", t("المورّد", "Supplier"), choices?.suppliers ?? [], (item) => item.name)}
                {picker("warehouse", t("المستودع", "Warehouse"), choices?.warehouses ?? [], (item) => `${arabic ? item.name_ar : item.name_en} · ${item.code}`)}
                <label className="account-field">{t("العملة", "Currency")}<select name="currency" required defaultValue="">
                    <option value="">{t("اختر", "Select")}</option>{choices?.currencies.map((item) => <option key={item.id} value={item.id}>{item.code}</option>)}
                </select></label>
                {detail.lines.map((line) => <fieldset key={line.id} className="account-panel account-stack">
                    <legend>{info(line)}</legend>
                    <label className="account-field">{t("الكمية بأجزاء الألف", "Quantity in thousandths")}
                        <input name={`qty-${line.id}`} type="number" min="0" max={Math.min(line.quantity_milli, 1000000000)} defaultValue="0" />
                    </label>
                    <label className="account-field">{t("سعر الوحدة", "Unit price")}
                        <input name={`price-${line.id}`} type="number" min="0" max="1000000" step="0.000001" defaultValue="0" />
                    </label>
                </fieldset>)}
            </>}
            {["request", "order"].includes(kind) && <label className="account-field">{t("التاريخ المطلوب", "Required date")}<input type="date" name="date" /></label>}
            {kind === "receipt" && detail.lines.filter((line) => line.quantity_milli > line.received_milli).map((line) => (
                <fieldset key={line.id} className="account-panel account-stack">
                    <legend>{info(line)} · {line.quantity_milli - line.received_milli} {t("متبقية", "remaining")}</legend>
                    <label className="account-field">{t("الكمية المقبولة", "Accepted quantity")}<input type="number" min="0" defaultValue="0" name={`accepted-${line.id}`} /></label>
                    <label className="account-field">{t("الكمية المرفوضة", "Rejected quantity")}<input type="number" min="0" defaultValue="0" name={`rejected-${line.id}`} /></label>
                    <label className="account-field">{t("رقم الدفعة", "Batch number")}<input name={`batch-${line.id}`} maxLength={100} /></label>
                    <label className="account-field">{t("تاريخ الإنتاج", "Manufacture date")}<input type="date" name={`manufactured-${line.id}`} /></label>
                    <label className="account-field">{t("تاريخ الصلاحية", "Expiry date")}<input type="date" name={`expires-${line.id}`} /></label>
                    <label className="account-field">{t("ملاحظات الفحص", "Inspection notes")}<textarea name={`inspection-${line.id}`} maxLength={2000} /></label>
                </fieldset>
            ))}
            {["request", "order", "receipt"].includes(kind) && <label className="account-field">{t("ملاحظات", "Notes")}<textarea name="notes" maxLength={5000} /></label>}
            {kind === "review" && <>
                <label className="account-field">{t("القرار", "Decision")}<select name="decision"><option value="approved">{t("اعتماد", "Approve")}</option><option value="rejected">{t("رفض", "Reject")}</option></select></label>
                <label className="account-field">{t("سبب القرار", "Decision reason")}<textarea name="reason" maxLength={2000} /></label>
            </>}
            <div className="onboarding-actions">
                <button type="submit" className="account-primary" disabled={save.isPending}>{t("تأكيد", "Confirm")}</button>
                <button type="button" className="account-secondary" disabled={save.isPending} onClick={cancel}>{t("رجوع", "Back")}</button>
            </div>
        </form>
    </div>;
}
