import { useState } from "react";
import { useTranslation } from "react-i18next";
import { ShieldCheck, Trash2 } from "lucide-react";

import organizationService from "../../services/organizationService";
import { useWorkspaceStore } from "../../stores/workspaceStore";
import { normalizeApiError } from "../../utils/apiErrors";

export default function OrganizationMemberActions({
    organizationId,
    member,
    actorRole,
    onChanged,
}) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [role, setRole] = useState(
        member.membership_role
    );

    const [confirmation, setConfirmation] = useState(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");

    const canUpdateRole =
        actorRole === "owner" &&
        member.status === "active";

    const canRemove =
        member.status === "active" &&
        (
            actorRole === "owner" ||
            (
                actorRole === "manager" &&
                member.membership_role === "member"
            )
        );

    const roles = [
        ["owner", "مالك", "Owner"],
        ["manager", "مدير", "Manager"],
        ["member", "عضو", "Member"],
    ];

    function roleName(code) {
        const item = roles.find(
            ([value]) => value === code
        );

        return item
            ? item[ar ? 1 : 2]
            : code;
    }

    async function execute() {
        if (busy || !confirmation) return;

        setBusy(true);
        setError("");

        try {
            if (
                confirmation === "role" &&
                canUpdateRole
            ) {
                await organizationService.updateMemberRole(
                    organizationId,
                    member.public_id,
                    role
                );
            } else if (
                confirmation === "remove" &&
                canRemove
            ) {
                await organizationService.removeMember(
                    organizationId,
                    member.public_id
                );
            } else {
                return;
            }

            setConfirmation(null);

            try {
                await useWorkspaceStore
                    .getState()
                    .loadWorkspaces();
            } catch {
                // The mutation succeeded.
                // Workspace loading can be retried separately.
            }

            await onChanged?.();
        } catch (exception) {
            const normalized =
                normalizeApiError(exception);

            const messages = Object.values(
                normalized.errors || {}
            ).flat();

            setError(
                messages.length
                    ? messages.join(" — ")
                    : normalized.message
            );
        } finally {
            setBusy(false);
        }
    }

    if (!canUpdateRole && !canRemove) {
        return <span>—</span>;
    }

    return (
        <div className="member-actions">
            {error && (
                <div
                    className="account-error"
                    role="alert"
                >
                    {error}
                </div>
            )}

            {canUpdateRole && (
                <div className="member-role-editor">
                    <select
                        aria-label={t(
                            "دور العضو",
                            "Membership role"
                        )}
                        value={role}
                        disabled={busy || Boolean(confirmation)}
                        onChange={(event) =>
                            setRole(event.target.value)
                        }
                    >
                        {roles.map(([code, arabic, english]) => (
                            <option key={code} value={code}>
                                {ar ? arabic : english}
                            </option>
                        ))}
                    </select>

                    <button
                        type="button"
                        className="account-secondary"
                        disabled={
                            busy ||
                            role === member.membership_role ||
                            Boolean(confirmation)
                        }
                        onClick={() =>
                            setConfirmation("role")
                        }
                    >
                        <ShieldCheck size={15} />

                        {t("حفظ الدور", "Save role")}
                    </button>
                </div>
            )}

            {canRemove && (
                <button
                    type="button"
                    className="account-danger"
                    disabled={busy || Boolean(confirmation)}
                    onClick={() =>
                        setConfirmation("remove")
                    }
                >
                    <Trash2 size={15} />

                    {t("إزالة العضو", "Remove member")}
                </button>
            )}

            {confirmation && (
                <div className="member-confirmation">
                    <strong>
                        {confirmation === "role"
                            ? t("تأكيد تعديل الدور", "Confirm role change")
                            : t("تأكيد إزالة العضو", "Confirm member removal")}
                    </strong>

                    <p>{member.name}</p>

                    {confirmation === "role" && (
                        <p>
                            {roleName(member.membership_role)}
                            {" → "}
                            {roleName(role)}
                        </p>
                    )}

                    <div className="onboarding-actions">
                        <button
                            type="button"
                            className={
                                confirmation === "remove"
                                    ? "account-danger"
                                    : "account-primary"
                            }
                            disabled={busy}
                            onClick={execute}
                        >
                            {busy
                                ? t("جاري التنفيذ...", "Processing...")
                                : t("تأكيد", "Confirm")}
                        </button>

                        <button
                            type="button"
                            className="account-secondary"
                            disabled={busy}
                            onClick={() =>
                                setConfirmation(null)
                            }
                        >
                            {t("إلغاء", "Cancel")}
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}