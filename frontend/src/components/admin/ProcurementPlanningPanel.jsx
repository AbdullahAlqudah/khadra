import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Pagination from "../common/Pagination";
import FormError from "../common/FormError";
import { procurementService } from "../../services/procurementService";
import { normalizeApiError } from "../../utils/apiErrors";
import { decimalToMinor, minorToDecimal } from "../../utils/paymentMoney";

function quantity(value) {
    return minorToDecimal(String(value ?? ""), 3) ?? "—";
}

function parseQuantity(value) {
    const text = value.trim();

    if (/^0+(?:\.0{1,3})?$/.test(text)) return 0;

    const parsed = decimalToMinor(text, 3);

    return parsed === null ? null : Number(parsed);
}

function ErrorMessage({ error }) {
    if (!error) return null;
    const normalized = normalizeApiError(error);
    return <FormError message={
        Object.values(normalized.errors).flat()[0] || normalized.message
    } />;
}

function percent(numerator, denominator) {
    return Number(denominator) > 0
        ? `${(Number(numerator) / Number(denominator) * 100).toFixed(1)}%`
        : "—";
}

export default function ProcurementPlanningPanel({
    organization,
    canPlan,
    canManagePolicies = false,
    ar,
    onDraft,
}) {
    const t = (a, e) => ar ? a : e;

    const [mode, setMode] = useState("");
    const [search, setSearch] = useState("");
    const [term, setTerm] = useState("");
    const [warehouse, setWarehouse] = useState(null);
    const [variant, setVariant] = useState(null);
    const [trigger, setTrigger] = useState("");
    const [target, setTarget] = useState("");
    const [plan, setPlan] = useState(null);
    const [message, setMessage] = useState("");
    const [days, setDays] = useState(90);
    const [page, setPage] = useState(1);

    const client = useQueryClient();
    const [selectedPolicy, setSelectedPolicy] = useState(null);
    const [policyPage, setPolicyPage] = useState(1);

    const policyKey = ["procurement", organization, "reorder-policies"];

    const policies = useQuery({
        queryKey: [...policyKey, policyPage],
        queryFn: () => procurementService.read(
            organization, "reorder-policies", { page: policyPage }
        ),
        enabled: canPlan && mode === "replenishment",
        retry: false,
    });

    const savePolicy = useMutation({
        mutationFn: fields => procurementService.write(
            organization, "reorder-policies", fields
        ),
        onSuccess: row => {
            client.invalidateQueries({ queryKey: policyKey });
            loadPolicy(row);
            setMessage(t("تم حفظ السياسة.", "Reorder policy saved."));
        },
    });

    const options = useQuery({
        queryKey: ["procurement-planning-options", organization, term],
        queryFn: () => procurementService.read(
            organization, "options", { search: term }
        ),
        enabled: canPlan && mode === "replenishment",
    });

    const performance = useQuery({
        queryKey: ["procurement", organization, "supplier-performance", days, page],
        queryFn: () => procurementService.read(
            organization, "supplier-performance", { days, page }
        ),
        enabled: mode === "performance",
        retry: false,
    });

    const preview = useMutation({
        mutationFn: fields => procurementService.read(
            organization, "replenishment-plan", fields
        ),
        onSuccess: (data, fields) => setPlan({ data, fields }),
    });

    const create = useMutation({
        mutationFn: fields => procurementService.write(
            organization, "replenishment-drafts", fields
        ),
        onSuccess: result => {
            setPlan(null);
            onDraft(result.request.public_id);
        },
    });

    const busy = preview.isPending || create.isPending || savePolicy.isPending;

    const reasons = {
        inventory_inconsistent: t(
            "يجب تسوية المخزون أولاً.",
            "Stock requires reconciliation first."
        ),
        open_purchase_requests: t(
            "راجع طلبات الشراء المفتوحة قبل إنشاء طلب جديد.",
            "Review existing purchase requests before creating another."
        ),
        draft_purchase_orders: t(
            "توجد أوامر شراء مسودة لهذا المستودع.",
            "Draft purchase orders already exist for this warehouse."
        ),
        sufficient_stock: t(
            "المخزون المتوقع لا يحتاج إعادة طلب.",
            "Projected stock does not require replenishment."
        ),
        replenishment_required: t(
            "يمكن إنشاء مسودة طلب شراء للمراجعة.",
            "A purchase request draft can be created for review."
        ),
    };

    function resetPlan() {
        setPlan(null);
        setMessage("");
        preview.reset();
        create.reset();
    }

    function visible(items, selected) {
        const list = items ?? [];

        return selected && !list.some(item => item.id === selected.id)
            ? [selected, ...list]
            : list;
    }

    function loadPolicy(row) {
        setWarehouse({
            id: row.warehouse_id,
            code: row.warehouse_code,
            name_ar: row.warehouse_name_ar,
            name_en: row.warehouse_name_en,
        });

        setVariant({
            id: row.product_variant_id,
            sku: row.sku,
            name_ar: row.variant_name_ar,
            name_en: row.variant_name_en,
            unit: row.unit,
        });

        setTrigger(quantity(row.trigger_milli));
        setTarget(quantity(row.target_milli));
        setSelectedPolicy(row);
        resetPlan();
    }

    function saveCurrentPolicy(active) {
        if (!canManagePolicies || busy) return;

        const minimum = parseQuantity(trigger);
        const desired = parseQuantity(target);

        if (
            !warehouse || !variant ||
            !Number.isSafeInteger(minimum) ||
            !Number.isSafeInteger(desired) ||
            minimum < 0 || desired <= minimum ||
            desired > 1000000000
        ) {
            setMessage(t("أدخل بيانات وكميات صحيحة.", "Enter valid policy quantities."));
            return;
        }

        resetPlan();

        savePolicy.mutate({
            warehouse_id: warehouse.id,
            product_variant_id: variant.id,
            trigger_milli: minimum,
            target_milli: desired,
            expected_version: selectedPolicy?.version ?? null,
            is_active: active,
        });
    }

    function submit(event) {
        event.preventDefault();

        if (!canPlan || busy) return;

        const minimum = parseQuantity(trigger);
        const desired = parseQuantity(target);

        resetPlan();

        if (
            !warehouse || !variant
            || !Number.isSafeInteger(minimum)
            || !Number.isSafeInteger(desired)
            || minimum < 0 || desired <= minimum
            || desired > 1000000000
        ) {
            setMessage(t(
                "حدد المستودع والصنف وكميات صحيحة، والهدف أكبر من حد إعادة الطلب.",
                "Select a warehouse, variant and valid quantities; target must exceed the reorder trigger."
            ));
            return;
        }

        if (selectedPolicy && (
            !Number(selectedPolicy.is_active) ||
            minimum !== Number(selectedPolicy.trigger_milli) ||
            desired !== Number(selectedPolicy.target_milli)
        )) {
            setMessage(t(
                "احفظ السياسة المعدلة فعالة، أو اختر التخطيط اليدوي.",
                "Save the updated active policy or switch to manual planning."
            ));
            return;
        }

        preview.mutate({
            warehouse_id: warehouse.id,
            product_variant_id: variant.id,
            trigger_milli: minimum,
            target_milli: desired,
            ...(selectedPolicy ? {
                policy_public_id: selectedPolicy.public_id,
                policy_version: selectedPolicy.version,
            } : {}),
        });
    }

    const warehouses = visible(options.data?.warehouses, warehouse);
    const variants = visible(options.data?.variants, variant);

    const details = plan?.data;

    return (
        <section className="account-panel account-stack" dir={ar ? "rtl" : "ltr"}>
            <h3>{t("تخطيط المشتريات", "Procurement planning")}</h3>

            <div className="onboarding-actions">
                {canPlan && (
                    <button type="button" className="account-secondary"
                        disabled={busy}
                        aria-pressed={mode === "replenishment"}
                        onClick={() => setMode(
                            mode === "replenishment" ? "" : "replenishment"
                        )}>
                        {t("إعادة تزويد المخزون", "Plan replenishment")}
                    </button>
                )}

                <button type="button" className="account-secondary"
                    disabled={busy}
                    aria-pressed={mode === "performance"}
                    onClick={() => setMode(
                        mode === "performance" ? "" : "performance"
                    )}>
                    {t("أداء الموردين", "Supplier performance")}
                </button>
            </div>

            {mode === "replenishment" && canPlan && (
                <div className="account-stack">
                    <section className="account-panel account-stack">
                        <h4>{t("سياسات إعادة الطلب", "Saved reorder policies")}</h4>

                        {policies.isLoading && (
                            <p role="status">{t("جار التحميل", "Loading")}</p>
                        )}

                        {policies.isSuccess && !policies.data?.data?.length && (
                            <p>{t("لا توجد سياسات محفوظة.", "No saved policies.")}</p>
                        )}

                        {(policies.data?.data ?? []).map(row => (
                            <article key={row.public_id} className="account-panel account-stack">
                                <strong>
                                    {ar ? row.warehouse_name_ar : row.warehouse_name_en}
                                    {" · "}
                                    {ar ? row.variant_name_ar : row.variant_name_en}
                                </strong>

                                <span>
                                    {quantity(row.trigger_milli)} / {quantity(row.target_milli)} {row.unit}
                                    {" · "}
                                    {Number(row.is_active)
                                        ? t("فعالة", "Active")
                                        : t("معطلة", "Inactive")}
                                </span>

                                <button type="button" className="account-secondary"
                                    disabled={busy} onClick={() => loadPolicy(row)}>
                                    {t("تحميل السياسة", "Load policy")}
                                </button>
                            </article>
                        ))}

                        {!!policies.data?.last_page && (
                            <Pagination meta={policies.data} onChange={setPolicyPage} disabled={busy} />
                        )}

                        {selectedPolicy && (
                            <button type="button" className="account-secondary"
                                disabled={busy} onClick={() => {
                                    setSelectedPolicy(null);
                                    resetPlan();
                                }}>
                                {t("التخطيط اليدوي بدون سياسة", "Manual planning without policy")}
                            </button>
                        )}
                    </section>
                    <label className="account-field">
                        {t("بحث في الأصناف والمستودعات", "Search variants and warehouses")}
                        <input value={search} disabled={busy}
                            onChange={event => setSearch(event.target.value)}
                            maxLength={100} />
                    </label>

                    <button type="button" className="account-secondary"
                        disabled={busy}
                        onClick={() => setTerm(search.trim())}>
                        {t("بحث", "Search")}
                    </button>

                    <ErrorMessage error={options.error || policies.error || savePolicy.error || preview.error || create.error} />

                    {message && <p role="alert">{message}</p>}

                    <form className="account-form" onSubmit={submit}>
                        <label className="account-field">
                            {t("المستودع", "Warehouse")}
                            <select required disabled={busy}
                                value={warehouse?.id ?? ""}
                                onChange={event => {
                                    setSelectedPolicy(null);
                                    setWarehouse(warehouses.find(
                                        item => String(item.id) === event.target.value
                                    ) ?? null);
                                    resetPlan();
                                }}>
                                <option value="">{t("اختر", "Select")}</option>
                                {warehouses.map(item => (
                                    <option key={item.id} value={item.id}>
                                        {ar ? item.name_ar : item.name_en} · {item.code}
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label className="account-field">
                            {t("الصنف", "Variant")}
                            <select required disabled={busy}
                                value={variant?.id ?? ""}
                                onChange={event => {
                                    setSelectedPolicy(null);
                                    setVariant(variants.find(
                                        item => String(item.id) === event.target.value
                                    ) ?? null);
                                    resetPlan();
                                }}>
                                <option value="">{t("اختر", "Select")}</option>
                                {variants.map(item => (
                                    <option key={item.id} value={item.id}>
                                        {ar ? item.name_ar : item.name_en} · {item.sku}
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label className="account-field">
                            {t("حد إعادة الطلب", "Reorder trigger")}
                            <input type="text" inputMode="decimal"
                                required disabled={busy}
                                value={trigger}
                                onChange={event => {
                                    setTrigger(event.target.value);
                                    resetPlan();
                                }} />
                        </label>

                        <label className="account-field">
                            {t("المخزون المستهدف", "Target stock")}
                            <input type="text" inputMode="decimal"
                                required disabled={busy}
                                value={target}
                                onChange={event => {
                                    setTarget(event.target.value);
                                    resetPlan();
                                }} />
                        </label>

                        {canManagePolicies && (
                            <div className="onboarding-actions">
                                <button type="button" className="account-secondary"
                                    disabled={busy} onClick={() => saveCurrentPolicy(true)}>
                                    {t("حفظ وتفعيل السياسة", "Save active policy")}
                                </button>

                                {selectedPolicy && Number(selectedPolicy.is_active) === 1 && (
                                    <button type="button" className="account-secondary"
                                        disabled={busy} onClick={() => saveCurrentPolicy(false)}>
                                        {t("تعطيل السياسة", "Deactivate policy")}
                                    </button>
                                )}
                            </div>
                        )}
                        <button type="submit" className="account-primary" disabled={busy}>
                            {t("احسب الاحتياج", "Calculate requirement")}
                        </button>
                    </form>

                    {details && (
                        <section className="account-panel account-stack">
                            <h4>{t("نتيجة التخطيط", "Replenishment result")}</h4>

                            {[
                                [t("المخزون الصالح المتاح", "Eligible available stock"), details.stock.eligible_milli],
                                [t("المخزون المنتهي", "Expired stock"), details.stock.expired_milli],
                                [t("الكميات المتوقعة من أوامر صادرة", "Expected incoming stock"), details.incoming_milli],
                                [t("أوامر شراء مسودة", "Draft purchase orders"), details.draft_orders_milli],
                                [t("طلبات شراء غير مخصصة بالمؤسسة", "Unallocated requests in organization"), details.open_requests_milli],
                                [t("المخزون المتوقع", "Projected stock"), details.projected_milli],
                                [t("الكمية المقترحة", "Recommended quantity"), details.recommended_milli],
                            ].map(([label, value]) => (
                                <p key={label}>
                                    {label}: <strong><bdi>{quantity(value)} {details.variant.unit}</bdi></strong>
                                </p>
                            ))}

                            <p role="status">{reasons[details.reason]}</p>

                            {details.can_create_draft && (
                                <button type="button" className="account-primary"
                                    disabled={busy}
                                    onClick={() => create.mutate({
                                        ...plan.fields,
                                        expected_quantity_milli: details.recommended_milli,
                                    })}>
                                    {t("إنشاء مسودة طلب شراء", "Create purchase request draft")}
                                </button>
                            )}
                        </section>
                    )}
                </div>
            )}

            {mode === "performance" && (
                <div className="account-stack">
                    <label className="account-field">
                        {t("الفترة", "Period")}
                        <select value={days} onChange={event => {
                            setDays(Number(event.target.value));
                            setPage(1);
                        }}>
                            {[30, 90, 365].map(value => (
                                <option key={value} value={value}>
                                    {value} {t("يوم", "days")}
                                </option>
                            ))}
                        </select>
                    </label>

                    {performance.isPending && (
                        <p role="status">{t("جارٍ التحميل", "Loading")}</p>
                    )}

                    <ErrorMessage error={performance.error} />

                    {performance.isSuccess && !performance.data?.data?.length && (
                        <p>{t("لا توجد أوامر صادرة بالفترة.", "No issued orders in this period.")}</p>
                    )}

                    {performance.data?.data?.map(item => (
                        <article className="account-panel account-stack"
                            key={item.supplier_profile_id}>
                            <h4>{item.supplier_name}</h4>

                            <p>{t("الأوامر الصادرة", "Issued orders")}: {item.issued_orders}</p>
                            <p>{t("الأوامر المستلمة", "Completed orders")}: {item.completed_orders}</p>
                            <p>{t("الأوامر المرفوضة من المورد", "Declined orders")}: {item.declined_orders}</p>
                            <p>{t("الأوامر الملغاة", "Cancelled orders")}: {item.cancelled_orders}</p>
                            <p>{t("الأوامر المتأخرة المفتوحة", "Overdue open orders")}: {item.overdue_orders}</p>

                            <p>
                                {t("التسليم في الموعد", "On-time completion")}:{" "}
                                {percent(item.on_time_orders, item.dated_completed_orders)}
                                {" "}({item.on_time_orders}/{item.dated_completed_orders})
                            </p>

                            <p>
                                {t("بنود الاستلام التي تضمنت رفضاً", "Receipt lines with rejected goods")}:{" "}
                                {percent(item.rejected_lines, item.receipt_lines)}
                                {" "}({item.rejected_lines}/{item.receipt_lines})
                            </p>
                        </article>
                    ))}

                    <Pagination meta={performance.data} onChange={setPage} />
                </div>
            )}
        </section>
    );
}
