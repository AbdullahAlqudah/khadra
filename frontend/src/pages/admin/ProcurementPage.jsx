import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Navigate, useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import FormError from "../../components/common/FormError";
import Pagination from "../../components/common/Pagination";
import ProcurementQualityClaims from "../../components/common/ProcurementQualityClaims";
import ProcurementFinancePanel from "../../components/admin/ProcurementFinancePanel";
import ProcurementPlanningPanel from "../../components/admin/ProcurementPlanningPanel";
import ProcurementOperationsPanel from "../../components/admin/ProcurementOperationsPanel";
import ProcurementReconciliationPanel from "../../components/admin/ProcurementReconciliationPanel";
import { procurementOrderCapabilities } from "../../utils/procurementOrderCapabilities";
import { buildSupplierOrderLines, supplierProductMatches } from "../../utils/procurementSupplierMapping";
import adminBusinessService from "../../services/adminBusinessService";
import { procurementService } from "../../services/procurementService";
import { minorToDecimal } from "../../utils/paymentMoney";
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
    const [params, setParams] = useSearchParams();

    const validId = (value) =>
        /^[0-7][0-9A-HJKMNP-TV-Z]{25}$/.test(value ?? "") ? value : "";

    const linkedOrganization = validId(params.get("organization"));
    const linkedOrder = validId(params.get("order"));

    const [organization, setOrganization] = useState(linkedOrganization);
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
                <select value={organization} onChange={(event) => {
                    setOrganization(event.target.value);
                    setParams({}, { replace: true });
                }}>
                    <option value="">{t("اختر مؤسسة", "Select organization")}</option>
                    {organization && !organizations.data?.items?.some(
                        item => item.public_id === organization
                    ) && (
                        <option value={organization}>{organization}</option>
                    )}
                    {organizations.data?.items.map((item) => <option key={item.public_id} value={item.public_id}>{item.commercial_name || item.legal_name}</option>)}
                </select>
            </label>
            <Pagination meta={organizations.data?.meta} onChange={(value) => { setOrganization(""); setPage(value); }} />
        </section>
        {organization && <>
            <Workspace key={"workflow:" + organization}
                organization={organization}
                actor={user}
                arabic={arabic}
                t={t}
                initialOrder={organization === linkedOrganization ? linkedOrder : ""}
            />
            <ProcurementReconciliationPanel key={"reconciliation:" + organization} organization={organization} ar={arabic} />
        </>}
    </main>;
}

const names = {
    requests: ["طلبات الشراء", "Purchase requests"],
    orders: ["أوامر الشراء", "Purchase orders"],
    receipts: ["إيصالات الاستلام", "Goods receipts"],
};

