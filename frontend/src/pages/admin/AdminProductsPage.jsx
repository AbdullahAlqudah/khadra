import { useState, useEffect, useRef } from "react";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useAuthStore } from "../../stores/authStore";
import api from "../../services/api";
import { initializeCsrf } from "../../services/csrfService";
import CatalogImageManager from "../../components/media/CatalogImageManager";
import "../../styles/admin-products.css";

const management = "/admin/catalog/management";
const specifications = "/admin/catalog/specifications";

const emptyVariant = () => ({
    sku: "",
    name_ar: "",
    name_en: "",
    unit_code: "",
});

const emptyProduct = () => ({
    name_ar: "",
    name_en: "",
    slug: "",
    category_public_id: "",
    description_ar: "",
    description_en: "",
    variants: [emptyVariant()],
});

async function get(url, params) {
    const response = await api.get(url, { params });
    return response.data;
}

function errorText(error) {
    const errors = error.response?.data?.errors;

    return errors
        ? Object.values(errors).flat().join(" — ")
        : error.response?.data?.message || error.message;
}

function Field({ label, children }) {
    return (
        <label className="kh-product-field">
            <span>{label}</span>
            {children}
        </label>
    );
}

function AttributeInput({ attribute, value, onChange, ar }) {
    const name = ar ? attribute.name_ar : attribute.name_en;

    return (
        <Field label={`${name}${attribute.is_required ? " *" : ""}`}>
            {attribute.data_type === "select" ? (
                <select
                    value={value ?? ""}
                    onChange={(e) => onChange(e.target.value || null)}
                >
                    <option value="">—</option>

                    {(attribute.options ?? []).map((option) => (
                        <option key={option.code} value={option.code}>
                            {ar ? option.name_ar : option.name_en}
                        </option>
                    ))}
                </select>
            ) : attribute.data_type === "boolean" ? (
                <select
                    value={value == null ? "" : String(value)}
                    onChange={(e) => onChange(
                        e.target.value === ""
                            ? null
                            : e.target.value === "true"
                    )}
                >
                    <option value="">—</option>
                    <option value="true">{ar ? "نعم" : "Yes"}</option>
                    <option value="false">{ar ? "لا" : "No"}</option>
                </select>
            ) : attribute.data_type === "text" ? (
                <>
                    <input
                        placeholder="العربية"
                        maxLength={2000}
                        value={value?.ar ?? ""}
                        onChange={(e) => onChange({
                            ar: e.target.value,
                            en: value?.en ?? "",
                        })}
                    />

                    <input
                        placeholder="English"
                        maxLength={2000}
                        value={value?.en ?? ""}
                        onChange={(e) => onChange({
                            ar: value?.ar ?? "",
                            en: e.target.value,
                        })}
                    />
                </>
            ) : (
                <input
                    type={attribute.data_type === "date" ? "date" : "number"}
                    step="any"
                    min={attribute.minimum_value ?? undefined}
                    max={attribute.maximum_value ?? undefined}
                    value={value ?? ""}
                    onChange={(e) => onChange(e.target.value || null)}
                />
            )}

            {!attribute.is_required && (
                <button type="button" onClick={() => onChange(null)}>
                    {ar ? "مسح القيمة" : "Clear value"}
                </button>
            )}
        </Field>
    );
}

function decodeValue(item) {
    if (item.option_code != null) return item.option_code;
    if (item.value_number != null) return item.value_number;

    if (item.value_boolean != null) {
        return item.value_boolean === true ||
            Number(item.value_boolean) === 1;
    }

    if (item.value_date != null) return item.value_date;

    if (item.value_text_ar != null || item.value_text_en != null) {
        return {
            ar: item.value_text_ar ?? "",
            en: item.value_text_en ?? "",
        };
    }

    return null;
}

export default function AdminProductsPage() {
    const user = useAuthStore((state) => state.user);

    if (!user?.roles?.includes("super_admin")) {
        return <Navigate to="/forbidden" replace />;
    }

    return <ProductManagement userId={user.id} key={user.id} />;
}

/* KHADRA_PRODUCT_MODAL_V1 */

function ProductModal({ children, onClose, busy, ar }) {
    const dialog = useRef(null);

    useEffect(() => {
        const element = dialog.current;
        const previousOverflow = document.body.style.overflow;

        element.showModal();
        document.body.style.overflow = "hidden";

        return () => {
            element.close();
            document.body.style.overflow = previousOverflow;
        };
    }, []);

    return (
        <dialog
            ref={dialog}
            className="kh-product-dialog"
            dir={ar ? "rtl" : "ltr"}
            aria-label={ar ? "Product editor" : "Product editor"}
            onCancel={(event) => {
                event.preventDefault();
                if (!busy) onClose();
            }}
        >
            <div className="kh-product-dialog-body">
                {children}
            </div>
        </dialog>
    );
}

