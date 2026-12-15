import ErpMonitoringWorkspace from "../../components/admin/ErpMonitoringWorkspace";
import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";

import FormError from "../../components/common/FormError";
import Pagination from "../../components/common/Pagination";
import adminBusinessService from "../../services/adminBusinessService";
import {
    canViewInventory,
    inventoryList,
    saveInventory,
} from "../../services/adminInventoryService";

import { useAuthStore } from "../../stores/authStore";
import { normalizeApiError } from "../../utils/apiErrors";

import "../../styles/account.css";
import "../../styles/onboarding.css";

const quantity = (value) => Number(value ?? 0) / 1000;

function Field({ label, children }) {
    return <label className="account-field">{label}{children}</label>;
}

function Records({ cacheKey, load, t, children }) {
    const [page, setPage] = useState(1);

    const query = useQuery({
        queryKey: [...cacheKey, page],
        queryFn: () => load(page),
    });

    if (query.isPending) {
        return <p role="status">{t("جارٍ التحميل...", "Loading...")}</p>;
    }

    if (query.isError) {
        return <FormError message={normalizeApiError(query.error).message} />;
    }

    return <>
        {children(query.data.items)}
        {query.data.meta && (
            <Pagination meta={query.data.meta} onChange={setPage} />
        )}
    </>;
}

