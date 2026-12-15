import { useEffect, useRef, useState } from "react";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useAuthStore } from "../../stores/authStore";
import api from "../../services/api";
import { initializeCsrf } from "../../services/csrfService";
import "../../styles/admin-catalog-management.css";

const base = "/admin/catalog/management";
const specs = "/admin/catalog/specifications";

async function loadAll(url) {
    let page = 1;
    let rows = [];
    let lastPage = 1;

    do {
        const response = await api.get(url, {
            params: { page },
        });

        const result = response.data.data;

        if (Array.isArray(result)) return result;

        rows = [...rows, ...result.data];
        lastPage = result.last_page;
        page++;
    } while (page <= lastPage);

    return rows;
}

function errorMessage(error) {
    const data = error.response?.data;

    return data?.errors
        ? Object.values(data.errors).flat().join(" | ")
        : data?.message || error.message;
}

function Modal({ children, close, busy, title }) {
    const ref = useRef(null);

    useEffect(() => {
        const dialog = ref.current;
        dialog.showModal();

        return () => dialog.close();
    }, []);

    return (
        <dialog
            ref={ref}
            className="kcm-modal"
            aria-label={title}
            onCancel={(event) => {
                event.preventDefault();
                if (!busy) close();
            }}
        >
            <header className="kcm-heading">
                <h2>{title}</h2>
                <button
                    type="button"
                    disabled={busy}
                    onClick={close}
                    aria-label="Close"
                >
                    X
                </button>
            </header>

            {children}
        </dialog>
    );
}

export default function AdminCatalogManagementPage() {
    const user = useAuthStore((state) => state.user);

    if (!user?.roles?.includes("super_admin")) {
        return <Navigate to="/forbidden" replace />;
    }

    return <Management key={user.id} />;
}