function Workspace({ organization, actor, arabic, t, initialOrder = "" }) {
    const [tab, setTab] = useState(initialOrder ? "orders" : "requests");
    const [page, setPage] = useState(1);
    const [record, setRecord] = useState(initialOrder);
    const [action, setAction] = useState(null);
    const client = useQueryClient();
    const key = ["procurement", organization];
    const can = (permission) => actor.permissions.includes(permission);
    const list = useQuery({ queryKey: [...key, tab, page], queryFn: () => procurementService.read(organization, tab, { page }), enabled: !record });
    const detail = useQuery({ queryKey: [...key, tab, record], queryFn: () => procurementService.read(organization, `${tab}/${record}`), enabled: !!record });
    const item = detail.data?.request ?? detail.data?.order ?? detail.data?.receipt;
    const canCreate = can("procurement.create");
    const orderCapabilities = procurementOrderCapabilities(detail.data);
    const supplierLabels = {
        accepted: t("مقبول", "Accepted"),
        preparing: t("قيد التجهيز", "Preparing"),
        dispatched: t("تم الإرسال", "Dispatched"),
        declined: t("مرفوض من المورد", "Declined by supplier"),
    };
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
            <ProcurementOperationsPanel
                organization={organization}
                ar={arabic}
                canPlan={can("procurement.create") && can("inventory.view")}
                onOpen={open}
            />
            {tab === "requests" && (
                <ProcurementPlanningPanel
                    organization={organization}
                    canPlan={can("procurement.create") && can("inventory.view")}
                    canManagePolicies={can("procurement.create") && can("procurement.approve") && can("inventory.view") && can("inventory.update")}
                    ar={arabic}
                    onDraft={id => {
                        client.invalidateQueries({ queryKey: key });
                        open("requests", id);
                    }}
                />
            )}
            {tab === "receipts" && (
                <ProcurementQualityClaims
                    organization={organization}
                    canOpen={can("procurement.create")}
                    canReview={can("procurement.approve")}
                    ar={arabic}
                />
            )}
            {tab === "orders" && can("procurement.approve") && (
                <PaymentReviewQueue
                    organization={organization}
                    t={t}
                    openOrder={id => open("orders", id)}
                />
            )}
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
                {tab === "requests" && detail.data.replenishment_origin && (
                    <section className="account-panel account-stack">
                        <h3>{t("مصدر طلب التوريد", "Replenishment origin")}</h3>
                        <p>
                            {t("المستودع المحدد", "Assigned warehouse")}:{" "}
                            <strong>
                                {arabic
                                    ? detail.data.replenishment_origin.warehouse_name_ar
                                    : detail.data.replenishment_origin.warehouse_name_en}
                                {" · "}{detail.data.replenishment_origin.warehouse_code}
                            </strong>
                        </p>
                        <p>{t("لا يمكن نقل هذا الطلب إلى مستودع آخر.", "This request cannot be assigned to another warehouse.")}</p>
                    </section>
                )}
                {item.decision_reason && <p>{item.decision_reason}</p>}
                {tab === "requests" && detail.data.related_orders?.length > 0 && (
                    <section className="account-panel account-stack">
                        <h3>{t("أوامر الشراء المرتبطة", "Related purchase orders")}</h3>
                        {detail.data.related_orders.map(order => (
                            <div key={order.public_id} className="onboarding-actions">
                                <button type="button" className="auth-link"
                                    onClick={() => open("orders", order.public_id)}>
                                    <bdi>{order.reference}</bdi>
                                </button>
                                <span>{labels[order.status]}</span>
                            </div>
                        ))}
                    </section>
                )}
                {tab === "orders" && detail.data.request_link && (
                    <button type="button" className="auth-link"
                        onClick={() => open("requests", detail.data.request_link.public_id)}>
                        {t("طلب الشراء", "Purchase request")}: {detail.data.request_link.reference}
                    </button>
                )}
                {tab === "receipts" && detail.data.order_link && (
                    <button type="button" className="auth-link"
                        onClick={() => open("orders", detail.data.order_link.public_id)}>
                        {t("أمر الشراء", "Purchase order")}: {detail.data.order_link.reference}
                    </button>
                )}
                {tab === "orders" && detail.data.related_receipts?.length > 0 && (
                    <section className="account-panel account-stack">
                        <h3>{t("إيصالات الاستلام المرتبطة", "Related goods receipts")}</h3>
                        {detail.data.related_receipts.map(receipt => (
                            <button key={receipt.public_id} type="button" className="auth-link"
                                onClick={() => open("receipts", receipt.public_id)}>
                                <bdi>{receipt.reference}</bdi>
                            </button>
                        ))}
                    </section>
                )}
                {tab === "orders" && <section className="account-panel account-stack">
                    <h3>{t("متابعة المورد", "Supplier workflow")}</h3>
                    <p>{t("حالة المورد", "Supplier status")}: {supplierLabels[detail.data.supplier_response?.status] || (detail.data.supplier_response?.status ? t("حالة غير معروفة", "Unknown status") : t("لا توجد استجابة مسجلة", "No recorded response"))}</p>
                    <p>{t("نوع التوريد", "Supply type")}: {orderCapabilities.mapping === "managed"
                        ? t("مرتبط بمخزون المورد", "Managed supplier stock")
                        : orderCapabilities.mapping === "manual"
                            ? t("توريد يدوي", "Manual procurement")
                            : t("ربط غير مكتمل - يلزم المراجعة", "Incomplete mapping - review required")}</p>
                    {detail.data.supplier_response?.tracking_reference && <p>{t("مرجع التتبع", "Tracking reference")}: <bdi>{detail.data.supplier_response.tracking_reference}</bdi></p>}
                    {detail.data.supplier_response?.notes && <p>{detail.data.supplier_response.notes}</p>}
                    {["ordered", "partially_received"].includes(item.status) && !orderCapabilities.canReceive && <p role="status">
                        {t("الاستلام غير متاح حتى تتحقق شروط المورد والربط.", "Receipt is unavailable until supplier and mapping requirements are met.")}
                    </p>}
                </section>}
                <ul className="account-stack">{detail.data.lines.map((line) => <li key={line.id}>
                    <bdi>{line.sku || line.purchase_order_line_id}</bdi> {arabic ? line.name_ar : line.name_en} ·{" "}
                    {line.quantity_milli ?? line.received_milli} {t("جزء من الألف", "thousandths")}
                    {line.accepted_milli != null && <span> · {t("مقبول", "Accepted")} {line.accepted_milli} · {t("مرفوض", "Rejected")} {line.rejected_milli}</span>}
                    {tab === "requests" && line.remaining_milli != null && (
                        <p>
                            {t("مخصص لأوامر الشراء", "Allocated")}: {line.allocated_milli}
                            {" · "}
                            {t("متبقي للطلب", "Remaining to order")}: {line.remaining_milli}
                        </p>
                    )}
                    {tab === "orders" && <span> · {t("مستلم", "Received")} {line.received_milli}</span>}
                    {tab === "orders" && (
                        <p>{t("متبقي للاستلام", "Remaining to receive")}: {Math.max(0, line.quantity_milli - line.received_milli)}</p>
                    )}
                    {tab === "receipts" && (
                        <div>
                            {line.batch_number && <p>{t("رقم الدفعة", "Batch")}: {line.batch_number}</p>}
                            {line.manufactured_at && <p>{t("تاريخ الإنتاج", "Manufactured")}: {line.manufactured_at}</p>}
                            {line.expires_at && <p>{t("تاريخ الصلاحية", "Expires")}: {line.expires_at}</p>}
                            {line.inspection_notes && <p>{t("ملاحظات الفحص", "Inspection notes")}: {line.inspection_notes}</p>}
                        </div>
                    )}
                </li>)}</ul>
                <div className="onboarding-actions">
                    {tab === "requests" && item.status === "draft" && can("procurement.update") && button(t("تقديم الطلب", "Submit request"), "submit")}
                    {tab === "requests" && item.status === "submitted" && can("procurement.approve") && button(t("مراجعة الطلب", "Review request"), "review")}
                    {tab === "requests" && item.status === "approved"
                        && detail.data.lines.some(line => (line.remaining_milli ?? line.quantity_milli) > 0)
                        && canCreate && button(t("إنشاء أمر شراء", "Create purchase order"), "order")}
                    {tab === "orders" && item.status === "draft" && can("procurement.approve") && button(t("إصدار الأمر", "Issue order"), "issue")}
                    {tab === "orders" && orderCapabilities.canReceive && canCreate && can("inventory.update")
                        && button(t("تسجيل الاستلام", "Record goods receipt"), "receipt")}
                    {((tab === "requests" && ["draft", "submitted"].includes(item.status)) || (tab === "orders" && orderCapabilities.canCancel)) && can("procurement.update")
                        && button(t("إلغاء", "Cancel"), "cancel")}
                </div>
                {tab === "orders" && <ProcurementFinancePanel
                    key={organization + ":" + item.public_id}
                    organization={organization}
                    order={item}
                    summary={detail.data.financial_summary}
                    ar={arabic}
                />}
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

function PaymentReviewQueue({ organization, t, openOrder }) {
    const [page, setPage] = useState(1);

    const query = useQuery({
        queryKey: ["procurement", organization, "payment-review-queue", page],
        queryFn: () => procurementService.read(
            organization, "payment-review-queue", { page }
        ),
        retry: false,
    });

    const rows = Array.isArray(query.data?.data) ? query.data.data : [];

    return (
        <section className="account-panel account-stack">
            <h3>{t("المدفوعات بانتظار المراجعة", "Payment review queue")}</h3>

            {query.isPending && (
                <p role="status">{t("جارٍ التحميل", "Loading")}</p>
            )}

            <Failure error={query.error} />

            {query.isSuccess && !rows.length && (
                <p>{t("لا توجد دفعات معلقة.", "No pending payments.")}</p>
            )}

            {rows.map(row => (
                <article className="account-panel account-stack" key={row.public_id}>
                    <strong>
                        <bdi>
                            {minorToDecimal(
                                row.amount_minor,
                                Number(row.decimal_places)
                            ) ?? "—"} {row.currency}
                        </bdi>
                    </strong>

                    <p>
                        {row.payment_channel === "direct"
                            ? t("دفعة خارجية", "External payment")
                            : t("طلب دفع عبر المنصة - غير منفذ", "Platform request - not executed")}
                    </p>

                    {row.external_reference && (
                        <p>{t("المرجع", "Reference")}: <bdi>{row.external_reference}</bdi></p>
                    )}

                    {!row.can_review && (
                        <p>{t("مقدم بواسطتك", "Submitted by you")}</p>
                    )}

                    <button type="button" className="account-secondary"
                        onClick={() => openOrder(row.order_public_id)}>
                        {t("فتح أمر الشراء", "Open purchase order")} · {row.order_reference}
                    </button>
                </article>
            ))}

            <Pagination meta={query.data} onChange={setPage} />
        </section>
    );
}

function Action({ action, tab, record, detail, organization, arabic, t, cancel, done }) {
    const [search, setSearch] = useState("");
    const [term, setTerm] = useState("");
    const [chosen, setChosen] = useState({});
    const [variants, setVariants] = useState([]);
    const [supplyMode, setSupplyMode] = useState("manual");
    const [currency, setCurrency] = useState("");
    const [mappings, setMappings] = useState({});
    const [prices, setPrices] = useState({});
    const [productSearch, setProductSearch] = useState("");
    const [productTerm, setProductTerm] = useState("");
    const [error, setError] = useState("");
    const { kind, requestKey } = action;
    const options = useQuery({
        queryKey: ["procurement-options", organization, term],
        queryFn: () => procurementService.read(organization, "options", { search: term }), enabled: ["request", "order"].includes(kind),
        placeholderData: (previous) => previous,
    });
    const productOptions = useQuery({
        queryKey: ["procurement-supplier-products", organization, record, chosen.supplier?.id, currency, productTerm],
        queryFn: () => procurementService.read(organization, "supplier-product-options", {
            purchase_request_public_id: record,
            supplier_profile_id: chosen.supplier.id,
            currency_id: Number(currency),
            search: productTerm,
        }),
        enabled: kind === "order" && supplyMode === "managed" && Boolean(chosen.supplier?.id && currency),
        retry: false,
    });
    const save = useMutation({ mutationFn: ({ path, fields }) => procurementService.write(organization, path, fields), onSuccess: done });
    const choices = options.data;
    const info = (line) => `${arabic ? line.name_ar : line.name_en} · ${line.sku}`;

    function submit(event) {
        event.preventDefault();
        if (save.isPending) return;
        const data = new FormData(event.currentTarget);
        const notes = data.get("notes") || null;
        setError("");
        if (kind === "request") {
            if (!variants.length) { setError(t("أضف بنداً واحداً على الأقل.", "Add at least one line.")); return; }
            save.mutate({ path: "requests", fields: { notes, required_at: data.get("date") || null,
                lines: variants.map((variant) => ({ product_variant_id: variant.id, quantity_milli: Number(data.get(`qty-${variant.id}`)) })) } });
        } else if (kind === "order") {
            const selected = detail.lines.filter(line =>
                (line.remaining_milli ?? line.quantity_milli) > 0
            ).map((line) => ({
                purchase_request_line_id: line.id,
                product_variant_id: line.product_variant_id,
                quantity_milli: Number(data.get(`qty-${line.id}`)),
                unit_price: String(data.get(`price-${line.id}`) || "0"),
            })).filter((line) => line.quantity_milli > 0);
            const warehouseId = detail.replenishment_origin?.warehouse_id ?? chosen.warehouse?.id;

            if (!selected.length || !chosen.supplier?.id || !warehouseId || !currency) {
                setError(t("حدد المورد والمستودع والعملة والكمية.", "Select supplier, warehouse, currency and quantity.")); return;
            }
            const lines = buildSupplierOrderLines(selected, supplyMode, mappings, chosen.supplier.id, currency);
            if (!lines) {
                setError(t("تحقق من الكميات والأسعار واربط كل بند مطلوب بمنتج المورد المناسب.", "Check quantities and prices; map every selected managed line to a matching supplier product.")); return;
            }
            save.mutate({ path: "orders", fields: {
                purchase_request_public_id: record, supplier_profile_id: chosen.supplier.id,
                warehouse_id: warehouseId, currency_id: Number(currency),
                request_key: requestKey, expected_delivery_at: data.get("date") || null, lines, notes,
            } });
        } else if (kind === "receipt") {
            const lines = detail.lines.filter(line =>
                Number(line.quantity_milli) > Number(line.received_milli)
            ).map((line) => {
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
            if (!lines.length) {
                setError(t("أدخل كمية مستلمة.", "Enter a received quantity."));
                return;
            }

            const invalid = lines.some(line => {
                const source = detail.lines.find(item =>
                    item.id === line.purchase_order_line_id
                );

                return !source
                    || !Number.isSafeInteger(line.accepted_milli)
                    || !Number.isSafeInteger(line.rejected_milli)
                    || line.accepted_milli < 0
                    || line.rejected_milli < 0
                    || line.received_milli > 1000000000
                    || line.received_milli >
                        Number(source.quantity_milli) - Number(source.received_milli);
            });

            if (invalid) {
                setError(t(
                    "الكميات غير صحيحة أو تتجاوز المتبقي من الأمر.",
                    "Invalid quantities or quantities exceeding the remaining order balance."
                ));
                return;
            }

            if (lines.some(line => line.rejected_milli > 0
                && !line.inspection_notes?.trim())) {
                setError(t(
                    "يجب تسجيل سبب رفض البضاعة.",
                    "Rejected goods require inspection notes."
                ));
                return;
            }

            if (lines.some(line => line.expires_at && line.manufactured_at
                && line.expires_at < line.manufactured_at)) {
                setError(t(
                    "تاريخ الصلاحية يسبق تاريخ الإنتاج.",
                    "Expiry date precedes manufacture date."
                ));
                return;
            }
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
            if (key === "supplier") { setMappings({}); setPrices({}); setProductSearch(""); setProductTerm(""); }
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
                {detail.replenishment_origin ? (
                    <div className="account-panel account-stack">
                        <strong>{t("المستودع المحدد بالتخطيط", "Planned warehouse")}</strong>
                        <span>
                            {arabic ? detail.replenishment_origin.warehouse_name_ar : detail.replenishment_origin.warehouse_name_en}
                            {" · "}{detail.replenishment_origin.warehouse_code}
                        </span>
                    </div>
                ) : picker("warehouse", t("المستودع", "Warehouse"), choices?.warehouses ?? [], (item) => `${arabic ? item.name_ar : item.name_en} · ${item.code}`)}
                <label className="account-field">{t("العملة", "Currency")}<select name="currency" required value={currency}
                    onChange={event => { setCurrency(event.target.value); setMappings({}); setPrices({}); setProductSearch(""); setProductTerm(""); }}>
                    <option value="">{t("اختر", "Select")}</option>{choices?.currencies.map((item) => <option key={item.id} value={item.id}>{item.code}</option>)}
                </select></label>
                <label className="account-field">{t("طريقة التوريد", "Supply method")}
                    <select value={supplyMode} onChange={event => {
                        setSupplyMode(event.target.value); setMappings({}); setPrices({}); setProductSearch(""); setProductTerm("");
                    }}>
                        <option value="manual">{t("توريد يدوي", "Manual procurement")}</option>
                        <option value="managed">{t("ربط بمخزون المورد", "Managed supplier stock")}</option>
                    </select>
                </label>
                {supplyMode === "managed" && <div className="account-panel account-stack">
                    <p>{t("اختر منتج المورد لكل بند بكمية موجبة. يتم حجز المخزون عند إصدار الأمر وليس عند إنشاء المسودة.", "Map each positive-quantity line. Supplier stock is reserved on issue, not when the draft is created.")}</p>
                    {(!chosen.supplier || !currency) && <p>{t("حدد المورد والعملة لعرض المنتجات المطابقة.", "Select supplier and currency to see matching products.")}</p>}
                    {chosen.supplier && currency && <>
                        <label className="account-field">{t("بحث في منتجات المورد", "Search supplier products")}
                            <input value={productSearch} maxLength={100} onChange={event => setProductSearch(event.target.value)}
                                onKeyDown={event => { if (event.key === "Enter") { event.preventDefault(); setProductTerm(productSearch.trim()); } }} />
                        </label>
                        <button type="button" className="account-secondary" onClick={() => setProductTerm(productSearch.trim())}>
                            {t("بحث المنتجات", "Search products")}
                        </button>
                        {productOptions.isFetching && <p role="status">{t("جارٍ تحميل المنتجات…", "Loading supplier products…")}</p>}
                        <Failure error={productOptions.error} />
                    </>}
                </div>}
                {detail.lines.filter(line =>
                    (line.remaining_milli ?? line.quantity_milli) > 0
                ).map((line) => {
                    const selected = mappings[line.id];
                    const candidates = (productOptions.data?.items ?? []).filter(product =>
                        supplierProductMatches(product, chosen.supplier?.id, currency, line.product_variant_id));
                    const visible = selected && !candidates.some(product => product.public_id === selected.public_id)
                        ? [selected, ...candidates] : candidates;
                    return <fieldset key={line.id} className="account-panel account-stack">
                    <legend>{info(line)}</legend>
                    <label className="account-field">{t("الكمية بأجزاء الألف", "Quantity in thousandths")}
                        <input name={`qty-${line.id}`} type="number" min="0" max={Math.min(line.remaining_milli ?? line.quantity_milli, 1000000000)} defaultValue="0" />
                    </label>
                    <label className="account-field">{t("سعر الوحدة", "Unit price")}
                        <input name={`price-${line.id}`} type="number" min="0" max="1000000" step="0.000001"
                            value={prices[line.id] ?? "0"} onChange={event => setPrices(previous => ({ ...previous, [line.id]: event.target.value }))} />
                    </label>
                    {supplyMode === "managed" && <>
                        <label className="account-field">{t("منتج المورد", "Supplier product")}
                            <select value={selected?.public_id ?? ""} disabled={!chosen.supplier || !currency || productOptions.isFetching}
                                onChange={event => {
                                    const product = visible.find(item => item.public_id === event.target.value);
                                    setMappings(previous => ({ ...previous, [line.id]: product }));
                                    if (product) setPrices(previous => ({ ...previous, [line.id]: String(product.unit_price) }));
                                }}>
                                <option value="">{t("اختر المنتج المطابق", "Select matching product")}</option>
                                {visible.map(product => <option key={product.public_id} value={product.public_id}>
                                    {arabic ? product.name_ar : product.name_en || product.name_ar} · {product.sku} · {product.unit}
                                </option>)}
                            </select>
                        </label>
                        {productOptions.isSuccess && !visible.length && <p>{t("لا توجد منتجات مطابقة لهذا الصنف.", "No matching supplier products for this variant.")}</p>}
                        {(productOptions.data?.truncated_variant_ids ?? []).some(id => String(id) === String(line.product_variant_id)) && <p>
                            {t("توجد منتجات إضافية. استخدم البحث لتضييق النتائج.", "More products are available. Use search to narrow results.")}
                        </p>}
                        {selected && <p>{t("الوحدة", "Unit")}: {selected.unit} · {t("المخزون المسجل", "Recorded stock")}: {selected.available_quantity} · {t("الحد الأدنى", "Minimum order")}: {selected.minimum_order_quantity} · {t("التجهيز بالأيام", "Lead time (days)")}: {selected.lead_time_days}</p>}
                    </>}
                </fieldset>;
                })}
            </>}
            {["request", "order"].includes(kind) && <label className="account-field">{t("التاريخ المطلوب", "Required date")}<input type="date" name="date" /></label>}
            {kind === "receipt" && detail.lines.filter((line) => line.quantity_milli > line.received_milli).map((line) => (
                <fieldset key={line.id} className="account-panel account-stack">
                    <legend>{info(line)} · {line.quantity_milli - line.received_milli} {t("متبقية", "remaining")}</legend>
                    <label className="account-field">{t("الكمية المقبولة", "Accepted quantity")}<input type="number" min="0" max={Math.min(1000000000, line.quantity_milli - line.received_milli)} defaultValue="0" name={`accepted-${line.id}`} /></label>
                    <label className="account-field">{t("الكمية المرفوضة", "Rejected quantity")}<input type="number" min="0" max={Math.min(1000000000, line.quantity_milli - line.received_milli)} defaultValue="0" name={`rejected-${line.id}`} /></label>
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