function InventoryWorkspace({ organization, user, t }) {
    const client = useQueryClient();
    const [action, setAction] = useState("");
    const [selected, setSelected] = useState("");
    const [requestKey, setRequestKey] = useState("");
    const [saved, setSaved] = useState(false);

    const prefix = ["admin", "inventory", organization];

    const can = (permission) =>
        user.permissions.includes(permission);

    const mutation = useMutation({
        mutationFn: ({ resource, fields }) =>
            saveInventory(organization, resource, fields),

        async onSuccess() {
            await client.invalidateQueries({ queryKey: prefix });
            setSaved(true);
            setAction("");
        },
    });

    function start(type, balance = "") {
        mutation.reset();
        setSaved(false);
        setSelected(balance);
        setRequestKey(crypto.randomUUID());
        setAction(type);
    }

    function submit(event) {
        event.preventDefault();

        if (mutation.isPending) return;

        const fields = Object.fromEntries(
            new FormData(event.currentTarget)
        );

        let resource = action;

        if (action === "adjustment") {
            resource = `balances/${selected}/adjustments`;
            fields.delta_milli = Math.round(Number(fields.delta) * 1000);
            fields.request_key = requestKey;
            delete fields.delta;
        }

        if (action === "transfers") {
            fields.source_balance_id = Number(fields.source_balance_id);
            fields.destination_balance_id = Number(fields.destination_balance_id);
            fields.quantity_milli = Math.round(Number(fields.quantity) * 1000);
            fields.request_key = requestKey;
            delete fields.quantity;
        }

        mutation.mutate({ resource, fields });
    }

    const failure = mutation.error && normalizeApiError(mutation.error);

    return <div className="account-stack">
        <section className="account-panel account-stack">
            <h2>{t("إدارة المخزون", "Inventory management")}</h2>

            <div className="onboarding-actions">
                {can("warehouses.create") && (
                    <button className="account-secondary"
                        disabled={mutation.isPending}
                        onClick={() => start("warehouses")}>
                        {t("مستودع جديد", "New warehouse")}
                    </button>
                )}

                {can("inventory.create") && (
                    <button className="account-secondary"
                        disabled={mutation.isPending}
                        onClick={() => start("balances")}>
                        {t("رصيد جديد", "New balance")}
                    </button>
                )}

                {can("inventory.update") && (
                    <button className="account-secondary"
                        disabled={mutation.isPending}
                        onClick={() => start("transfers")}>
                        {t("نقل المخزون", "Transfer stock")}
                    </button>
                )}
            </div>

            {saved && <p role="status">
                {t("تم الحفظ بنجاح.", "Saved successfully.")}
            </p>}

            {action && <form className="account-form"
                key={action + selected}
                onSubmit={submit}>

                {action === "warehouses" && <>
                    <h3>{t("إنشاء مستودع", "Create warehouse")}</h3>

                    <Field label={t("الرمز", "Code")}>
                        <input name="code" required maxLength={50} />
                    </Field>

                    <Field label={t("الاسم بالعربية", "Arabic name")}>
                        <input name="name_ar" required maxLength={150} />
                    </Field>

                    <Field label={t("الاسم بالإنجليزية", "English name")}>
                        <input name="name_en" required maxLength={150} />
                    </Field>
                </>}

                {action === "balances" && <>
                    <h3>{t("إنشاء رصيد", "Create balance")}</h3>

                    <Field label={t("معرف المستودع", "Warehouse public ID")}>
                        <input name="warehouse_public_id" required maxLength={26} />
                    </Field>

                    <Field label={t("معرف المنتج الفرعي", "Variant public ID")}>
                        <input name="variant_public_id" required maxLength={26} />
                    </Field>
                </>}

                {action === "adjustment" && <>
                    <h3>{t("تعديل الرصيد", "Adjust stock")} #{selected}</h3>

                    <Field label={t("الكمية المضافة أو المخصومة", "Quantity change (+/-)")}>
                        <input type="number" name="delta" step="0.001" required />
                    </Field>

                    <Field label={t("السبب", "Reason")}>
                        <textarea name="reason" required maxLength={255} />
                    </Field>
                </>}

                {action === "transfers" && <>
                    <h3>{t("نقل المخزون", "Transfer stock")}</h3>

                    <Field label={t("رقم الرصيد المصدر", "Source balance ID")}>
                        <input type="number" name="source_balance_id"
                            defaultValue={selected} min="1" required />
                    </Field>

                    <Field label={t("رقم الرصيد المستهدف", "Destination balance ID")}>
                        <input type="number" name="destination_balance_id"
                            min="1" required />
                    </Field>

                    <Field label={t("الكمية", "Quantity")}>
                        <input type="number" name="quantity"
                            min="0.001" step="0.001" required />
                    </Field>
                </>}

                {failure && <FormError message={
                    Object.values(failure.errors ?? {}).flat()[0]
                    || failure.message
                } />}

                <div className="onboarding-actions">
                    <button className="account-primary"
                        type="submit" disabled={mutation.isPending}>
                        {mutation.isPending
                            ? t("جارٍ الحفظ...", "Saving...")
                            : t("حفظ", "Save")}
                    </button>

                    <button className="account-secondary"
                        type="button"
                        disabled={mutation.isPending}
                        onClick={() => setAction("")}>
                        {t("إلغاء", "Cancel")}
                    </button>
                </div>
            </form>}
        </section>

        <section className="account-panel account-stack">
            <h2>{t("أرصدة المخزون", "Stock balances")}</h2>

            <Records cacheKey={[...prefix, "balances"]}
                load={(page) => inventoryList(organization, "balances", page)}
                t={t}>
                {(items) => items.length ? (
                    <div style={{ overflowX: "auto" }}>
                        <table style={{ width: "100%", textAlign: "start" }}>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>{t("المستودع", "Warehouse")}</th>
                                    <th>{t("المنتج", "Product")}</th>
                                    <th>{t("المخزون", "On hand")}</th>
                                    <th>{t("المحجوز", "Reserved")}</th>
                                    <th>{t("المتاح", "Available")}</th>
                                    <th>{t("الإجراءات", "Actions")}</th>
                                </tr>
                            </thead>

                            <tbody>
                                {items.map((item) => (
                                    <tr key={item.id}>
                                        <td>{item.id}</td>
                                        <td>{item.warehouse_name_en
                                            ?? item.warehouse?.name_en
                                            ?? item.warehouse_id}</td>
                                        <td>{item.sku
                                            ?? item.variant?.sku
                                            ?? item.inventory_item_id}</td>
                                        <td>{quantity(item.on_hand_milli)}</td>
                                        <td>{quantity(item.reserved_milli)}</td>
                                        <td>{quantity(item.on_hand_milli)
                                            - quantity(item.reserved_milli)}</td>
                                        <td>
                                            {can("inventory.update") && <>
                                                <button className="account-secondary"
                                                    disabled={mutation.isPending}
                                                    onClick={() => start("adjustment", item.id)}>
                                                    {t("تعديل", "Adjust")}
                                                </button>

                                                <button className="account-secondary"
                                                    disabled={mutation.isPending}
                                                    onClick={() => start("transfers", item.id)}>
                                                    {t("نقل", "Transfer")}
                                                </button>
                                            </>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : <p>{t("لا توجد أرصدة.", "No balances.")}</p>}
            </Records>
        </section>

        <section className="account-panel account-stack">
            <h2>{t("سجل عمليات النقل", "Transfer history")}</h2>

            <Records cacheKey={[...prefix, "transfers"]}
                load={(page) => inventoryList(organization, "transfers", page)}
                t={t}>
                {(items) => items.length ? (
                    <ul className="account-stack">
                        {items.map((item) => (
                            <li key={item.public_id} className="account-panel">
                                <strong>{item.public_id}</strong>
                                <p>
                                    {t("من", "From")} #{item.source_balance_id}
                                    {" → "}
                                    {t("إلى", "To")} #{item.destination_balance_id}
                                </p>
                                <p>{t("الكمية", "Quantity")}: {quantity(item.quantity_milli)}</p>
                                <small>{item.created_at}</small>
                            </li>
                        ))}
                    </ul>
                ) : <p>{t("لا توجد عمليات نقل.", "No transfers.")}</p>}
            </Records>
        </section>
    </div>;
}

export default function AdminInventoryPage() {
    const { i18n } = useTranslation();
    const t = (ar, en) => i18n.language.startsWith("ar") ? ar : en;

    const user = useAuthStore((state) => state.user);
    const [organization, setOrganization] = useState("");

    if (!canViewInventory(user)) {
        return <Navigate to="/forbidden" replace />;
    }

    return <div className="account-stack">
        <section className="account-panel account-stack">
            <h1>{t("المستودعات والمخزون", "Warehouses & Inventory")}</h1>

            <Records cacheKey={["admin", "inventory-organizations"]}
                load={(page) => adminBusinessService.organizations({ page })}
                t={t}>
                {(items) => (
                    <Field label={t("المؤسسة", "Organization")}>
                        <select value={organization}
                            onChange={(event) => setOrganization(event.target.value)}>
                            <option value="">{t("اختر المؤسسة", "Select organization")}</option>
                            {items.map((item) => (
                                <option key={item.public_id} value={item.public_id}>
                                    {item.commercial_name || item.legal_name}
                                </option>
                            ))}
                        </select>
                    </Field>
                )}
            </Records>
        </section>

        {user?.roles?.includes("super_admin") && (
            <ErpMonitoringWorkspace
                key={user.public_id || user.id}
                user={user}
            />
        )}

        {organization && <InventoryWorkspace
            key={organization}
            organization={organization}
            user={user}
            t={t}
        />}
    </div>;
}