function Management() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;
    const name = (item) => ar ? item.name_ar : item.name_en;

    const [categories, setCategories] = useState([]);
    const [attributes, setAttributes] = useState([]);
    const [definitions, setDefinitions] = useState([]);
    const [categoryId, setCategoryId] = useState("");
    const [tab, setTab] = useState("categories");
    const [search, setSearch] = useState("");
    const [modal, setModal] = useState(null);
    const [form, setForm] = useState({});
    const [busy, setBusy] = useState(false);
    const [loading, setLoading] = useState(true);
    const [definitionLoading, setDefinitionLoading] = useState(false);
    const [error, setError] = useState("");
    const [modalError, setModalError] = useState("");
    const [success, setSuccess] = useState("");
    const [revision, setRevision] = useState(0);

    useEffect(() => {
        let active = true;

        Promise.all([
            loadAll(`${base}/categories`),
            loadAll(`${base}/attributes`),
        ]).then(([cats, attrs]) => {
            if (!active) return;

            setCategories(cats);
            setAttributes(attrs);
            setError("");
        }).catch((failure) => {
            if (active) setError(errorMessage(failure));
        }).finally(() => {
            if (active) setLoading(false);
        });

        return () => { active = false; };
    }, [revision]);

    useEffect(() => {
        let active = true;

        if (categoryId) {
            api.get(`${specs}/categories/${categoryId}`)
                .then((response) => {
                    if (active) {
                        setDefinitions(response.data.data);
                    }
                })
                .catch((failure) => {
                    if (active) setError(errorMessage(failure));
                })
                .finally(() => {
                    if (active) setDefinitionLoading(false);
                });
        }

        return () => { active = false; };
    }, [categoryId, revision]);

    function update(key, value) {
        setForm((previous) => ({
            ...previous,
            [key]: value,
        }));
    }

    function open(type, data = {}) {
        setModalError("");
        setSuccess("");
        setForm(data);
        setModal(type);
    }

    function selectCategory(id) {
        setTab("mapping");

        if (categoryId === id) {
            return;
        }

        setDefinitions([]);
        setDefinitionLoading(true);
        setError("");
        setCategoryId(id);
    }

    function refresh() {
        setLoading(true);
        setError("");
        if (categoryId) setDefinitionLoading(true);
        setRevision((value) => value + 1);
    }

    async function save(event) {
        event.preventDefault();

        if (busy) return;

        setBusy(true);
        setModalError("");

        try {
            await initializeCsrf();

            if (modal === "category") {
                await api.post("/admin/catalog/categories", {
                    slug: form.slug,
                    name_ar: form.name_ar,
                    name_en: form.name_en,
                    parent_public_id:
                        form.parent_public_id || null,
                });
            }

            if (modal === "attribute") {
                await api.post(`${base}/attributes`, {
                    code: form.code,
                    name_ar: form.name_ar,
                    name_en: form.name_en,
                    data_type: form.data_type,
                    minimum_value:
                        form.data_type === "number" &&
                        form.minimum_value !== "" &&
                        form.minimum_value != null
                            ? Number(form.minimum_value)
                            : null,
                    maximum_value:
                        form.data_type === "number" &&
                        form.maximum_value !== "" &&
                        form.maximum_value != null
                            ? Number(form.maximum_value)
                            : null,
                    is_filterable: Boolean(form.is_filterable),
                });
            }

            if (modal === "option") {
                await api.post(
                    `${base}/attributes/${form.attribute_public_id}/options`,
                    {
                        code: form.code,
                        name_ar: form.name_ar,
                        name_en: form.name_en,
                        sort_order: Number(form.sort_order || 0),
                    }
                );
            }

            if (modal === "mapping") {
                await api.put(
                    `${base}/categories/${categoryId}/attributes`,
                    {
                        attribute_public_id: form.attribute_public_id,
                        value_scope: form.value_scope,
                        is_required: Boolean(form.is_required),
                        sort_order: Number(form.sort_order || 0),
                    }
                );
            }

            setModal(null);
            setSuccess(t("تم الحفظ بنجاح", "Saved successfully"));
            refresh();
        } catch (failure) {
            setModalError(errorMessage(failure));
        } finally {
            setBusy(false);
        }
    }

    function field(label, key, options = {}) {
        return (
            <label className="kcm-field">
                <span>{label}</span>
                <input
                    {...options}
                    value={form[key] ?? ""}
                    onChange={(event) =>
                        update(key, event.target.value)
                    }
                />
            </label>
        );
    }

    function names() {
        return (
            <>
                {field(t("الاسم بالعربية", "Arabic name"), "name_ar", {
                    required: true,
                    maxLength: 150,
                })}
                {field(t("الاسم بالإنجليزية", "English name"), "name_en", {
                    required: true,
                    maxLength: 150,
                })}
            </>
        );
    }

    const matches = (item) =>
        [item.name_ar, item.name_en, item.code, item.slug]
            .filter(Boolean)
            .join(" ")
            .toLowerCase()
            .includes(search.toLowerCase());

    const selectedCategory = categories.find(
        (item) => item.public_id === categoryId
    );

    const titles = {
        category: t("إضافة تصنيف", "Add category"),
        attribute: t("إضافة مواصفة", "Add attribute"),
        option: t("إضافة خيار", "Add option"),
        mapping: t("ربط مواصفة", "Assign attribute"),
    };

    return (
        <main className="kcm-page" dir={ar ? "rtl" : "ltr"}>
            <header className="kcm-heading">
                <div>
                    <h1>
                        {t("التصنيفات والمواصفات", "Categories & Attributes")}
                    </h1>
                    <p>
                        {t(
                            "إدارة هيكل المنتجات والمواصفات الديناميكية",
                            "Manage catalog structure and dynamic specifications"
                        )}
                    </p>
                </div>

                <button onClick={refresh} disabled={loading}>
                    {t("تحديث", "Refresh")}
                </button>
            </header>

            <div className="kcm-stats">
                <article>
                    <small>{t("التصنيفات", "Categories")}</small>
                    <strong>{categories.length}</strong>
                </article>
                <article>
                    <small>{t("المواصفات", "Attributes")}</small>
                    <strong>{attributes.length}</strong>
                </article>
                <article>
                    <small>{t("قابلة للفلترة", "Filterable")}</small>
                    <strong>
                        {attributes.filter(
                            (item) => Number(item.is_filterable)
                        ).length}
                    </strong>
                </article>
            </div>

            <nav className="kcm-tabs">
                {[
                    ["categories", t("التصنيفات", "Categories")],
                    ["attributes", t("المواصفات", "Attributes")],
                    ["mapping", t("ربط المواصفات", "Assignments")],
                ].map(([key, label]) => (
                    <button
                        key={key}
                        className={tab === key ? "active" : ""}
                        onClick={() => {
                            setTab(key);
                            setSearch("");
                        }}
                    >
                        {label}
                    </button>
                ))}
            </nav>

            {error && (
                <div className="kcm-error" role="alert">{error}</div>
            )}

            {success && (
                <div className="kcm-success" role="status">{success}</div>
            )}

            {loading ? (
                <p>{t("جاري التحميل...", "Loading...")}</p>
            ) : (
                <section className="kcm-panel">
                    <header className="kcm-heading">
                        {tab !== "mapping" ? (
                            <input
                                className="kcm-search"
                                placeholder={t("بحث...", "Search...")}
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                            />
                        ) : (
                            <select
                                value={categoryId}
                                onChange={(event) =>
                                    selectCategory(event.target.value)
                                }
                            >
                                <option value="" disabled>
                                    {t("اختر التصنيف", "Choose category")}
                                </option>

                                {categories.filter(
                                    (item) => Number(item.is_active)
                                ).map((item) => (
                                    <option
                                        key={item.public_id}
                                        value={item.public_id}
                                    >
                                        {name(item)}
                                    </option>
                                ))}
                            </select>
                        )}

                        {tab === "categories" && (
                            <button
                                className="kcm-primary"
                                onClick={() => open("category")}
                            >
                                + {titles.category}
                            </button>
                        )}

                        {tab === "attributes" && (
                            <button
                                className="kcm-primary"
                                onClick={() => open("attribute", {
                                    data_type: "number",
                                    is_filterable: true,
                                })}
                            >
                                + {titles.attribute}
                            </button>
                        )}

                        {tab === "mapping" && (
                            <button
                                className="kcm-primary"
                                disabled={!categoryId || definitionLoading}
                                onClick={() => open("mapping", {
                                    value_scope: "product",
                                    is_required: false,
                                    sort_order: 0,
                                })}
                            >
                                + {titles.mapping}
                            </button>
                        )}
                    </header>

                    {tab === "categories" && (
                        <div className="kcm-list">
                            {categories.filter(matches).map((item) => (
                                <article
                                    className="kcm-item"
                                    key={item.public_id}
                                >
                                    <div>
                                        <h3>{name(item)}</h3>
                                        <small>{item.slug}</small>
                                    </div>

                                    <span>
                                        {Number(item.is_active)
                                            ? t("نشط", "Active")
                                            : t("غير نشط", "Inactive")}
                                    </span>

                                    <button
                                        disabled={!Number(item.is_active)}
                                        onClick={() =>
                                            selectCategory(item.public_id)
                                        }
                                    >
                                        {t("إدارة المواصفات", "Manage attributes")}
                                    </button>
                                </article>
                            ))}
                        </div>
                    )}

                    {tab === "attributes" && (
                        <div className="kcm-list">
                            {attributes.filter(matches).map((item) => (
                                <article
                                    className="kcm-item"
                                    key={item.public_id}
                                >
                                    <div>
                                        <h3>{name(item)}</h3>
                                        <small>{item.code}</small>
                                    </div>

                                    <span>{item.data_type}</span>

                                    <span>
                                        {Number(item.is_filterable)
                                            ? t("قابلة للفلترة", "Filterable")
                                            : "-"}
                                    </span>

                                    {item.data_type === "select" &&
                                        Number(item.is_active) === 1 && (
                                        <button onClick={() =>
                                            open("option", {
                                                attribute_public_id: item.public_id,
                                                sort_order: 0,
                                            })
                                        }>
                                            + {titles.option}
                                        </button>
                                    )}
                                </article>
                            ))}
                        </div>
                    )}

                    {tab === "mapping" && (
                        <>
                            {selectedCategory && (
                                <h2>{name(selectedCategory)}</h2>
                            )}

                            {definitionLoading ? (
                                <p>{t("جاري التحميل...", "Loading...")}</p>
                            ) : (
                                <div className="kcm-list">
                                    {categoryId && !definitions.length && (
                                        <p>
                                            {t(
                                                "لا توجد مواصفات معروضة",
                                                "No attributes to display"
                                            )}
                                        </p>
                                    )}

                                    {definitions.map((item) => (
                                        <article
                                            className="kcm-item"
                                            key={item.public_id}
                                        >
                                            <div>
                                                <h3>{name(item)}</h3>
                                                <small>{item.code}</small>

                                                {item.options?.length > 0 && (
                                                    <p>
                                                        {item.options.map(name).join(" / ")}
                                                    </p>
                                                )}
                                            </div>

                                            <span>{item.value_scope}</span>
                                            <span>{item.data_type}</span>
                                            <span>
                                                {Number(item.is_required)
                                                    ? t("إجباري", "Required")
                                                    : t("اختياري", "Optional")}
                                            </span>
                                        </article>
                                    ))}
                                </div>
                            )}
                        </>
                    )}
                </section>
            )}

            {modal && (
                <Modal
                    title={titles[modal]}
                    busy={busy}
                    close={() => setModal(null)}
                >
                    <form onSubmit={save} className="kcm-form">
                        {modalError && (
                            <div className="kcm-error" role="alert">
                                {modalError}
                            </div>
                        )}

                        <fieldset disabled={busy}>
                            {modal === "category" && (
                                <>
                                    {names()}

                                    {field("Slug", "slug", {
                                        required: true,
                                        maxLength: 120,
                                        pattern: "[a-z0-9]+(-[a-z0-9]+)*",
                                    })}

                                    <label className="kcm-field">
                                        <span>
                                            {t("التصنيف الرئيسي", "Parent category")}
                                        </span>
                                        <select
                                            value={form.parent_public_id || ""}
                                            onChange={(event) =>
                                                update(
                                                    "parent_public_id",
                                                    event.target.value
                                                )
                                            }
                                        >
                                            <option value="">
                                                {t("بدون تصنيف رئيسي", "No parent")}
                                            </option>

                                            {categories.filter(
                                                (item) => Number(item.is_active)
                                            ).map((item) => (
                                                <option
                                                    key={item.public_id}
                                                    value={item.public_id}
                                                >
                                                    {name(item)}
                                                </option>
                                            ))}
                                        </select>
                                    </label>
                                </>
                            )}

                            {modal === "attribute" && (
                                <>
                                    {names()}

                                    {field("Code", "code", {
                                        required: true,
                                        maxLength: 80,
                                        pattern: "[a-z][a-z0-9_]*",
                                    })}

                                    <label className="kcm-field">
                                        <span>{t("نوع البيانات", "Data type")}</span>
                                        <select
                                            value={form.data_type}
                                            onChange={(event) =>
                                                update("data_type", event.target.value)
                                            }
                                        >
                                            <option value="number">{t("رقم", "Number")}</option>
                                            <option value="text">{t("نص", "Text")}</option>
                                            <option value="boolean">{t("نعم أو لا", "Boolean")}</option>
                                            <option value="select">{t("قائمة خيارات", "Select")}</option>
                                            <option value="date">{t("تاريخ", "Date")}</option>
                                        </select>
                                    </label>

                                    {form.data_type === "number" && (
                                        <>
                                            {field(t("الحد الأدنى", "Minimum"), "minimum_value", {
                                                type: "number",
                                                step: "any",
                                            })}

                                            {field(t("الحد الأعلى", "Maximum"), "maximum_value", {
                                                type: "number",
                                                step: "any",
                                            })}
                                        </>
                                    )}

                                    <label className="kcm-check">
                                        <input
                                            type="checkbox"
                                            checked={Boolean(form.is_filterable)}
                                            onChange={(event) =>
                                                update("is_filterable", event.target.checked)
                                            }
                                        />
                                        {t("قابلة للفلترة", "Filterable")}
                                    </label>
                                </>
                            )}

                            {modal === "option" && (
                                <>
                                    {names()}

                                    {field("Code", "code", {
                                        required: true,
                                        maxLength: 80,
                                        pattern: "[a-z0-9_\\-]+",
                                    })}

                                    {field(t("الترتيب", "Sort order"), "sort_order", {
                                        type: "number",
                                        min: 0,
                                        max: 10000,
                                    })}
                                </>
                            )}

                            {modal === "mapping" && (
                                <>
                                    <label className="kcm-field">
                                        <span>{t("المواصفة", "Attribute")}</span>

                                        <select
                                            required
                                            value={form.attribute_public_id || ""}
                                            onChange={(event) =>
                                                update("attribute_public_id", event.target.value)
                                            }
                                        >
                                            <option value="">
                                                {t("اختر المواصفة", "Choose attribute")}
                                            </option>

                                            {attributes.filter(
                                                (item) =>
                                                    Number(item.is_active) &&
                                                    !definitions.some(
                                                        (definition) =>
                                                            definition.public_id === item.public_id
                                                    )
                                            ).map((item) => (
                                                <option
                                                    key={item.public_id}
                                                    value={item.public_id}
                                                >
                                                    {name(item)} ({item.code})
                                                </option>
                                            ))}
                                        </select>
                                    </label>

                                    <label className="kcm-field">
                                        <span>{t("نطاق المواصفة", "Value scope")}</span>
                                        <select
                                            value={form.value_scope}
                                            onChange={(event) =>
                                                update("value_scope", event.target.value)
                                            }
                                        >
                                            <option value="product">
                                                {t("المنتج", "Product")}
                                            </option>
                                            <option value="variant">
                                                {t("نسخة المنتج", "Variant")}
                                            </option>
                                        </select>
                                    </label>

                                    <label className="kcm-check">
                                        <input
                                            type="checkbox"
                                            checked={Boolean(form.is_required)}
                                            onChange={(event) =>
                                                update("is_required", event.target.checked)
                                            }
                                        />
                                        {t("مواصفة إجبارية", "Required attribute")}
                                    </label>

                                    {field(t("الترتيب", "Sort order"), "sort_order", {
                                        type: "number",
                                        required: true,
                                        min: 0,
                                        max: 10000,
                                    })}
                                </>
                            )}
                        </fieldset>

                        <footer className="kcm-actions">
                            <button
                                type="button"
                                disabled={busy}
                                onClick={() => setModal(null)}
                            >
                                {t("إلغاء", "Cancel")}
                            </button>

                            <button
                                type="submit"
                                className="kcm-primary"
                                disabled={busy}
                            >
                                {busy
                                    ? t("جاري الحفظ...", "Saving...")
                                    : t("حفظ", "Save")}
                            </button>
                        </footer>
                    </form>
                </Modal>
            )}
        </main>
    );
}