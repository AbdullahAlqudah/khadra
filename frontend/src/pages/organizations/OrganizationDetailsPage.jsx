import { useState } from "react";
import {
    useQuery,
    useQueryClient,
} from "@tanstack/react-query";

import { useTranslation } from "react-i18next";
import { Link, useParams } from "react-router-dom";

import OrganizationMemberActions from "../../components/organizations/OrganizationMemberActions";

import OrganizationVerificationPanel from "../../components/organizations/OrganizationVerificationPanel";


import {
    Building2,
    Users,
    Mail,
    Pencil,
    ArrowLeft,
    ShieldCheck,
    
} from "lucide-react";

import organizationService from "../../services/organizationService";
import Pagination from "../../components/common/Pagination";
import { normalizeApiError } from "../../utils/apiErrors";

import "../../styles/onboarding.css";

function errorMessage(exception) {
    const normalized = normalizeApiError(exception);

    const messages = Object.values(
        normalized.errors || {}
    ).flat();

    return messages.length
        ? messages.join(" — ")
        : normalized.message;
}

function OrganizationEditor({
    organization,
    onSave,
    onCancel,
    busy,
    t,
}) {
    const [form, setForm] = useState({
        commercial_name: organization.commercial_name || "",
        business_email: organization.business_email || "",
        business_phone: organization.business_phone || "",
    });

    function update(field, value) {
        setForm((previous) => ({
            ...previous,
            [field]: value,
        }));
    }

    function submit(event) {
        event.preventDefault();

        onSave({
            commercial_name:
                form.commercial_name.trim() || null,

            business_email:
                form.business_email.trim(),

            business_phone:
                form.business_phone.trim() || null,
        });
    }

    return (
        <form className="account-form" onSubmit={submit}>
            <label className="account-field">
                <span>
                    {t("الاسم التجاري", "Commercial name")}
                </span>

                <input
                    value={form.commercial_name}
                    maxLength={255}
                    disabled={busy}
                    onChange={(event) =>
                        update(
                            "commercial_name",
                            event.target.value
                        )
                    }
                />
            </label>

            <label className="account-field">
                <span>
                    {t("البريد الإلكتروني", "Business email")}
                </span>

                <input
                    type="email"
                    required
                    maxLength={255}
                    value={form.business_email}
                    disabled={busy}
                    onChange={(event) =>
                        update(
                            "business_email",
                            event.target.value
                        )
                    }
                />
            </label>

            <label className="account-field">
                <span>
                    {t("رقم الهاتف", "Business phone")}
                </span>

                <input
                    type="tel"
                    dir="ltr"
                    maxLength={16}
                    placeholder="+962790000000"
                    value={form.business_phone}
                    disabled={busy}
                    onChange={(event) =>
                        update(
                            "business_phone",
                            event.target.value
                        )
                    }
                />
            </label>

            <div className="onboarding-actions">
                <button
                    className="account-primary"
                    disabled={busy}
                >
                    {busy
                        ? t("جاري الحفظ...", "Saving...")
                        : t("حفظ التعديلات", "Save changes")}
                </button>

                <button
                    type="button"
                    className="account-secondary"
                    disabled={busy}
                    onClick={onCancel}
                >
                    {t("إلغاء", "Cancel")}
                </button>
            </div>
        </form>
    );
}

