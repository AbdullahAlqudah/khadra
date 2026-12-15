import { useState } from "react";
import { useTranslation } from "react-i18next";
import { useQuery } from "@tanstack/react-query";

import service from "../../services/supplierWorkspaceService";
import { normalizeApiError } from "../../utils/apiErrors";

export default function SupplierCatalogSelector({
    workspaceKey,
    value,
    onChange,
    disabled,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [search, setSearch] = useState("");
    const [term, setTerm] = useState("");

    const query = useQuery({
        queryKey: [
            "supplier-workspace",
            workspaceKey,
            "catalog",
            term,
        ],
        queryFn: () => service.catalog(workspaceKey, term),
        enabled: term.length >= 2,
        retry: false,
    });

    return (
        <div className="supplier-catalog-selector supplier-wide">
            <strong>
                {t("ربط بصنف الكتالوج", "Catalog mapping")}
            </strong>

            <p>
                {t(
                    "اختياري: اختر الصنف المطابق لمنتج التوريد.",
                    "Optional: select the matching catalog variant."
                )}
            </p>

            <div className="supplier-search">
                <input
                    aria-label={t("البحث في الكتالوج", "Search catalog")}
                    placeholder={t("اسم الصنف أو SKU", "Variant name or SKU")}
                    value={search}
                    disabled={disabled}
                    maxLength={100}
                    onChange={event => setSearch(event.target.value)}
                />

                <button
                    type="button"
                    className="account-secondary"
                    disabled={disabled || search.trim().length < 2}
                    onClick={() => setTerm(search.trim())}
                >
                    {t("بحث", "Search")}
                </button>
            </div>

            {value && (
                <div className="supplier-actions">
                    <span>
                        {t("الصنف المرتبط", "Linked variant")}: #{value}
                    </span>

                    <button
                        type="button"
                        className="account-secondary"
                        disabled={disabled}
                        onClick={() => onChange(null)}
                    >
                        {t("إلغاء الربط", "Remove mapping")}
                    </button>
                </div>
            )}

            {query.isFetching && (
                <p role="status">
                    {t("جاري البحث...", "Searching...")}
                </p>
            )}

            {query.isError && (
                <p role="alert">
                    {normalizeApiError(query.error).message}
                </p>
            )}

            {query.isSuccess && query.data.length === 0 && (
                <p>{t("لا توجد نتائج.", "No matching variants.")}</p>
            )}

            {(query.data ?? []).map(variant => (
                <button
                    key={variant.id}
                    type="button"
                    className="supplier-catalog-option"
                    disabled={disabled}
                    aria-pressed={String(value) === String(variant.id)}
                    onClick={() => onChange(variant.id)}
                >
                    <strong>
                        {ar
                            ? variant.name_ar
                            : variant.name_en || variant.name_ar}
                    </strong>
                    <small>{variant.sku}</small>
                </button>
            ))}
        </div>
    );
}