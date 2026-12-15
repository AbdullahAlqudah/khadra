import { useState } from "react";
import { useTranslation } from "react-i18next";
import { useQuery, useQueryClient } from "@tanstack/react-query";

import {
    Package,
    Plus,
    Pencil,
    Archive,
    Search,
    ClipboardList,
} from "lucide-react";

import service from "../../services/supplierWorkspaceService";
import SupplierMovementHistory from "./SupplierMovementHistory";
import SupplierPurchaseOrderDetails from "./SupplierPurchaseOrderDetails";
import SupplierCatalogSelector from "./SupplierCatalogSelector";

import {
    canManageSupplier,
    emptySupplierProduct,
    validSupplierProduct,
} from "../../utils/supplierProductRules";

import { normalizeApiError } from "../../utils/apiErrors";
import { supplierFormErrors } from "../../utils/supplierFormErrors";
import "../../styles/supplier-management.css";

export default function SupplierManagementPanel({
    workspace,
    canManage,
}) {
    if (!canManageSupplier(workspace, canManage)) {
        return null;
    }

    return (
        <SupplierContent
            key={workspace.key}
            workspaceKey={workspace.key}
        />
    );
}

function SupplierContent({ workspaceKey }) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;
    const queryClient = useQueryClient();

    const [tab, setTab] = useState("products");
    const [search, setSearch] = useState("");
    const [filter, setFilter] = useState("");
    const [statusFilter, setStatusFilter] = useState("");
    const [page, setPage] = useState(1);
    const [form, setForm] = useState(null);
    const [editing, setEditing] = useState(null);
    const [historyProduct, setHistoryProduct] = useState(null);
    const [selectedOrder, setSelectedOrder] = useState(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [fieldErrors, setFieldErrors] = useState({});
    const [success, setSuccess] = useState("");

    const scope = ["supplier-workspace", workspaceKey];

    const products = useQuery({
        queryKey: [...scope, "products", filter, statusFilter, page],
        queryFn: () => service.products(workspaceKey, {
            search: filter,
            status: statusFilter || undefined,
            page,
        }),
        enabled: tab === "products",
        retry: false,
    });

    const references = useQuery({
        queryKey: [...scope, "references"],
        queryFn: () => service.references(workspaceKey),
        enabled: form !== null,
        retry: false,
    });

    const orders = useQuery({
        queryKey: [...scope, "orders", page],
        queryFn: () => service.orders(workspaceKey, page),
        enabled: tab === "orders",
        retry: false,
    });

    const fields = [
        ["sku", "رمز المنتج", "SKU", "text", 80],
        ["name_ar", "اسم المنتج بالعربية", "Arabic name", "text", 200],
        ["name_en", "اسم المنتج بالإنجليزية", "English name", "text", 200],
        ["unit", "وحدة التوريد", "Supply unit", "text", 40],
        ["unit_price", "سعر الوحدة", "Unit price", "number"],
        ["available_quantity", "الكمية المتاحة", "Available quantity", "number"],
        ["minimum_order_quantity", "أقل كمية للطلب", "Minimum order", "number"],
        ["lead_time_days", "مدة التجهيز بالأيام", "Lead time in days", "number"],
    ];

    const statusLabel = status => ({
        draft: t("مسودة", "Draft"),
        active: t("فعال", "Active"),
        archived: t("مؤرشف", "Archived"),
        pending: t("قيد الانتظار", "Pending"),
        approved: t("معتمد", "Approved"),
        rejected: t("مرفوض", "Rejected"),
        cancelled: t("ملغى", "Cancelled"),
        submitted: t("مرسل", "Submitted"),
        received: t("مستلم", "Received"),
        completed: t("مكتمل", "Completed"),
        confirmed: t("مؤكد", "Confirmed"),
    }[status] || status);

    function changeTab(value) {
        setHistoryProduct(null);
        setSelectedOrder(null);
        setTab(value);
        setPage(1);
        setForm(null);
        setError("");
        setSuccess("");
    }

    function openProduct(product = null) {
        if (busy) return;
        if (product?.status === "archived") return;

        setFieldErrors({});
        setEditing(product?.public_id ?? null);

        const initial = emptySupplierProduct();

        if (product) {
            Object.keys(initial).forEach(key => {
                initial[key] = product[key] ?? "";
            });
        }

        setForm(initial);
        setError("");
        setSuccess("");
    }

    async function save(event) {
        event.preventDefault();

        if (busy || !validSupplierProduct(form)) return;

        setFieldErrors({});
        setBusy(true);
        setError("");
        setSuccess("");

        try {
            await service.save(workspaceKey, form, editing);

            await queryClient.invalidateQueries({
                queryKey: scope,
            });

            setForm(null);
            setSuccess(t("تم حفظ المنتج.", "Product saved."));
        } catch (failure) {
            setFieldErrors(supplierFormErrors(failure));
            setError(normalizeApiError(failure).message);
        } finally {
            setBusy(false);
        }
    }

    async function archive(product) {
        if (busy) return;

        if (!window.confirm(t(
            "هل تريد أرشفة هذا المنتج؟",
            "Archive this product?"
        ))) return;

        setBusy(true);
        setError("");
        setSuccess("");

        try {
            await service.archive(workspaceKey, product.public_id);

            await queryClient.invalidateQueries({
                queryKey: scope,
            });

            setSuccess(t("تمت الأرشفة.", "Product archived."));
        } catch (failure) {
            setFieldErrors(supplierFormErrors(failure));
            setError(normalizeApiError(failure).message);
        } finally {
            setBusy(false);
        }
    }

    const current = tab === "products" ? products : orders;
    const rows = current.data?.data ?? [];

    return (
        <section
            id="supplier-management"
            className="supplier-panel"
            aria-labelledby="supplier-heading"
        >
            <header className="supplier-header">
                <div>
                    <h2 id="supplier-heading">
                        <Package size={24} aria-hidden="true" />
                        {t("إدارة التوريد", "Supplier management")}
                    </h2>

                    <p>{t(
                        "إدارة منتجات التوريد ومتابعة طلبات الشراء.",
                        "Manage supply products and view purchase orders."
                    )}</p>
                </div>

                {tab === "products" && (
                    <button
                        type="button"
                        className="account-primary"
                        disabled={busy}
                        onClick={() => openProduct()}
                    >
                        <Plus size={18} aria-hidden="true" />
                        {t("إضافة منتج", "Add product")}
                    </button>
                )}
            </header>

            <div className="supplier-tabs">
                <button
                    type="button"
                    aria-pressed={tab === "products"}
                    disabled={busy}
                    onClick={() => changeTab("products")}
                >
                    <Package size={18} aria-hidden="true" />
                    {t("المنتجات", "Products")}
                </button>

                <button
                    type="button"
                    aria-pressed={tab === "orders"}
                    disabled={busy}
                    onClick={() => changeTab("orders")}
                >
                    <ClipboardList size={18} aria-hidden="true" />
                    {t("طلبات الشراء", "Purchase orders")}
                </button>
            </div>

            {error && (
                <div className="account-error" role="alert">
                    {error}
                </div>
            )}

            {success && (
                <div className="supplier-success" role="status">
                    {success}
                </div>
            )}

            {form && (
                <form className="supplier-form" onSubmit={save}>
                    <h3>{editing
                        ? t("تعديل المنتج", "Edit product")
                        : t("منتج توريد جديد", "New supply product")
                    }</h3>

                    <div className="supplier-form-grid">
                        {fields.map(([key, a, e, type, max]) => (
                            <label key={key}>
                                <span>{t(a, e)}</span>
                                <input
                                    type={type}
                                    maxLength={max}
                                    required={key !== "name_en"}
                                    disabled={busy || (key === "unit" && Boolean(editing))}
                                    step={type === "number" ? "any" : undefined}
                                    min={type === "number" ? "0" : undefined}
                                    aria-invalid={Boolean(fieldErrors[key])}
                                    aria-describedby={
                                        fieldErrors[key]
                                            ? `supplier-error-${key}`
                                            : undefined
                                    }
                                    value={form[key]}
                                    onChange={event => setForm(previous => ({
                                        ...previous,
                                        [key]: event.target.value,
                                    }))}
                                />

                                {fieldErrors[key] && (
                                    <span
                                        className="supplier-field-error"
                                        id={`supplier-error-${key}`}
                                    >
                                        {fieldErrors[key]}
                                    </span>
                                )}
                            </label>
                        ))}

                        <label>
                            <span>{t("العملة", "Currency")}</span>
                            <select
                                required
                                disabled={busy || references.isPending}
                                aria-invalid={Boolean(fieldErrors.currency_id)}
                                value={form.currency_id}
                                onChange={event => setForm(previous => ({
                                    ...previous,
                                    currency_id: event.target.value,
                                }))}
                            >
                                <option value="">
                                    {t("اختر العملة", "Select currency")}
                                </option>

                                {(references.data ?? []).map(currency => (
                                    <option key={currency.id} value={currency.id}>
                                        {currency.code}
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label>
                            <span>{t("الحالة", "Status")}</span>
                            <select
                                disabled={busy}
                                value={form.status}
                                onChange={event => setForm(previous => ({
                                    ...previous,
                                    status: event.target.value,
                                }))}
                            >
                                {["draft", "active", "archived"].map(status => (
                                    <option key={status} value={status}>
                                        {statusLabel(status)}
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label className="supplier-wide">
                            <span>{t("الوصف", "Description")}</span>
                            <textarea
                                rows={4}
                                maxLength={3000}
                                disabled={busy}
                                value={form.description}
                                onChange={event => setForm(previous => ({
                                    ...previous,
                                    description: event.target.value,
                                }))}
                            />
                        </label>
                    </div>

                    {Object.entries(fieldErrors).some(
                        ([key]) => [
                            "currency_id",
                            "status",
                            "description",
                        ].includes(key)
                    ) && (
                        <div className="account-error" role="alert">
                            {Object.entries(fieldErrors)
                                .filter(([key]) => [
                                    "currency_id",
                                    "status",
                                    "description",
                                ].includes(key))
                                .map(([key, message]) => (
                                    <p key={key}>{message}</p>
                                ))}
                        </div>
                    )}

                    <SupplierCatalogSelector
                        workspaceKey={workspaceKey}
                        value={form.product_variant_id}
                        disabled={busy}
                        onChange={value => setForm(previous => ({
                            ...previous,
                            product_variant_id: value,
                        }))}
                    />

                    {fieldErrors.product_variant_id && (
                        <p className="supplier-field-error" role="alert">
                            {fieldErrors.product_variant_id}
                        </p>
                    )}

                    {references.isError && (
                        <div role="alert" className="account-error">
                            {normalizeApiError(references.error).message}
                            <button
                                type="button"
                                onClick={() => references.refetch()}
                            >
                                {t("إعادة المحاولة", "Retry")}
                            </button>
                        </div>
                    )}

                    <div className="supplier-actions">
                        <button
                            className="account-primary"
                            disabled={busy || !validSupplierProduct(form)}
                            type="submit"
                        >
                            {busy
                                ? t("جاري الحفظ...", "Saving...")
                                : t("حفظ المنتج", "Save product")}
                        </button>

                        <button
                            type="button"
                            className="account-secondary"
                            disabled={busy}
                            onClick={() => setForm(null)}
                        >
                            {t("إلغاء", "Cancel")}
                        </button>
                    </div>
                </form>
            )}

            {tab === "products" && (
                <form
                    className="supplier-search"
                    onSubmit={event => {
                        event.preventDefault();
                        setPage(1);
                        setFilter(search.trim());
                    }}
                >
                    <input
                        aria-label={t("البحث عن منتج", "Search products")}
                        placeholder={t("الاسم أو رمز المنتج", "Name or SKU")}
                        maxLength={100}
                        value={search}
                        onChange={event => setSearch(event.target.value)}
                    />

                    <select
                        aria-label={t("حالة المنتج", "Product status")}
                        value={statusFilter}
                        onChange={event => {
                            setPage(1);
                            setStatusFilter(event.target.value);
                        }}
                    >
                        <option value="">
                            {t("جميع الحالات", "All statuses")}
                        </option>
                        {["draft", "active", "archived"].map(status => (
                            <option key={status} value={status}>
                                {statusLabel(status)}
                            </option>
                        ))}
                    </select>

                    <button type="submit" className="account-secondary">
                        <Search size={18} aria-hidden="true" />
                        {t("بحث", "Search")}
                    </button>
                </form>
            )}

            {current.isPending ? (
                <p role="status">{t("جاري التحميل...", "Loading...")}</p>
            ) : current.isError ? (
                <div className="account-error" role="alert">
                    <p>{normalizeApiError(current.error).message}</p>

                    <button
                        className="account-secondary"
                        type="button"
                        onClick={() => current.refetch()}
                    >
                        {t("إعادة المحاولة", "Retry")}
                    </button>
                </div>
            ) : rows.length === 0 ? (
                <div className="supplier-empty">
                    <Package size={36} aria-hidden="true" />

                    <h3>{tab === "products"
                        ? t("لا توجد منتجات", "No products")
                        : t("لا توجد طلبات شراء", "No purchase orders")
                    }</h3>

                    {tab === "products" && (
                        <button
                            type="button"
                            className="account-primary"
                            onClick={() => openProduct()}
                        >
                            {t("إضافة منتج", "Add product")}
                        </button>
                    )}
                </div>
            ) : (
                <div className="supplier-grid">
                    {rows.map(item => (
                        <article
                            className="supplier-card"
                            key={item.public_id}
                        >
                            {tab === "products" ? (
                                <>
                                    <span className="supplier-status">
                                        {statusLabel(item.status)}
                                    </span>

                                    <h3>{ar
                                        ? item.name_ar
                                        : item.name_en || item.name_ar
                                    }</h3>

                                    <p>SKU: {item.sku}</p>

                                    <dl>
                                        <dt>{t("سعر الوحدة", "Unit price")}</dt>
                                        <dd>
                                            {item.unit_price}{" "}
                                            {item.currency_code?.code ?? ""}
                                        </dd>

                                        <dt>{t("الكمية", "Quantity")}</dt>
                                        <dd>
                                            {item.available_quantity} {item.unit}
                                        </dd>

                                        <dt>{t("أقل طلب", "Minimum order")}</dt>
                                        <dd>{item.minimum_order_quantity}</dd>

                                        <dt>{t("مدة التجهيز", "Lead time")}</dt>
                                        <dd>
                                            {item.lead_time_days} {t("يوم", "days")}
                                        </dd>
                                    </dl>

                                    <div className="supplier-actions">
                                        <button
                                            type="button"
                                            className="account-secondary"
                                            disabled={busy || item.status === "archived"}
                                            onClick={() => openProduct(item)}
                                        >
                                            <Pencil size={16} aria-hidden="true" />
                                            {item.status === "archived"
                                                ? t("مؤرشف - للعرض فقط", "Archived - read only")
                                                : t("تعديل", "Edit")}
                                        </button>

                                        <button
                                            type="button"
                                            className="account-secondary"
                                            disabled={busy}
                                            onClick={() => setHistoryProduct(item)}
                                        >
                                            {t("سجل الكميات", "Quantity history")}
                                        </button>

                                        {item.status !== "archived" && (
                                            <button
                                                type="button"
                                                className="account-secondary"
                                                disabled={busy || (key === "unit" && Boolean(editing))}
                                                onClick={() => archive(item)}
                                            >
                                                <Archive size={16} aria-hidden="true" />
                                                {t("أرشفة", "Archive")}
                                            </button>
                                        )}
                                    </div>
                                </>
                            ) : (
                                <>
                                    <h3>{item.reference}</h3>
                                    <span className="supplier-status">
                                        {statusLabel(item.status)}
                                    </span>
                                    <p>
                                        {item.grand_total} {item.currency}
                                    </p>
                                    <p>{item.created_at}</p>

                                    <button
                                        type="button"
                                        className="account-secondary"
                                        onClick={() => setSelectedOrder(item.public_id)}
                                    >
                                        {t("تفاصيل الطلب", "Order details")}
                                    </button>
                                </>
                            )}
                        </article>
                    ))}
                </div>
            )}

            {selectedOrder && tab === "orders" && (
                <SupplierPurchaseOrderDetails
                    key={selectedOrder}
                    workspaceKey={workspaceKey}
                    publicId={selectedOrder}
                    onClose={() => setSelectedOrder(null)}
                />
            )}

            {historyProduct && tab === "products" && (
                <SupplierMovementHistory
                    key={historyProduct.public_id}
                    workspaceKey={workspaceKey}
                    product={historyProduct}
                    onClose={() => setHistoryProduct(null)}
                />
            )}

            {current.data?.last_page > 1 && (
                <nav
                    className="supplier-actions"
                    aria-label={t("الصفحات", "Pagination")}
                >
                    <button
                        type="button"
                        className="account-secondary"
                        disabled={page <= 1}
                        onClick={() => setPage(value => value - 1)}
                    >
                        {t("السابق", "Previous")}
                    </button>

                    <span>{page} / {current.data.last_page}</span>

                    <button
                        type="button"
                        className="account-secondary"
                        disabled={page >= current.data.last_page}
                        onClick={() => setPage(value => value + 1)}
                    >
                        {t("التالي", "Next")}
                    </button>
                </nav>
            )}
        </section>
    );
}