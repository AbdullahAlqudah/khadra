import { useState } from "react";
import { useTranslation } from "react-i18next";
import {
    useQuery,
    useQueryClient,
} from "@tanstack/react-query";

import {
    ShieldCheck,
    Save,
    LockKeyhole,
    LoaderCircle,
} from "lucide-react";

import adminIdentityService from "../../services/adminIdentityService";
import { useAuthStore } from "../../stores/authStore";
import { normalizeApiError } from "../../utils/apiErrors";

import "../../styles/admin-management.css";

const REQUIRED = [
    "dashboard.admin",
    "profile.view",
    "profile.update",
    "account.manage_security",
];

function restricted(permission) {
    if (REQUIRED.includes(permission)) return true;

    if (permission.startsWith("dashboard.")) return true;

    const allowed = [
        "users.view",
        "users.update",
        "roles.view",
        "permissions.view",
    ];

    return [
        "roles.",
        "permissions.",
        "users.",
        "settings.",
        "approvals.",
    ].some((prefix) => permission.startsWith(prefix))
        && !allowed.includes(permission);
}

export default function AdminRolesPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const queryClient = useQueryClient();
    const user = useAuthStore((state) => state.user);

    const superAdmin = (user?.roles || []).some(
        (role) => (
            typeof role === "string" ? role : role.name
        ) === "super_admin"
    );

    const [selected, setSelected] = useState(null);
    const [draft, setDraft] = useState([]);
    const [editing, setEditing] = useState(false);
    const [search, setSearch] = useState("");
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);
    const [success, setSuccess] = useState(null);

    const rolesQuery = useQuery({
        queryKey: ["admin", "roles"],
        queryFn: adminIdentityService.roles,
        retry: false,
    });

    const permissionsQuery = useQuery({
        queryKey: ["admin", "permissions"],
        queryFn: adminIdentityService.permissions,
        enabled: superAdmin,
        retry: false,
    });

    const roles = rolesQuery.data || [];

    const role = roles.find((item) => item.name === selected);

    const permissions = editing
        ? permissionsQuery.data || []
        : role?.permissions || [];

    const grouped = permissions
        .filter((item) =>
            item.toLowerCase().includes(search.toLowerCase())
        )
        .reduce((groups, permission) => {
            const module = permission.split(".")[0];

            groups[module] ??= [];
            groups[module].push(permission);

            return groups;
        }, {});

    function selectRole(item) {
        setSelected(item.name);
        setDraft([...item.permissions]);
        setEditing(false);
        setError(null);
        setSuccess(null);
        setSearch("");
    }

    function toggle(permission) {
        if (!editing || restricted(permission)) return;

        setDraft((previous) =>
            previous.includes(permission)
                ? previous.filter((item) => item !== permission)
                : [...previous, permission]
        );
    }

    async function save() {
        if (busy || !superAdmin || selected !== "admin") return;

        if (!window.confirm(
            t(
                "هل تريد حفظ الصلاحيات وإبطال جلسات المديرين؟",
                "Save permissions and invalidate administrator sessions?"
            )
        )) return;

        setBusy(true);
        setError(null);
        setSuccess(null);

        try {
            const result = await adminIdentityService.updatePermissions(
                selected,
                draft
            );

            setDraft(result.permissions);
            setEditing(false);

            setSuccess(t(
                "تم تحديث الصلاحيات.",
                "Permissions updated successfully."
            ));

            await queryClient.invalidateQueries({
                queryKey: ["admin", "roles"],
            });
        } catch (failure) {
            setError(normalizeApiError(failure).message);
        } finally {
            setBusy(false);
        }
    }

    return (
        <section className="admin-management">
            <header className="management-header">
                <div>
                    <h1>
                        <ShieldCheck size={27} />
                        {t("الأدوار والصلاحيات", "Roles & Permissions")}
                    </h1>

                    <p>
                        {t(
                            "إدارة الصلاحيات الإدارية واستعراض أدوار النظام.",
                            "Manage administrative permissions and inspect system roles."
                        )}
                    </p>
                </div>
            </header>

            {error && (
                <div className="management-error">{error}</div>
            )}

            {success && (
                <div className="management-success">{success}</div>
            )}

            {rolesQuery.isPending && (
                <LoaderCircle className="animate-spin" />
            )}

            {rolesQuery.isError && (
                <div className="management-error">
                    {normalizeApiError(rolesQuery.error).message}
                </div>
            )}

            <div className="management-role-grid">
                {roles.map((item) => (
                    <button
                        key={item.name}
                        className={`management-role-card ${
                            selected === item.name ? "selected" : ""
                        }`}
                        disabled={busy}
                        onClick={() => selectRole(item)}
                    >
                        <ShieldCheck size={23} />

                        <strong>{item.name}</strong>

                        <small>
                            {item.users_count} {t("مستخدم", "users")}
                        </small>

                        <small>
                            {item.permissions.length} {t("صلاحية", "permissions")}
                        </small>
                    </button>
                ))}
            </div>

            {role && (
                <div className="management-panel">
                    <div className="management-header">
                        <div>
                            <h2>{role.name}</h2>

                            <p>
                                {editing
                                    ? draft.length
                                    : role.permissions.length}
                                {" "}
                                {t("صلاحية", "permissions")}
                            </p>
                        </div>

                        {superAdmin && selected === "admin" ? (
                            <div className="management-actions">
                                {editing ? (
                                    <>
                                        <button
                                            className="management-button"
                                            disabled={busy}
                                            onClick={save}
                                        >
                                            <Save size={17} />
                                            {t("حفظ", "Save")}
                                        </button>

                                        <button
                                            className="management-secondary"
                                            disabled={busy}
                                            onClick={() => {
                                                setDraft([...role.permissions]);
                                                setEditing(false);
                                            }}
                                        >
                                            {t("إلغاء", "Cancel")}
                                        </button>
                                    </>
                                ) : (
                                    <button
                                        className="management-button"
                                        disabled={!permissionsQuery.isSuccess}
                                        onClick={() => {
                                            setDraft([...role.permissions]);
                                            setEditing(true);
                                        }}
                                    >
                                        {t("تعديل الصلاحيات", "Edit permissions")}
                                    </button>
                                )}
                            </div>
                        ) : (
                            <span className="management-tags">
                                <LockKeyhole size={17} />
                                {t("دور نظام محمي", "Protected system role")}
                            </span>
                        )}
                    </div>

                    {permissionsQuery.isError && superAdmin && (
                        <div className="management-error">
                            {normalizeApiError(permissionsQuery.error).message}
                        </div>
                    )}

                    <input
                        className="management-search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t("البحث عن صلاحية", "Search permissions")}
                        aria-label={t("البحث عن صلاحية", "Search permissions")}
                    />

                    <div className="management-permission-grid">
                        {Object.entries(grouped).map(([module, items]) => (
                            <section
                                key={module}
                                className="management-permission-group"
                            >
                                <h3>{module.replaceAll("_", " ")}</h3>

                                {items.map((permission) => (
                                    <label key={permission}>
                                        <input
                                            type="checkbox"
                                            checked={
                                                editing
                                                    ? draft.includes(permission)
                                                    : role.permissions.includes(permission)
                                            }
                                            disabled={
                                                !editing
                                                || busy
                                                || restricted(permission)
                                            }
                                            onChange={() => toggle(permission)}
                                        />

                                        <span>{permission}</span>
                                    </label>
                                ))}
                            </section>
                        ))}
                    </div>
                </div>
            )}
        </section>
    );
}