import { useRef, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";

import {
    Store,
    Search,
    Package,
    RefreshCw,
    Pencil,
    Plus,
    CircleAlert,
    CheckCircle2,
    Warehouse,
    Tag,
} from "lucide-react";

import FormError from "../../components/common/FormError";
import Pagination from "../../components/common/Pagination";

import {
    marketplaceActivity,
    marketplaceService,
} from "../../services/marketplaceService";

import { useWorkspaceStore } from "../../stores/workspaceStore";
import { normalizeApiError } from "../../utils/apiErrors";

import {
    validateListing,
    listingStatus,
    filterSellerListings,
    MAX_LISTING_PRICE_MINOR,
} from "../../utils/sellerListingRules";

import "../../styles/account.css";
import "../../styles/onboarding.css";
import "../../styles/seller-listings.css";

export default function SellerListingsPage() {
    const { i18n } = useTranslation();

    const activity = useWorkspaceStore(
        state => marketplaceActivity(state.activeWorkspace)
    );

    if (!activity) {
        return <Navigate to="/forbidden" replace />;
    }

    return (
        <SellerInventory
            key={activity.public_id}
            activity={activity.public_id}
            arabic={i18n.language.startsWith("ar")}
        />
    );
}

function SellerInventory({ activity, arabic }) {
    const [page, setPage] = useState(1);
    const [editing, setEditing] = useState(null);
    const [notice, setNotice] = useState("");
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("all");
    const [formError, setFormError] = useState("");

    const submitLock = useRef(false);

    const t = (ar, en) => arabic ? ar : en;
    const client = useQueryClient();
    const prefix = ["marketplace-seller", activity];

    const inventory = useQuery({
        queryKey: [...prefix, page],
        queryFn: () => marketplaceService.inventory(activity, page),
        staleTime: 15_000,
        refetchOnWindowFocus: true,
    });

    const save = useMutation({
        mutationFn: ({ balanceId, fields }) =>
            marketplaceService.listing(activity, balanceId, fields),

        async onSuccess() {
            setEditing(null);
            setFormError("");
            setNotice(t("حُفظ العرض بنجاح.", "Listing saved successfully."));

            await Promise.all([
                client.invalidateQueries({ queryKey: prefix }),
                client.invalidateQueries({
                    queryKey: ["marketplace-offers"],
                }),
            ]);
        },

        onSettled() {
            submitLock.current = false;
        },
    });

    const error = inventory.error || save.error;
    const failure = error && normalizeApiError(error);

    const items = Array.isArray(inventory.data?.data)
        ? inventory.data.data
        : [];

    const visible = filterSellerListings(items, search, status);

    const counts = {
        all: items.length,
        active: items.filter(item => listingStatus(item) === "active").length,
        inactive: items.filter(item => listingStatus(item) === "inactive").length,
        unlisted: items.filter(item => listingStatus(item) === "unlisted").length,
    };

    const labels = {
        all: t("الكل", "All"),
        active: t("نشط", "Active"),
        inactive: t("غير نشط", "Inactive"),
        unlisted: t("بدون عرض", "Not listed"),
        unknown: t("غير متاح", "Unavailable"),
    };

    function startEditing(item) {
        save.reset();
        setNotice("");
        setFormError("");
        setEditing(item);
    }

    function submitListing(event) {
        event.preventDefault();

        if (!editing || submitLock.current || save.isPending) {
            return;
        }

        const form = new FormData(event.currentTarget);

        const result = validateListing({
            currency: form.get("currency"),
            unit_price_minor: form.get("price"),
            is_active: form.has("active"),
        });

        if (!result.valid) {
            setFormError(
                result.errors.currency
                    ? t(
                        "أدخل رمز عملة صحيحا من ثلاثة أحرف.",
                        "Enter a valid three-letter currency code."
                    )
                    : t(
                        "أدخل سعرا صحيحا ضمن الحدود المسموحة.",
                        "Enter a valid price within the permitted limits."
                    )
            );

            return;
        }

        setFormError("");
        submitLock.current = true;

        save.mutate({
            balanceId: editing.balance_id,
            fields: result.data,
        });
    }

    return (
        <section className="account-panel account-stack kh-seller-listings">

            <header className="kh-seller-header">
                <div className="kh-seller-heading">
                    <span className="kh-seller-icon">
                        <Store size={25} />
                    </span>

                    <div>
                        <h1>{t("إدارة عروض المتجر", "Seller listings")}</h1>

                        <p>
                            {t(
                                "إدارة عروض البيع المرتبطة بالمخزون المؤهل.",
                                "Manage sales listings linked to eligible inventory."
                            )}
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    className="account-secondary"
                    disabled={inventory.isFetching || save.isPending}
                    onClick={() => inventory.refetch()}
                >
                    <RefreshCw size={17} />
                    {t("تحديث", "Refresh")}
                </button>
            </header>

            {failure && (
                <FormError
                    message={
                        Object.values(failure.errors ?? {}).flat()[0]
                        || failure.message
                    }
                />
            )}

            {notice && (
                <div className="kh-seller-success" role="status">
                    <CheckCircle2 size={20} />
                    <span>{notice}</span>
                </div>
            )}

            {editing ? (
                <form
                    className="account-form kh-seller-editor"
                    key={editing.balance_id}
                    onSubmit={submitListing}
                    aria-busy={save.isPending}
                >
                    <h2>
                        {arabic ? editing.name_ar : editing.name_en}
                    </h2>

                    <p>
                        <bdi>
                            {editing.sku} · {editing.warehouse_code}
                        </bdi>
                    </p>

                    {formError && <FormError message={formError} />}

                    <fieldset disabled={save.isPending}>
                        <label className="account-field">
                            {t("رمز العملة", "Currency code")}

                            <input
                                name="currency"
                                dir="ltr"
                                maxLength={3}
                                minLength={3}
                                pattern="[A-Za-z]{3}"
                                autoComplete="off"
                                required
                                defaultValue={editing.currency || "JOD"}
                            />
                        </label>

                        <label className="account-field">
                            {t(
                                "السعر بأصغر وحدة للعملة",
                                "Price in minor currency units"
                            )}

                            <input
                                name="price"
                                type="number"
                                min="1"
                                max={MAX_LISTING_PRICE_MINOR}
                                step="1"
                                required
                                defaultValue={editing.unit_price_minor ?? ""}
                            />
                        </label>

                        <p className="kh-seller-help">
                            {t(
                                "مثال للدينار الأردني: 2750 تعني 2.750 دينار.",
                                "JOD example: 2750 means 2.750 Jordanian dinars."
                            )}
                        </p>

                        <label className="kh-seller-checkbox">
                            <input
                                name="active"
                                type="checkbox"
                                defaultChecked={
                                    editing.is_active === undefined
                                        || editing.is_active === null
                                        || listingStatus(editing) === "active"
                                }
                            />

                            {t("العرض نشط", "Listing active")}
                        </label>
                    </fieldset>

                    <div className="kh-seller-help">
                        <CircleAlert size={18} />

                        {t(
                            "حفظ العرض لا يضمن ظهوره للعملاء. يخضع العرض لأهلية البائع والمخزون وقواعد المنصة.",
                            "Saving a listing does not guarantee customer visibility. Seller eligibility, stock and platform rules apply."
                        )}
                    </div>

                    <div className="onboarding-actions">
                        <button
                            className="account-primary"
                            type="submit"
                            disabled={save.isPending}
                        >
                            {save.isPending
                                ? t("جاري الحفظ...", "Saving...")
                                : t("حفظ العرض", "Save listing")}
                        </button>

                        <button
                            className="account-secondary"
                            type="button"
                            disabled={save.isPending}
                            onClick={() => {
                                setEditing(null);
                                setFormError("");
                                save.reset();
                            }}
                        >
                            {t("إلغاء", "Cancel")}
                        </button>
                    </div>
                </form>
            ) : (
                <>
                    <div className="kh-seller-stats">
                        {["all", "active", "inactive", "unlisted"].map(key => (
                            <button
                                key={key}
                                type="button"
                                className={
                                    `kh-seller-stat ${status === key ? "selected" : ""}`
                                }
                                aria-pressed={status === key}
                                onClick={() => setStatus(key)}
                            >
                                <span>{labels[key]}</span>
                                <strong>{counts[key]}</strong>
                            </button>
                        ))}
                    </div>

                    <p className="kh-seller-help">
                        {t(
                            "الأعداد والفلاتر تخص الصفحة الحالية من نتائج المخزون.",
                            "Counts and filters apply to the current inventory results page."
                        )}
                    </p>

                    <div className="kh-seller-search">
                        <Search size={19} />

                        <input
                            type="search"
                            value={search}
                            aria-label={t("البحث في العروض", "Search listings")}
                            placeholder={t(
                                "ابحث بالمنتج أو SKU أو المستودع...",
                                "Search product, SKU or warehouse..."
                            )}
                            onChange={event => setSearch(event.target.value)}
                        />
                    </div>

                    {inventory.isPending && (
                        <p role="status">
                            {t("جاري تحميل المخزون...", "Loading inventory...")}
                        </p>
                    )}

                    {inventory.isSuccess && visible.length === 0 && (
                        <div className="kh-seller-empty">
                            <Package size={38} />

                            <h3>
                                {items.length
                                    ? t("لا توجد نتائج مطابقة", "No matching results")
                                    : t("لا توجد أرصدة مؤهلة", "No eligible inventory")}
                            </h3>

                            {items.length > 0 && (
                                <button
                                    type="button"
                                    className="account-secondary"
                                    onClick={() => {
                                        setSearch("");
                                        setStatus("all");
                                    }}
                                >
                                    {t("مسح الفلاتر", "Clear filters")}
                                </button>
                            )}
                        </div>
                    )}

                    {inventory.isSuccess && visible.length > 0 && (
                        <div className="kh-seller-grid">
                            {visible.map(item => {
                                const currentStatus = listingStatus(item);

                                return (
                                    <article
                                        key={item.balance_id}
                                        className="kh-seller-card"
                                    >
                                        <header>
                                            <span className="kh-seller-product-icon">
                                                <Package size={23} />
                                            </span>

                                            <span
                                                className="kh-seller-status"
                                                data-status={currentStatus}
                                            >
                                                {labels[currentStatus]}
                                            </span>
                                        </header>

                                        <h3>
                                            {arabic ? item.name_ar : item.name_en}
                                        </h3>

                                        <div className="kh-seller-meta">
                                            <Tag size={16} />
                                            <bdi>{item.sku || "—"}</bdi>
                                        </div>

                                        <div className="kh-seller-meta">
                                            <Warehouse size={16} />
                                            <bdi>{item.warehouse_code || "—"}</bdi>
                                        </div>

                                        <div className="kh-seller-price">
                                            <span>
                                                {t("السعر بالوحدة الصغرى", "Price in minor units")}
                                            </span>

                                            <strong>
                                                <bdi>
                                                    {item.unit_price_minor ?? "—"}
                                                    {" "}
                                                    {item.currency ?? ""}
                                                </bdi>
                                            </strong>
                                        </div>

                                        <button
                                            className="account-secondary"
                                            type="button"
                                            onClick={() => startEditing(item)}
                                        >
                                            {item.public_id
                                                ? <Pencil size={17} />
                                                : <Plus size={17} />}

                                            {item.public_id
                                                ? t("تعديل العرض", "Edit listing")
                                                : t("إنشاء عرض", "Create listing")}
                                        </button>
                                    </article>
                                );
                            })}
                        </div>
                    )}

                    <Pagination
                        meta={inventory.data?.meta}
                        onChange={nextPage => {
                            setPage(nextPage);
                            setNotice("");
                        }}
                    />
                </>
            )}
        </section>
    );
}