function ProductManagement({ userId }) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const tr = (arabic, english) => ar ? arabic : english;

    const client = useQueryClient();

    const [search, setSearch] = useState("");
    const [categoryFilter, setCategoryFilter] = useState("");
    const [statusFilter, setStatusFilter] = useState("");
    const [page, setPage] = useState(1);
    const [form, setForm] = useState(null);
    const [productId, setProductId] = useState(null);
    const [values, setValues] = useState({});
    const [dirtyValues, setDirtyValues] = useState({});
    const [speciesId, setSpeciesId] = useState("");
    const [varietyId, setVarietyId] = useState("");
    const [speciesSearch, setSpeciesSearch] = useState("");
    const [plantStatus, setPlantStatus] = useState(null);
    const [busy, setBusy] = useState(false);
    const [notice, setNotice] = useState(null);
    const [newVariant, setNewVariant] = useState(null);

    const products = useQuery({
        queryKey: ["admin-products", userId, search, page],
        queryFn: () => get(`${specifications}/products`, {
            search,
            page,
            per_page: 20,
        }),
        retry: false,
    });

    const categories = useQuery({
        queryKey: ["admin-product-categories", userId],
        queryFn: () => get(`${management}/categories`),
        retry: false,
    });

    const units = useQuery({
        queryKey: ["admin-product-units", userId],
        queryFn: () => get(`${management}/units`),
        retry: false,
    });

    const definitions = useQuery({
        queryKey: [
            "product-definitions",
            userId,
            form?.category_public_id,
        ],
        queryFn: () => get(
            `${specifications}/categories/${form.category_public_id}`
        ),
        enabled: Boolean(form?.category_public_id),
        retry: false,
    });

    const selectedCategory = (
        categories.data?.data?.data ?? []
    ).find((item) =>
        item.public_id === form?.category_public_id
    );

    const plantCategorySlugs = [
        "demo-fruit-trees",
        "demo-indoor-plants",
        "demo-flowering-plants",
        "demo-vegetable-seeds",
        "demo-bulbs",
        "demo-herbs",
        "demo-succulents",
    ];

    const isPlantCategory = plantCategorySlugs.includes(
        selectedCategory?.slug
    );

    const showPlantSection = isPlantCategory || Boolean(speciesId);

    const species = useQuery({
        queryKey: ["product-species", userId, speciesSearch],
        queryFn: () => get(`${specifications}/species`, {
            search: speciesSearch,
        }),
        enabled: Boolean(form && showPlantSection),
        retry: false,
    });

    const plant = useQuery({
        queryKey: ["product-plant", userId, speciesId],
        queryFn: () => get(`${specifications}/species/${speciesId}`),
        enabled: Boolean(speciesId && form && showPlantSection),
        retry: false,
    });

    const categoryItems = categories.data?.data?.data ?? [];
    const unitItems = units.data?.data ?? [];
    const productItems = (products.data?.data ?? []).filter((item) => {
        const category = categoryItems.find(
            (entry) => entry.public_id === categoryFilter
        );

        const matchesCategory = !categoryFilter || (
            category && (
                item.category_public_id === category.public_id ||
                item.category_name_en === category.name_en
            )
        );

        const matchesStatus =
            !statusFilter || item.status === statusFilter;

        return matchesCategory && matchesStatus;
    });
    const attributes = definitions.data?.data ?? [];
    const plantData = plant.data?.data;
    const speciesItems = species.data?.data ?? [];
    const selectedSpecies = plantData?.species;

    const speciesOptions = selectedSpecies &&
        !speciesItems.some((item) =>
            item.public_id === selectedSpecies.public_id
        )
        ? [selectedSpecies, ...speciesItems]
        : speciesItems;

    function update(field, value) {
        setForm((previous) => ({
            ...previous,
            [field]: value,
        }));
    }

    function updateVariant(index, field, value) {
        setForm((previous) => ({
            ...previous,
            variants: previous.variants.map((variant, position) =>
                position === index
                    ? { ...variant, [field]: value }
                    : variant
            ),
        }));
    }

    function updateValue(key, value) {
        setValues((previous) => ({
            ...previous,
            [key]: value,
        }));

        setDirtyValues((previous) => ({
            ...previous,
            [key]: true,
        }));
    }

    function success(text) {
        setNotice({ error: false, text });
    }

    function failure(error) {
        setNotice({ error: true, text: errorText(error) });
    }

    function createProduct() {
        setProductId(null);
        setForm(emptyProduct());
        setValues({});
        setDirtyValues({});
        setSpeciesId("");
        setVarietyId("");
        setSpeciesSearch("");
        setPlantStatus(null);
        setNewVariant(null);
        setNotice(null);
    }

    async function editProduct(id) {
        if (busy) return;

        setBusy(true);
        setNotice(null);

        try {
            const [product, specs] = await Promise.all([
                get(`${management}/products/${id}`),
                get(`${specifications}/products/${id}`),
            ]);

            const loadedValues = {};

            for (const item of specs.data.attributes ?? []) {
                loadedValues[item.code] = decodeValue(item);
            }

            for (const item of specs.data.variant_attributes ?? []) {
                loadedValues[
                    `${item.variant_public_id}:${item.code}`
                ] = decodeValue(item);
            }

            setProductId(id);
            setForm(product.data);
            setValues(loadedValues);
            setDirtyValues({});
            setSpeciesId(specs.data.plant?.species_public_id ?? "");
            setVarietyId(specs.data.plant?.variety_public_id ?? "");
            setPlantStatus(specs.data.plant?.verification_status ?? null);
            setSpeciesSearch("");
            setNewVariant(null);
        } catch (error) {
            failure(error);
        } finally {
            setBusy(false);
        }
    }

    async function saveProduct(event) {
        event.preventDefault();

        if (busy) return;

        setBusy(true);
        setNotice(null);

        try {
            await initializeCsrf();

            let id = productId;

            const basic = {
                name_ar: form.name_ar,
                name_en: form.name_en,
                description_ar: form.description_ar,
                description_en: form.description_en,
            };

            if (id) {
                await api.put(`${management}/products/${id}`, basic);
            } else {
                const response = await api.post("/admin/catalog/products", {
                    ...basic,
                    slug: form.slug,
                    category_public_id: form.category_public_id,
                    variants: form.variants,
                });

                id = response.data.data.public_id;

                setProductId(id);

                const saved = await get(`${management}/products/${id}`);

                setForm(saved.data);
            }

            await client.invalidateQueries({
                queryKey: ["admin-products", userId],
            });

            success(tr(
                "تم حفظ البيانات الأساسية.",
                "Basic product information saved."
            ));
        } catch (error) {
            failure(error);
        } finally {
            setBusy(false);
        }
    }

    async function saveVariant(variant) {
        if (!productId || busy) return;

        setBusy(true);
        setNotice(null);

        try {
            await initializeCsrf();

            await api.put(
                `${management}/products/${productId}/variants/${variant.public_id}`,
                {
                    name_ar: variant.name_ar,
                    name_en: variant.name_en,
                }
            );

            success(tr("تم تعديل المتغير.", "Variant updated."));
        } catch (error) {
            failure(error);
        } finally {
            setBusy(false);
        }
    }

    async function addVariant(event) {
        event.preventDefault();

        if (!productId || busy || !newVariant) return;

        setBusy(true);
        setNotice(null);

        try {
            await initializeCsrf();

            const response = await api.post(
                `${management}/products/${productId}/variants`,
                newVariant
            );

            update("variants", response.data.data.variants);
            setNewVariant(null);

            success(tr("تمت إضافة المتغير.", "Variant added."));
        } catch (error) {
            failure(error);
        } finally {
            setBusy(false);
        }
    }

    async function saveSpecifications() {
        if (!productId || busy || definitions.isError) return;

        setBusy(true);
        setNotice(null);

        try {
            const payload = [];

            for (const attribute of attributes) {
                if (attribute.value_scope === "product") {
                    if (dirtyValues[attribute.code]) {
                        payload.push({
                            code: attribute.code,
                            value: values[attribute.code],
                        });
                    }
                } else {
                    for (const variant of form.variants) {
                        const key =
                            `${variant.public_id}:${attribute.code}`;

                        if (dirtyValues[key]) {
                            payload.push({
                                code: attribute.code,
                                variant_public_id: variant.public_id,
                                value: values[key],
                            });
                        }
                    }
                }
            }

            if (!payload.length) {
                success(tr("لا توجد تغييرات.", "No changes to save."));
                return;
            }

            if (payload.length > 100) {
                throw new Error(tr(
                    "الحد الأقصى 100 قيمة في عملية الحفظ الواحدة.",
                    "A maximum of 100 values can be saved at once."
                ));
            }

            await initializeCsrf();

            await api.put(
                `${specifications}/products/${productId}/values`,
                { values: payload }
            );

            setDirtyValues({});

            success(tr(
                "تم حفظ المواصفات.",
                "Specifications saved."
            ));
        } catch (error) {
            failure(error);
        } finally {
            setBusy(false);
        }
    }

    async function savePlant() {
        if (!productId || !speciesId || busy) return;

        setBusy(true);
        setNotice(null);

        try {
            await initializeCsrf();

            const response = await api.put(
                `${specifications}/products/${productId}/plant`,
                {
                    species_public_id: speciesId,
                    variety_public_id: varietyId || null,
                }
            );

            setPlantStatus(
                response.data.data.plant?.verification_status ?? null
            );

            success(tr(
                "تم حفظ الارتباط النباتي.",
                "Plant link saved."
            ));
        } catch (error) {
            failure(error);
        } finally {
            setBusy(false);
        }
    }

    return (
        <main className="kh-product-admin" dir={ar ? "rtl" : "ltr"}>
            <header className="kh-product-header">
                <div>
                    <span className="kh-product-eyebrow">
                        KHADRA / CATALOG
                    </span>

                    <h1>{tr("إدارة المنتجات", "Product Management")}</h1>

                    <p>{tr(
                        "إدارة المنتجات والمواصفات الزراعية والتجارية",
                        "Manage products and agricultural specifications"
                    )}</p>
                </div>

                <button
                    className="kh-product-primary"
                    disabled={busy}
                    onClick={createProduct}
                >
                    + {tr("إضافة منتج", "Add product")}
                </button>
            </header>

            <div className="kh-product-summary">
                <div>
                    <small>{tr("إجمالي المنتجات", "Total products")}</small>
                    <strong>{products.data?.total ?? "—"}</strong>
                </div>

                <div>
                    <small>{tr("التصنيفات", "Categories")}</small>
                    <strong>{categories.data?.data?.total ?? "—"}</strong>
                </div>

                <div>
                    <small>{tr("وحدات القياس", "Measurement units")}</small>
                    <strong>{units.isSuccess ? unitItems.length : "—"}</strong>
                </div>
            </div>

            {!form && notice && (
                <div
                    role={notice.error ? "alert" : "status"}
                    className={`kh-product-notice ${
                        notice.error ? "is-error" : ""
                    }`}
                >
                    {notice.text}

                    <button
                        aria-label={tr("إغلاق التنبيه", "Close notification")}
                        onClick={() => setNotice(null)}
                    >×</button>
                </div>
            )}

            <section className="kh-product-panel">
                <input
                    className="kh-product-search"
                    aria-label={tr("البحث عن منتج", "Search products")}
                    placeholder={tr("البحث عن منتج...", "Search products...")}
                    maxLength={120}
                    value={search}
                    onChange={(e) => {
                        setSearch(e.target.value);
                        setPage(1);
                    }}
                />

                {products.isPending && (
                    <p>{tr("جاري التحميل...", "Loading...")}</p>
                )}

                {products.isError && (
                    <p role="alert">{errorText(products.error)}</p>
                )}

                {products.isSuccess && productItems.length === 0 && (
                    <p>{tr("لا توجد منتجات.", "No products found.")}</p>
                )}

                <div className="kh-product-filters">
                    <select
                        aria-label={tr("\u0627\u0644\u062a\u0635\u0646\u064a\u0641", "Category")}
                        value={categoryFilter}
                        onChange={(event) => setCategoryFilter(event.target.value)}
                    >
                        <option value="">
                            {tr("\u062c\u0645\u064a\u0639 \u0627\u0644\u062a\u0635\u0646\u064a\u0641\u0627\u062a", "All categories")}
                        </option>

                        {categoryItems.map((item) => (
                            <option key={item.public_id} value={item.public_id}>
                                {ar ? item.name_ar : item.name_en}
                            </option>
                        ))}
                    </select>

                    <select
                        aria-label={tr("\u0627\u0644\u062d\u0627\u0644\u0629", "Status")}
                        value={statusFilter}
                        onChange={(event) => setStatusFilter(event.target.value)}
                    >
                        <option value="">
                            {tr("\u062c\u0645\u064a\u0639 \u0627\u0644\u062d\u0627\u0644\u0627\u062a", "All statuses")}
                        </option>
                        <option value="draft">
                            {tr("\u0645\u0633\u0648\u062f\u0629", "Draft")}
                        </option>
                        <option value="published">
                            {tr("\u0645\u0646\u0634\u0648\u0631", "Published")}
                        </option>
                    </select>

                    <button
                        type="button"
                        onClick={() => {
                            setCategoryFilter("");
                            setStatusFilter("");
                            setSearch("");
                            setPage(1);
                        }}
                    >
                        {tr("\u0645\u0633\u062d \u0627\u0644\u0641\u0644\u0627\u062a\u0631", "Reset filters")}
                    </button>
                </div>

                <p className="kh-product-filter-note">
                    {tr(
                        "\u0627\u0644\u0641\u0644\u0627\u062a\u0631 \u062a\u0637\u0628\u0642 \u0639\u0644\u0649 \u0627\u0644\u0635\u0641\u062d\u0629 \u0627\u0644\u062d\u0627\u0644\u064a\u0629.",
                        "Filters apply to the current page."
                    )}
                </p>
<div className="kh-product-table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>{tr("المنتج", "Product")}</th>
                                <th>{tr("التصنيف", "Category")}</th>
                                <th>{tr("الحالة", "Status")}</th>
                                <th>{tr("الإجراءات", "Actions")}</th>
                            </tr>
                        </thead>

                        <tbody>
                            {productItems.map((item) => (
                                <tr key={item.public_id}>
                                    <td>
                                        <strong>
                                            {ar ? item.name_ar : item.name_en}
                                        </strong>

                                        <small className="kh-product-slug">
                                            {item.slug}
                                        </small>
                                    </td>

                                    <td>{ar
                                        ? item.category_name_ar
                                        : item.category_name_en}</td>

                                    <td>
                                        <span className="kh-product-status">
                                            {item.status}
                                        </span>
                                    </td>

                                    <td>
                                        <button
                                            disabled={busy}
                                            onClick={() => editProduct(item.public_id)}
                                        >
                                            {tr("تعديل", "Edit")}
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <div className="kh-product-actions">
                    <button
                        disabled={page <= 1 || busy}
                        onClick={() => setPage(page - 1)}
                    >
                        {tr("السابق", "Previous")}
                    </button>

                    <span>{page} / {products.data?.last_page ?? 1}</span>

                    <button
                        disabled={page >= (products.data?.last_page ?? 1) || busy}
                        onClick={() => setPage(page + 1)}
                    >
                        {tr("التالي", "Next")}
                    </button>
                </div>
            </section>

            {form && (
                <ProductModal
                    ar={ar}
                    busy={busy}
                    onClose={() => setForm(null)}
                >
{notice && (
                <div
                    role={notice.error ? "alert" : "status"}
                    className={`kh-product-notice ${
                        notice.error ? "is-error" : ""
                    }`}
                >
                    {notice.text}

                    <button
                        aria-label={tr("إغلاق التنبيه", "Close notification")}
                        onClick={() => setNotice(null)}
                    >×</button>
                </div>
            )}
                    <section className="kh-product-panel">
                        <header className="kh-product-header">
                            <h2>{productId
                                ? tr("تعديل المنتج", "Edit product")
                                : tr("منتج جديد", "New product")}</h2>

                            <button
                                disabled={busy}
                                onClick={() => setForm(null)}
                            >
                                {tr("إغلاق", "Close")}
                            </button>
                        </header>

                        <form onSubmit={saveProduct}>
                            <fieldset disabled={busy}>
                                <div className="kh-product-grid">
                                    <Field label={tr("الاسم بالعربي", "Arabic name")}>
                                        <input
                                            required
                                            maxLength={150}
                                            value={form.name_ar}
                                            onChange={(e) => update("name_ar", e.target.value)}
                                        />
                                    </Field>

                                    <Field label={tr("الاسم بالإنجليزي", "English name")}>
                                        <input
                                            required
                                            maxLength={150}
                                            value={form.name_en}
                                            onChange={(e) => update("name_en", e.target.value)}
                                        />
                                    </Field>

                                    <Field label="Slug">
                                        <input
                                            required
                                            maxLength={120}
                                            disabled={Boolean(productId)}
                                            pattern="[a-z0-9]+(-[a-z0-9]+)*"
                                            value={form.slug}
                                            onChange={(e) => update("slug", e.target.value)}
                                        />
                                    </Field>

                                    <Field label={tr("التصنيف", "Category")}>
                                        <select
                                            required
                                            disabled={Boolean(productId)}
                                            value={form.category_public_id}
                                            onChange={(e) => {
                                                update("category_public_id", e.target.value);
                                                setSpeciesId("");
                                                setVarietyId("");
                                                setSpeciesSearch("");
                                                setPlantStatus(null);
                                                setValues({});
                                                setDirtyValues({});
                                            }}
                                        >
                                            <option value="">—</option>

                                            {categoryItems.filter((item) =>
                                                item.is_active ||
                                                item.public_id === form.category_public_id
                                            ).map((item) => (
                                                <option
                                                    key={item.public_id}
                                                    value={item.public_id}
                                                >
                                                    {ar ? item.name_ar : item.name_en}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>

                                    {["ar", "en"].map((language) => (
                                        <Field
                                            key={language}
                                            label={language === "ar"
                                                ? tr("الوصف العربي", "Arabic description")
                                                : tr("الوصف الإنجليزي", "English description")}
                                        >
                                            <textarea
                                                maxLength={5000}
                                                value={form[`description_${language}`] ?? ""}
                                                onChange={(e) =>
                                                    update(`description_${language}`, e.target.value)
                                                }
                                            />
                                        </Field>
                                    ))}
                                </div>

                                {categories.isError && (
                                    <p role="alert">{errorText(categories.error)}</p>
                                )}

                                {units.isError && (
                                    <p role="alert">{errorText(units.error)}</p>
                                )}

                                <h3>{tr("متغيرات المنتج", "Product variants")}</h3>

                                {form.variants.map((variant, index) => (
                                    <div
                                        key={variant.public_id ?? index}
                                        className="kh-product-variant"
                                    >
                                        <div className="kh-product-grid">
                                            {["sku", "name_ar", "name_en"].map((field) => (
                                                <Field key={field} label={
                                                    field === "sku"
                                                        ? "SKU"
                                                        : field === "name_ar"
                                                            ? tr("الاسم العربي", "Arabic name")
                                                            : tr("الاسم الإنجليزي", "English name")
                                                }>
                                                    <input
                                                        required
                                                        maxLength={field === "sku" ? 80 : 150}
                                                        disabled={Boolean(productId) && field === "sku"}
                                                        value={variant[field]}
                                                        onChange={(e) =>
                                                            updateVariant(index, field, e.target.value)
                                                        }
                                                    />
                                                </Field>
                                            ))}

                                            <Field label={tr("الوحدة", "Unit")}>
                                                <select
                                                    required
                                                    disabled={Boolean(productId)}
                                                    value={variant.unit_code}
                                                    onChange={(e) =>
                                                        updateVariant(index, "unit_code", e.target.value)
                                                    }
                                                >
                                                    <option value="">—</option>

                                                    {unitItems.map((unit) => (
                                                        <option key={unit.code} value={unit.code}>
                                                            {ar ? unit.name_ar : unit.name_en}
                                                        </option>
                                                    ))}
                                                </select>
                                            </Field>
                                        </div>

                                        {productId ? (
                                            <button
                                                type="button"
                                                disabled={!variant.name_ar.trim() || !variant.name_en.trim()}
                                                onClick={() => saveVariant(variant)}
                                            >
                                                {tr("حفظ المتغير", "Save variant")}
                                            </button>
                                        ) : form.variants.length > 1 && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    update(
                                                        "variants",
                                                        form.variants.filter((_, i) => i !== index)
                                                    )
                                                }
                                            >
                                                {tr("إزالة المتغير", "Remove variant")}
                                            </button>
                                        )}
                                    </div>
                                ))}

                                {!productId && (
                                    <button
                                        type="button"
                                        disabled={form.variants.length >= 50}
                                        onClick={() =>
                                            update("variants", [...form.variants, emptyVariant()])
                                        }
                                    >
                                        + {tr("إضافة متغير", "Add variant")}
                                    </button>
                                )}

                                <div className="kh-product-actions">
                                    <button
                                        className="kh-product-primary"
                                        type="submit"
                                    >
                                        {busy
                                            ? tr("جاري الحفظ...", "Saving...")
                                            : productId
                                                ? tr("حفظ البيانات الأساسية", "Save basic details")
                                                : tr("إنشاء مسودة", "Create draft")}
                                    </button>
                                </div>
                            </fieldset>
                        </form>

                        {productId && !newVariant && (
                            <button
                                disabled={busy}
                                onClick={() => setNewVariant(emptyVariant())}
                            >
                                + {tr("متغير جديد", "New variant")}
                            </button>
                        )}

                        {productId && newVariant && (
                            <form
                                className="kh-product-variant"
                                onSubmit={addVariant}
                            >
                                <fieldset disabled={busy}>
                                    <div className="kh-product-grid">
                                        {["sku", "name_ar", "name_en"].map((field) => (
                                            <Field key={field} label={field}>
                                                <input
                                                    required
                                                    maxLength={field === "sku" ? 80 : 150}
                                                    value={newVariant[field]}
                                                    onChange={(e) => setNewVariant((previous) => ({
                                                        ...previous,
                                                        [field]: e.target.value,
                                                    }))}
                                                />
                                            </Field>
                                        ))}

                                        <Field label={tr("الوحدة", "Unit")}>
                                            <select
                                                required
                                                value={newVariant.unit_code}
                                                onChange={(e) => setNewVariant((previous) => ({
                                                    ...previous,
                                                    unit_code: e.target.value,
                                                }))}
                                            >
                                                <option value="">—</option>

                                                {unitItems.map((unit) => (
                                                    <option key={unit.code} value={unit.code}>
                                                        {ar ? unit.name_ar : unit.name_en}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                    </div>

                                    <div className="kh-product-actions">
                                        <button
                                            type="submit"
                                            className="kh-product-primary"
                                        >
                                            {tr("إضافة", "Add")}
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() => setNewVariant(null)}
                                        >
                                            {tr("إلغاء", "Cancel")}
                                        </button>
                                    </div>
                                </fieldset>
                            </form>
                        )}
                    </section>

                    {productId && <CatalogImageManager key={productId} kind="product" owner={productId} ar={ar} />}

                    <section className="kh-product-panel">
                        <h2>{tr("المواصفات الديناميكية", "Dynamic specifications")}</h2>

                        <p>{tr(
                            "تظهر المواصفات تلقائيا حسب التصنيف المختار.",
                            "Specifications are determined by the selected category."
                        )}</p>

                        {definitions.isFetching && (
                            <p>{tr("جاري تحميل المواصفات...", "Loading specifications...")}</p>
                        )}

                        {definitions.isError && (
                            <p role="alert">{errorText(definitions.error)}</p>
                        )}

                        {!productId && (
                            <p>{tr(
                                "احفظ المنتج أولا لتفعيل حفظ المواصفات.",
                                "Save the product first to enable specification saving."
                            )}</p>
                        )}

                        {definitions.isSuccess && attributes.length === 0 && (
                            <p>{tr(
                                "لا توجد مواصفات معرفة لهذا التصنيف.",
                                "No specifications are defined for this category."
                            )}</p>
                        )}

                        <fieldset disabled={busy || !productId}>
                            <div className="kh-product-grid">
                                {attributes.filter((a) =>
                                    a.value_scope === "product"
                                ).map((attribute) => (
                                    <AttributeInput
                                        key={attribute.code}
                                        attribute={attribute}
                                        ar={ar}
                                        value={values[attribute.code]}
                                        onChange={(value) =>
                                            updateValue(attribute.code, value)
                                        }
                                    />
                                ))}
                            </div>

                            {productId && form.variants.map((variant) => (
                                <div
                                    key={variant.public_id}
                                    className="kh-product-variant"
                                >
                                    <h3>{variant.sku}</h3>

                                    <div className="kh-product-grid">
                                        {attributes.filter((a) =>
                                            a.value_scope === "variant"
                                        ).map((attribute) => {
                                            const key = `${variant.public_id}:${attribute.code}`;

                                            return (
                                                <AttributeInput
                                                    key={key}
                                                    attribute={attribute}
                                                    ar={ar}
                                                    value={values[key]}
                                                    onChange={(value) =>
                                                        updateValue(key, value)
                                                    }
                                                />
                                            );
                                        })}
                                    </div>
                                </div>
                            ))}

                            <button
                                className="kh-product-primary"
                                disabled={
                                    definitions.isError ||
                                    definitions.isFetching ||
                                    !Object.keys(dirtyValues).length
                                }
                                onClick={saveSpecifications}
                            >
                                {tr("حفظ المواصفات", "Save specifications")}
                            </button>
                        </fieldset>
                    </section>

                    {showPlantSection && (
<section className="kh-product-panel">
                        <h2>{tr("المعلومات الزراعية", "Agricultural information")}</h2>

<div style={{
    display: "flex",
    flexWrap: "wrap",
    gap: "10px",
    marginBottom: "16px"
}}>
    <a
        href="/admin/agriculture"
        target="_blank"
        rel="noopener noreferrer"
        style={{
            display: "inline-block",
            padding: "10px 16px",
            border: "1px solid #438c68",
            borderRadius: "10px",
            color: "#176b43",
            textDecoration: "none",
            fontWeight: 600
        }}
    >
        {tr(
            "+ \u0625\u0636\u0627\u0641\u0629 \u0646\u0648\u0639 \u0646\u0628\u0627\u062a\u064a",
            "+ Add plant species"
        )}
    </a>

    <button
        type="button"
        disabled={species.isFetching}
        onClick={() => species.refetch()}
    >
        {tr(
            "\u062a\u062d\u062f\u064a\u062b \u0642\u0627\u0626\u0645\u0629 \u0627\u0644\u0646\u0628\u0627\u062a\u0627\u062a",
            "Refresh species list"
        )}
    </button>
</div>


                        <p>{tr(
                            "اربط المنتج بالنوع النباتي لاستعراض بيانات الزراعة والعناية.",
                            "Link the product to a species to view growing and care information."
                        )}</p>

                        {plantStatus && (
                            <span className="kh-product-status">
                                {tr("حالة الارتباط", "Link status")}: {plantStatus}
                            </span>
                        )}

                        <fieldset disabled={busy}>
                            <div className="kh-product-grid">
                                <Field label={tr("البحث عن نبات", "Search species")}>
                                    <input
                                        maxLength={120}
                                        value={speciesSearch}
                                        onChange={(e) => setSpeciesSearch(e.target.value)}
                                    />
                                </Field>

                                <Field label={tr("النوع النباتي", "Plant species")}>
                                    <select
                                        value={speciesId}
                                        onChange={(e) => {
                                            setSpeciesId(e.target.value);
                                            setVarietyId("");
                                            setPlantStatus(null);
                                        }}
                                    >
                                        <option value="">—</option>

                                        {speciesOptions.map((item) => (
                                            <option
                                                key={item.public_id}
                                                value={item.public_id}
                                            >
                                                {ar ? item.name_ar : item.name_en}
                                                {" — "}{item.scientific_name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>

                                <Field label={tr("الصنف النباتي", "Plant variety")}>
                                    <select
                                        disabled={!speciesId || plant.isFetching}
                                        value={varietyId}
                                        onChange={(e) => {
                                            setVarietyId(e.target.value);
                                            setPlantStatus(null);
                                        }}
                                    >
                                        <option value="">—</option>

                                        {(plantData?.varieties ?? []).map((item) => (
                                            <option
                                                key={item.public_id}
                                                value={item.public_id}
                                            >
                                                {ar ? item.name_ar : item.name_en}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>

                            {species.isSuccess && speciesOptions.length === 0 && (
                                <p role="status">
                                    {tr(
                                        "\u0644\u0627 \u062a\u0648\u062c\u062f \u0646\u0628\u0627\u062a\u0627\u062a \u0645\u0637\u0627\u0628\u0642\u0629. \u062c\u0631\u0628 \u0627\u0633\u0645\u0627 \u0622\u062e\u0631.",
                                        "No matching species. Try another name."
                                    )}
                                </p>
                            )}
{species.isError && (
                                <p role="alert">{errorText(species.error)}</p>
                            )}

                            {plant.isError && (
                                <p role="alert">{errorText(plant.error)}</p>
                            )}

                            {plant.isFetching && speciesId && (
                                <p>{tr("جاري تحميل المعلومات...", "Loading plant information...")}</p>
                            )}

                            {selectedSpecies && (
                                <div className="kh-product-science">
                                    <h3>{selectedSpecies.scientific_name}</h3>

                                    <p>
                                        {tr("حالة النوع النباتي", "Species status")}:
                                        {" "}{selectedSpecies.publication_status}
                                    </p>
                                </div>
                            )}

                            {(plantData?.growing_profiles ?? []).map((profile) => (
                                <article
                                    key={profile.public_id}
                                    className="kh-product-science"
                                >
                                    <strong>
                                        {profile.publication_status === "published"
                                            ? tr("ملف منشور", "Published profile")
                                            : tr("مسودة غير معتمدة", "Unverified draft")}
                                    </strong>

                                    <div className="kh-product-grid">
                                        {[
                                            [tr("البيئة", "Environment"), profile.growing_environment],
                                            [tr("أدنى حرارة °C", "Minimum temperature °C"), profile.temperature_min_c],
                                            [tr("أعلى حرارة °C", "Maximum temperature °C"), profile.temperature_max_c],
                                            [tr("الحرارة المثالية °C", "Optimal temperature °C"), profile.temperature_optimal_c],
                                            ["pH Min", profile.soil_ph_min],
                                            ["pH Max", profile.soil_ph_max],
                                            [tr("أدنى ساعات الشمس", "Minimum sunlight hours"), profile.sunlight_hours_min],
                                            [tr("أعلى ساعات الشمس", "Maximum sunlight hours"), profile.sunlight_hours_max],
                                            [
                                                tr("يتطلب تصريفا جيدا", "Requires good drainage"),
                                                profile.requires_good_drainage == null
                                                    ? null
                                                    : Number(profile.requires_good_drainage)
                                                        ? tr("نعم", "Yes")
                                                        : tr("لا", "No"),
                                            ],
                                            [
                                                tr("يتحمل الصقيع", "Frost tolerant"),
                                                profile.frost_tolerant == null
                                                    ? null
                                                    : Number(profile.frost_tolerant)
                                                        ? tr("نعم", "Yes")
                                                        : tr("لا", "No"),
                                            ],
                                        ].map(([label, value]) => (
                                            <div key={label}>
                                                <small>{label}</small>
                                                <strong>{value ?? "—"}</strong>
                                            </div>
                                        ))}
                                    </div>

                                    <p>{ar ? profile.notes_ar : profile.notes_en}</p>
                                </article>
                            ))}

                            <button
                                className="kh-product-primary"
                                disabled={
                                    !productId ||
                                    !speciesId ||
                                    plant.isFetching ||
                                    plant.isError ||
                                    !plant.isSuccess
                                }
                                onClick={savePlant}
                            >
                                {tr("حفظ الارتباط النباتي", "Save plant link")}
                            </button>
                        </fieldset>
                    </section>
)}
                </ProductModal>
            )}
        </main>
    );
}