export default function OrganizationDetailsPage() {
    const { publicId } = useParams();
    const { i18n } = useTranslation();
    const queryClient = useQueryClient();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [editing, setEditing] = useState(false);
    const [memberPage, setMemberPage] = useState(1);
    const [invitationPage, setInvitationPage] = useState(1);

    const [email, setEmail] = useState("");
    const [busy, setBusy] = useState(false);

    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");
    const [confirmation, setConfirmation] = useState(null);

    const details = useQuery({
        queryKey: ["organization", publicId],
        queryFn: () => organizationService.show(publicId),
        enabled: Boolean(publicId),
    });

    const organization = details.data?.organization;
    const membership = details.data?.membership;

    const activeMember = membership?.status === "active";

    const canManage =
        activeMember &&
        ["owner", "manager"].includes(membership?.role);

   
    const members = useQuery({
        queryKey: [
            "organization",
            publicId,
            "members",
            memberPage,
        ],

        queryFn: () =>
            organizationService.members(
                publicId,
                memberPage
            ),

        enabled: Boolean(publicId && canManage),
    });

    const invitations = useQuery({
        queryKey: [
            "organization",
            publicId,
            "invitations",
            invitationPage,
        ],

        queryFn: () =>
            organizationService.invitations(
                publicId,
                invitationPage
            ),

        enabled: Boolean(publicId && canManage),
    });

    const labels = {
        active: t("نشط", "Active"),
        pending: t("قيد الانتظار", "Pending"),
        suspended: t("موقوف", "Suspended"),
        verified: t("موثق", "Verified"),
        unverified: t("غير موثق", "Unverified"),
        rejected: t("مرفوض", "Rejected"),
        accepted: t("مقبول", "Accepted"),
        revoked: t("ملغى", "Revoked"),
        expired: t("منتهي", "Expired"),
        owner: t("مالك", "Owner"),
        manager: t("مدير", "Manager"),
        member: t("عضو", "Member"),
    };

    function label(value) {
        return labels[value] || value || "—";
    }

    function formatDate(value) {
        if (!value) return "—";

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? "—"
            : date.toLocaleDateString(
                ar ? "ar-JO" : "en-GB"
            );
    }

    async function execute(action, message) {
        if (busy) return;

        setBusy(true);
        setError("");
        setSuccess("");

        try {
            await action();

            setConfirmation(null);

            await Promise.all([
                queryClient.invalidateQueries({
                    queryKey: ["organization", publicId],
                }),

                queryClient.invalidateQueries({
                    queryKey: ["account", "organizations"],
                }),
            ]);

            setSuccess(message);
        } catch (exception) {
            setError(errorMessage(exception));
        } finally {
            setBusy(false);
        }
    }

    function saveOrganization(payload) {
        execute(async () => {
            await organizationService.update(
                publicId,
                payload
            );

            setEditing(false);
        }, t(
            "تم تحديث بيانات المؤسسة.",
            "Organization updated successfully."
        ));
    }

    function sendInvitation(event) {
        event.preventDefault();

        execute(async () => {
            await organizationService.invite(
                publicId,
                email
            );

            setEmail("");
            setInvitationPage(1);
        }, t(
            "تم إنشاء الدعوة بنجاح.",
            "Invitation created successfully."
        ));
    }

    function confirmAction() {
        if (!confirmation) return;

        if (confirmation.type === "remove-member") {
            execute(
                () => organizationService.removeMember(
                    publicId,
                    confirmation.id
                ),
                t(
                    "تمت إزالة العضو.",
                    "Member removed successfully."
                )
            );
        }

        if (confirmation.type === "revoke-invitation") {
            execute(
                () => organizationService.revokeInvitation(
                    publicId,
                    confirmation.id
                ),
                t(
                    "تم إلغاء الدعوة.",
                    "Invitation revoked successfully."
                )
            );
        }
    }

    if (!publicId) {
        return (
            <section className="account-panel">
                {t(
                    "معرف المؤسسة غير صالح.",
                    "Invalid organization identifier."
                )}
            </section>
        );
    }

    if (details.isPending) {
        return (
            <section className="account-panel" role="status">
                {t("جاري التحميل...", "Loading...")}
            </section>
        );
    }

    if (details.isError || !organization) {
        return (
            <section className="account-panel">
                <div className="account-error" role="alert">
                    {details.isError
                        ? errorMessage(details.error)
                        : t(
                            "المؤسسة غير متاحة.",
                            "Organization unavailable."
                        )}
                </div>

                <button
                    className="account-secondary"
                    onClick={() => details.refetch()}
                >
                    {t("إعادة المحاولة", "Retry")}
                </button>
            </section>
        );
    }

    const fields = [
        [
            t("الاسم القانوني", "Legal name"),
            organization.legal_name,
        ],
        [
            t("الاسم التجاري", "Commercial name"),
            organization.commercial_name,
        ],
        [
            t("رقم التسجيل", "Registration number"),
            organization.registration_number,
        ],
        [
            t("الرقم الضريبي", "Tax number"),
            organization.tax_number,
        ],
        [
            t("الشكل القانوني", "Legal structure"),
            organization.legal_structure,
        ],
        [
            t("البريد الإلكتروني", "Business email"),
            organization.business_email,
        ],
        [
            t("رقم الهاتف", "Business phone"),
            organization.business_phone,
        ],
        [
            t("تاريخ التسجيل", "Registration date"),
            formatDate(organization.created_at),
        ],
    ];

    return (
        <div className="account-stack">
            <Link
                className="account-secondary organization-back"
                to="/account/organizations"
            >
                <ArrowLeft size={18} />

                {t("العودة إلى المؤسسات", "Back to organizations")}
            </Link>

            {error && (
                <div className="account-error" role="alert">
                    {error}
                </div>
            )}

            {success && (
                <div className="account-success" role="status">
                    {success}
                </div>
            )}

            <section className="account-panel">
                <div className="account-panel-heading">
                    <Building2 size={28} />

                    <div>
                        <h2>
                            {organization.commercial_name ||
                                organization.legal_name}
                        </h2>

                        <p>{organization.legal_name}</p>
                    </div>
                </div>

                <div className="onboarding-statuses">
                    <span
                        className={
                            `onboarding-status ${organization.status}`
                        }
                    >
                        {label(organization.status)}
                    </span>

                    <span
                        className={
                            `onboarding-status ${organization.verification_status}`
                        }
                    >
                        <ShieldCheck size={14} />

                        {label(organization.verification_status)}
                    </span>

                    <span className="onboarding-status">
                        {label(membership?.role)}
                    </span>
                </div>

                <div className="organization-data-grid">
                    {fields.map(([name, value]) => (
                        <div
                            className="organization-data-item"
                            key={name}
                        >
                            <span>{name}</span>
                            <strong>{value || "—"}</strong>
                        </div>
                    ))}
                </div>

                {canManage && !editing && (
                    <button
                        className="account-secondary"
                        onClick={() => setEditing(true)}
                    >
                        <Pencil size={17} />

                        {t("تعديل البيانات", "Edit details")}
                    </button>
                )}

                {canManage && editing && (
                    <OrganizationEditor
                        organization={organization}
                        busy={busy}
                        t={t}
                        onSave={saveOrganization}
                        onCancel={() => setEditing(false)}
                    />
                )}
            </section>


            <OrganizationVerificationPanel
            organization={organization}
            canManage={canManage} />
                                    
            {canManage && (
                <section className="account-panel">
                    <div className="account-panel-heading">
                        <Users size={25} />

                        <div>
                            <h2>
                                {t("أعضاء المؤسسة", "Organization members")}
                            </h2>

                            <p>
                                {t(
                                    "عرض أعضاء المؤسسة وأدوارهم.",
                                    "View organization members and their roles."
                                )}
                            </p>
                        </div>
                    </div>

                    {members.isPending && (
                        <p>{t("جاري التحميل...", "Loading...")}</p>
                    )}

                    {members.isError && (
                        <div className="account-error">
                            {errorMessage(members.error)}

                            <button
                                className="account-secondary"
                                onClick={() => members.refetch()}
                            >
                                {t("إعادة المحاولة", "Retry")}
                            </button>
                        </div>
                    )}

                    {members.isSuccess && (
                        <div className="organization-table-wrapper">
                            <table className="organization-table">
                                <thead>
                                    <tr>
                                        <th>{t("الاسم", "Name")}</th>
                                        <th>{t("البريد", "Email")}</th>
                                        <th>{t("الدور", "Role")}</th>
                                        <th>{t("الحالة", "Status")}</th>
                                        <th>{t("الانضمام", "Joined")}</th>
                                        {canManage && (
                                            <th>{t("الإجراءات", "Actions")}</th>
                                        )}
                                    </tr>
                                </thead>

                                <tbody>
                                    {(members.data?.items || []).map(
                                        (member) => (
                                            <tr key={member.public_id}>
                                                <td>{member.name}</td>
                                                <td>{member.email}</td>

                                                <td>
                                                    {label(
                                                        member.membership_role
                                                    )}
                                                </td>

                                                <td>
                                                    <span
                                                        className={
                                                            `onboarding-status ${member.status}`
                                                        }
                                                    >
                                                        {label(member.status)}
                                                    </span>
                                                </td>

                                                <td>
                                                    {formatDate(member.joined_at)}
                                                </td>

                                                {canManage && (
                                                    <td>
                                                        <OrganizationMemberActions
                                                            key={
                                                                `${member.public_id}:${member.membership_role}`
                                                            }
                                                            organizationId={publicId}
                                                            member={member}
                                                            actorRole={membership.role}
                                                            onChanged={async () => {
                                                                await queryClient.invalidateQueries({
                                                                    queryKey: [
                                                                        "organization",
                                                                        publicId,
                                                                    ],
                                                                });

                                                                await queryClient.invalidateQueries({
                                                                    queryKey: [
                                                                        "account",
                                                                        "organizations",
                                                                    ],
                                                                });
                                                            }}
                                                        />
                                                    </td>
                                                )}
                                            </tr>
                                        )
                                    )}
                                </tbody>
                            </table>
                        </div>
                    )}

                    <Pagination
                        meta={members.data?.meta}
                        onChange={setMemberPage}
                        disabled={members.isFetching}
                    />
                </section>
            )}

            {canManage && (
                <section className="account-panel">
                    <div className="account-panel-heading">
                        <Mail size={25} />

                        <div>
                            <h2>
                                {t("دعوات المؤسسة", "Organization invitations")}
                            </h2>

                            <p>
                                {t(
                                    "دعوة أعضاء جدد وإدارة الدعوات الحالية.",
                                    "Invite new members and manage existing invitations."
                                )}
                            </p>
                        </div>
                    </div>

                    <form
                        className="account-form"
                        onSubmit={sendInvitation}
                    >
                        <label className="account-field">
                            <span>
                                {t("البريد الإلكتروني للعضو", "Member email")}
                            </span>

                            <input
                                type="email"
                                required
                                maxLength={255}
                                value={email}
                                disabled={busy}
                                onChange={(event) =>
                                    setEmail(event.target.value)
                                }
                            />
                        </label>

                        <button
                            className="account-primary"
                            disabled={busy || !email.trim()}
                        >
                            {t("إرسال دعوة", "Send invitation")}
                        </button>
                    </form>

                    {invitations.isPending && (
                        <p>{t("جاري التحميل...", "Loading...")}</p>
                    )}

                    {invitations.isError && (
                        <div className="account-error">
                            {errorMessage(invitations.error)}

                            <button
                                className="account-secondary"
                                onClick={() => invitations.refetch()}
                            >
                                {t("إعادة المحاولة", "Retry")}
                            </button>
                        </div>
                    )}

                    {invitations.isSuccess &&
                        !invitations.data?.items?.length && (
                            <div className="account-notice">
                                {t("لا توجد دعوات.", "No invitations.")}
                            </div>
                        )}

                    {(invitations.data?.items || []).map(
                        (invitation) => (
                            <div
                                className="organization-invitation"
                                key={invitation.public_id}
                            >
                                <div>
                                    <strong>{invitation.email}</strong>

                                    <p>
                                        {t("تنتهي في", "Expires on")}:{" "}
                                        {formatDate(invitation.expires_at)}
                                    </p>

                                    <span
                                        className={
                                            `onboarding-status ${invitation.status}`
                                        }
                                    >
                                        {label(invitation.status)}
                                    </span>
                                </div>

                                {invitation.status === "pending" && (
                                    <button
                                        className="account-danger"
                                        disabled={busy}
                                        onClick={() =>
                                            setConfirmation({
                                                type: "revoke-invitation",
                                                id: invitation.public_id,
                                                name: invitation.email,
                                            })
                                        }
                                    >
                                        {t("إلغاء الدعوة", "Revoke invitation")}
                                    </button>
                                )}
                            </div>
                        )
                    )}

                    <Pagination
                        meta={invitations.data?.meta}
                        onChange={setInvitationPage}
                        disabled={invitations.isFetching}
                    />
                </section>
            )}

            {confirmation && (
                <section
                    className="account-panel organization-confirmation"
                    aria-labelledby="confirmation-title"
                >
                    <h3 id="confirmation-title">
                        {t("تأكيد الإجراء", "Confirm action")}
                    </h3>

                    <p>
                        {confirmation.type === "remove-member"
                            ? t(
                                "هل أنت متأكد من إزالة العضو؟",
                                "Are you sure you want to remove this member?"
                            )
                            : t(
                                "هل أنت متأكد من إلغاء الدعوة؟",
                                "Are you sure you want to revoke this invitation?"
                            )}
                    </p>

                    <strong>{confirmation.name}</strong>

                    <div className="onboarding-actions">
                        <button
                            className="account-danger"
                            disabled={busy}
                            onClick={confirmAction}
                        >
                            {busy
                                ? t("جاري التنفيذ...", "Processing...")
                                : t("تأكيد", "Confirm")}
                        </button>

                        <button
                            className="account-secondary"
                            disabled={busy}
                            onClick={() => setConfirmation(null)}
                        >
                            {t("رجوع", "Cancel")}
                        </button>
                    </div>
                </section>
            )}
        </div>
    );
}