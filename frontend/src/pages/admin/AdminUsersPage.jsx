import { useState } from "react";
import { useTranslation } from "react-i18next";
import {
    useQuery,
    useQueryClient,
} from "@tanstack/react-query";

import {
    Users,
    Search,
    Eye,
    LoaderCircle,
    RefreshCw,
} from "lucide-react";

import adminIdentityService from "../../services/adminIdentityService";
import { useAuthStore } from "../../stores/authStore";
import { normalizeApiError } from "../../utils/apiErrors";
import Pagination from "../../components/common/Pagination";

import "../../styles/admin-management.css";

export default function AdminUsersPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const queryClient = useQueryClient();
    const actor = useAuthStore((state) => state.user);

    const roles = (actor?.roles || []).map(
        (role) => typeof role === "string" ? role : role.name
    );

    const superAdmin = roles.includes("super_admin");

    const permissions = (actor?.permissions || []).map(
        (permission) =>
            typeof permission === "string"
                ? permission
                : permission.name
    );

    const canUpdate =
        superAdmin || permissions.includes("users.update");

    const [search, setSearch] = useState("");
    const [appliedSearch, setAppliedSearch] = useState("");
    const [status, setStatus] = useState("");
    const [role, setRole] = useState("");
    const [page, setPage] = useState(1);

    const [selected, setSelected] = useState(null);
    const [confirmation, setConfirmation] = useState(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);
    const [success, setSuccess] = useState(null);

    const usersQuery = useQuery({
        queryKey: [
            "admin",
            "users",
            page,
            appliedSearch,
            status,
            role,
        ],
        queryFn: () => adminIdentityService.users({
            page,
            search: appliedSearch || undefined,
            status: status || undefined,
            role: role || undefined,
        }),
        retry: false,
    });

    const detailQuery = useQuery({
        queryKey: ["admin", "user", selected],
        queryFn: () => adminIdentityService.user(selected),
        enabled: Boolean(selected),
        retry: false,
    });

    const statusLabels = {
        active: t("فعال", "Active"),
        pending: t("قيد التفعيل", "Pending"),
        suspended: t("معلق", "Suspended"),
    };

    const roleOptions = [
        "super_admin",
        "admin",
        "customer",
        "partner",
        "employee",
        "department_manager",
        "supervisor",
        "agricultural_expert",
        "accountant",
        "quality_inspector",
        "support_agent",
    ];

    function canManage(user) {
        return canUpdate
            && user.public_id !== actor?.id
            && user.public_id !== actor?.public_id
            && !user.roles.includes("super_admin")
            && (
                superAdmin
                || !user.roles.includes("admin")
            );
    }

    async function execute() {
        if (!confirmation || busy) return;

        setBusy(true);
        setError(null);
        setSuccess(null);

        try {
            if (confirmation.type === "status") {
                await adminIdentityService.updateStatus(
                    confirmation.user.public_id,
                    confirmation.value
                );
            } else {
                await adminIdentityService.assignAdmin(
                    confirmation.user.public_id,
                    confirmation.value
                );
            }

            setConfirmation(null);

            setSuccess(
                t("تم تحديث الحساب بنجاح.", "Account updated successfully.")
            );

            await Promise.all([
                queryClient.invalidateQueries({
                    queryKey: ["admin", "users"],
                }),
                queryClient.invalidateQueries({
                    queryKey: ["admin", "user"],
                }),
                queryClient.invalidateQueries({
                    queryKey: ["admin", "dashboard"],
                }),
                queryClient.invalidateQueries({
                    queryKey: ["admin", "roles"],
                }),
            ]);
        } catch (failure) {
            setError(normalizeApiError(failure).message);
        } finally {
            setBusy(false);
        }
    }

    const users = usersQuery.data?.items || [];
    const detail = detailQuery.data;

    return (
        <section className="admin-management">
            <header className="management-header">
                <div>
                    <h1>
                        <Users size={27} />
                        {t("إدارة المستخدمين", "Users Management")}
                    </h1>

                    <p>
                        {t(
                            "إدارة حسابات المستخدمين وحالاتها وصلاحياتها.",
                            "Manage user accounts, statuses and access."
                        )}
                    </p>
                </div>

                <button
                    className="management-button"
                    onClick={() => usersQuery.refetch()}
                    disabled={usersQuery.isFetching}
                >
                    <RefreshCw size={17} />
                    {t("تحديث", "Refresh")}
                </button>
            </header>

            {error && (
                <div className="management-error" role="alert">
                    {error}
                </div>
            )}

            {success && (
                <div className="management-success" role="status">
                    {success}
                </div>
            )}

            <form
                className="management-filters"
                onSubmit={(event) => {
                    event.preventDefault();
                    setAppliedSearch(search.trim());
                    setPage(1);
                }}
            >
                <input
                    value={search}
                    maxLength={150}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder={t("البحث بالاسم أو البريد", "Search name or email")}
                    aria-label={t("البحث", "Search")}
                />

                <select
                    value={status}
                    aria-label={t("الحالة", "Status")}
                    onChange={(event) => {
                        setStatus(event.target.value);
                        setPage(1);
                    }}
                >
                    <option value="">
                        {t("جميع الحالات", "All statuses")}
                    </option>

                    {Object.entries(statusLabels).map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </select>

                <select
                    value={role}
                    aria-label={t("الدور", "Role")}
                    onChange={(event) => {
                        setRole(event.target.value);
                        setPage(1);
                    }}
                >
                    <option value="">
                        {t("جميع الأدوار", "All roles")}
                    </option>

                    {roleOptions.map((item) => (
                        <option key={item} value={item}>
                            {item}
                        </option>
                    ))}
                </select>

                <button className="management-button" type="submit">
                    <Search size={17} />
                    {t("بحث", "Search")}
                </button>
            </form>

            <div className="management-panel">
                {usersQuery.isPending ? (
                    <div className="management-loading">
                        <LoaderCircle className="animate-spin" />
                    </div>
                ) : usersQuery.isError ? (
                    <div className="management-error">
                        {normalizeApiError(usersQuery.error).message}
                    </div>
                ) : (
                    <>
                        <div className="management-table-wrapper">
                            <table className="management-table">
                                <thead>
                                    <tr>
                                        <th>{t("المستخدم", "User")}</th>
                                        <th>{t("الأدوار", "Roles")}</th>
                                        <th>{t("الحالة", "Status")}</th>
                                        <th>{t("البريد موثق", "Email verified")}</th>
                                        <th>{t("الإجراءات", "Actions")}</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    {users.map((user) => (
                                        <tr key={user.public_id}>
                                            <td>
                                                <strong>{user.name}</strong>
                                                <small>{user.email}</small>
                                            </td>

                                            <td>
                                                <div className="management-tags">
                                                    {user.roles.map((item) => (
                                                        <span key={item}>{item}</span>
                                                    ))}
                                                </div>
                                            </td>

                                            <td>
                                                <span className={`management-status ${user.status}`}>
                                                    {statusLabels[user.status] || user.status}
                                                </span>
                                            </td>

                                            <td>
                                                {user.email_verified
                                                    ? t("نعم", "Yes")
                                                    : t("لا", "No")}
                                            </td>

                                            <td>
                                                <div className="management-actions">
                                                    <button
                                                        className="management-secondary"
                                                        onClick={() => setSelected(user.public_id)}
                                                    >
                                                        <Eye size={16} />
                                                        {t("عرض", "View")}
                                                    </button>

                                                    {canManage(user) && (
                                                        <>
                                                            <button
                                                                className={
                                                                    user.status === "active"
                                                                        ? "management-danger"
                                                                        : "management-secondary"
                                                                }
                                                                disabled={
                                                                    busy
                                                                    || !["active", "pending", "suspended"].includes(user.status)
                                                                    || (
                                                                        user.status !== "active"
                                                                        && !user.email_verified
                                                                    )
                                                                }
                                                                onClick={() => setConfirmation({
                                                                    type: "status",
                                                                    user,
                                                                    value: user.status === "active"
                                                                        ? "suspended"
                                                                        : "active",
                                                                })}
                                                            >
                                                                {user.status === "active"
                                                                    ? t("تعليق", "Suspend")
                                                                    : t("تفعيل", "Activate")}
                                                            </button>

                                                            {superAdmin && (
                                                                <button
                                                                    className="management-secondary"
                                                                    disabled={
                                                                        busy
                                                                        || (
                                                                            !user.roles.includes("admin")
                                                                            && (
                                                                                user.status !== "active"
                                                                                || !user.email_verified
                                                                            )
                                                                        )
                                                                    }
                                                                    onClick={() => setConfirmation({
                                                                        type: "role",
                                                                        user,
                                                                        value: !user.roles.includes("admin"),
                                                                    })}
                                                                >
                                                                    {user.roles.includes("admin")
                                                                        ? t("إزالة الإدارة", "Remove admin")
                                                                        : t("تعيين مدير", "Assign admin")}
                                                                </button>
                                                            )}
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}

                                    {users.length === 0 && (
                                        <tr>
                                            <td colSpan={5}>
                                                {t("لا توجد نتائج.", "No results found.")}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        <Pagination
                            meta={usersQuery.data?.meta}
                            onChange={setPage}
                            disabled={usersQuery.isFetching}
                        />
                    </>
                )}
            </div>

            {selected && (
                <div className="management-panel">
                    <div className="management-header">
                        <h2>{t("تفاصيل المستخدم", "User details")}</h2>

                        <button
                            className="management-secondary"
                            onClick={() => setSelected(null)}
                        >
                            {t("إغلاق", "Close")}
                        </button>
                    </div>

                    {detailQuery.isPending && (
                        <LoaderCircle className="animate-spin" />
                    )}

                    {detailQuery.isError && (
                        <div className="management-error">
                            {normalizeApiError(detailQuery.error).message}
                        </div>
                    )}

                    {detail && (
                        <dl className="management-details">
                            {Object.entries(detail).map(([key, value]) => (
                                <div key={key}>
                                    <dt>{key.replaceAll("_", " ")}</dt>
                                    <dd>
                                        {Array.isArray(value)
                                            ? value.join(", ")
                                            : String(value ?? "—")}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    )}
                </div>
            )}

            {confirmation && (
                <div className="management-confirmation" role="dialog">
                    <h3>{t("تأكيد العملية", "Confirm action")}</h3>

                    <p>
                        {confirmation.user.name}
                        {" — "}
                        {confirmation.type === "status"
                            ? statusLabels[confirmation.value]
                            : confirmation.value
                                ? t("تعيين مدير", "Assign admin")
                                : t("إزالة الإدارة", "Remove admin")}
                    </p>

                    <p>
                        {t(
                            "سيتم إبطال جلسات الدخول الحالية للمستخدم.",
                            "The user's existing sessions will be invalidated."
                        )}
                    </p>

                    <div className="management-actions">
                        <button
                            className="management-button"
                            disabled={busy}
                            onClick={execute}
                        >
                            {t("تأكيد", "Confirm")}
                        </button>

                        <button
                            className="management-secondary"
                            disabled={busy}
                            onClick={() => setConfirmation(null)}
                        >
                            {t("إلغاء", "Cancel")}
                        </button>
                    </div>
                </div>
            )}
        </section>
    );
}