import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import FormError from "../../components/common/FormError";
import Pagination from "../../components/common/Pagination";
import adminBusinessService from "../../services/adminBusinessService";
import { canViewWorkforce, saveWorkforce, workforceEmployees, workforceList, workforcePath } from "../../services/adminWorkforceService";
import { useAuthStore } from "../../stores/authStore";
import { normalizeApiError } from "../../utils/apiErrors";
import "../../styles/account.css";
import "../../styles/onboarding.css";

const todayInAmman = () => new Intl.DateTimeFormat("sv-SE", { timeZone: "Asia/Amman" }).format(new Date());

function Records({ load, cacheKey, children, t, resetSelection }) {
    const [page, setPage] = useState(1);
    const query = useQuery({ queryKey: [...cacheKey, page], queryFn: () => load(page) });

    if (query.isPending) return <p role="status">{t("جارٍ التحميل…", "Loading…")}</p>;
    if (query.isError) return <>
        <FormError message={normalizeApiError(query.error).message} />
        <button type="button" className="account-secondary" onClick={() => query.refetch()}>{t("إعادة المحاولة", "Retry")}</button>
    </>;

    return <>
        {children(query.data.items)}
        <Pagination meta={query.data.meta} onChange={(next) => { resetSelection?.(""); setPage(next); }} />
    </>;
}

function Picker({ label, items, selected, onSelect, caption, name }) {
    return <label className="account-field">
        {label}
        <select name={name} required={Boolean(name)} value={selected ?? ""} onChange={(event) => onSelect(event.target.value)}>
            <option value="">{caption}</option>
            {items.map((item) => <option key={item.public_id} value={item.public_id}>{item.name}</option>)}
        </select>
    </label>;
}

function Field({ label, children }) {
    return <label className="account-field">{label}{children}</label>;
}

function Editor({ action, close, t, children, prefix, ready }) {
    const client = useQueryClient();
    const mutation = useMutation({
        mutationFn: (fields) => saveWorkforce(action.method, action.path, fields),
        async onSuccess() {
            await client.invalidateQueries({ queryKey: prefix });
            close(true);
        },
    });
    const failure = mutation.error && normalizeApiError(mutation.error);

    return <form className="account-form" onSubmit={(event) => {
        event.preventDefault();
        if (!ready || mutation.isPending) return;
        mutation.mutate(Object.fromEntries(new FormData(event.currentTarget)));
    }}>
        <h3>{action.label}</h3>
        {children}
        {failure && <FormError message={Object.values(failure.errors).flat()[0] || failure.message} />}
        <div className="onboarding-actions">
            <button type="submit" className="account-primary" disabled={!ready || mutation.isPending}>{t("حفظ", "Save")}</button>
            <button type="button" className="account-secondary" disabled={mutation.isPending} onClick={() => close(false)}>{t("إلغاء", "Cancel")}</button>
        </div>
    </form>;
}

function WorkforceActions({ organization, employee, module, can, canViewEmployees, t, arabic }) {
    const teams = module === "teams";
    const base = workforcePath(organization, teams ? "teams" : `employees/${employee}/work-logs`);
    const prefix = ["admin", module, organization, employee];
    const [selectedTeam, setSelectedTeam] = useState(null);
    const [action, setAction] = useState(null);
    const [saved, setSaved] = useState(false);
    const [related, setRelated] = useState("");
    const members = `${base}/${selectedTeam}/members`;
    const choose = t("اختر…", "Select…");
    const statuses = {
        active: t("نشط", "Active"), inactive: t("غير نشط", "Inactive"), draft: t("مسودة", "Draft"),
        pending: t("قيد المراجعة", "Pending"), submitted: t("قيد المراجعة", "Pending"),
        approved: t("معتمد", "Approved"), rejected: t("مرفوض", "Rejected"),
    };
    const start = (type, method, path, label, record) => {
        setSaved(false);
        setRelated("");
        setAction({ type, method, path, label, record });
    };
    const button = (label, run) => <button type="button" className="account-secondary" onClick={run}>{label}</button>;
    const pickRelated = (path, name, label, source, caption) => (
        <Records load={source} cacheKey={[...prefix, path]} t={t} resetSelection={setRelated}>
            {(items) => <Picker name={name} label={label} selected={related} onSelect={setRelated} caption={choose}
                items={items.map((item) => ({ ...item, name: caption(item) }))} />}
        </Records>
    );

    return <section className="account-panel account-stack">
        {saved && <p role="status">{t("تم الحفظ.", "Saved.")}</p>}
        {!action && can("create") && button(teams ? t("فريق جديد", "New team") : t("سجل جديد", "New work log"), () =>
            start("create", "post", base, teams ? t("إنشاء فريق", "Create team") : t("إنشاء سجل", "Create work log")))}
        {action && <Editor key={action.path + action.type} action={action} prefix={prefix} t={t}
            ready={!(action.type === "join" || teams && action.type === "create") || Boolean(related)} close={(success) => {
            setAction(null);
            setSaved(success);
        }}>
            {teams && action.type === "create" && <>
                {pickRelated("departments", "department_public_id", t("القسم", "Department"), (page) => workforceList(`${base}/departments`, page),
                    (item) => arabic ? item.name_ar : item.name_en)}
                <Field label={t("الرمز", "Code")}><input name="code" required maxLength={50} /></Field>
                <Field label={t("الاسم بالعربية", "Arabic name")}><input name="name_ar" required maxLength={150} /></Field>
                <Field label={t("الاسم بالإنجليزية", "English name")}><input name="name_en" required maxLength={150} /></Field>
                <Field label={t("نوع الفريق", "Team type")}><select name="team_type"><option value="field">{t("ميداني", "Field")}</option><option value="operational">{t("تشغيلي", "Operational")}</option></select></Field>
            </>}
            {action.type === "join" && <>
                {pickRelated("eligible-employees", "employee_public_id", t("الموظف", "Employee"), (page) => workforceEmployees(organization, page, "active"),
                    (item) => `${item.name} · ${item.employee_number}`)}
                <Field label={t("الدور", "Role")}><select name="team_role"><option value="member">{t("عضو", "Member")}</option><option value="leader">{t("قائد", "Leader")}</option><option value="supervisor">{t("مشرف", "Supervisor")}</option></select></Field>
                <Field label={t("تاريخ الانضمام", "Join date")}><input type="date" name="joined_at" required defaultValue={todayInAmman()} /></Field>
            </>}
            {action.type === "end" && <Field label={t("تاريخ انتهاء العضوية", "Membership end date")}><input type="date" name="left_at" required defaultValue={todayInAmman()} max={todayInAmman()} /></Field>}
            {!teams && ["create", "edit"].includes(action.type) && <>
                <Field label={t("رمز نوع العمل", "Work type code")}><input name="work_type" required maxLength={50} defaultValue={action.record?.work_type} /></Field>
                <Field label={t("البداية بالتوقيت العالمي", "Start time (UTC)")}><input name="started_at" type="datetime-local" required defaultValue={action.record?.started_at?.slice(0, 16)} /></Field>
                <Field label={t("النهاية بالتوقيت العالمي", "End time (UTC)")}><input name="ended_at" type="datetime-local" defaultValue={action.record?.ended_at?.slice(0, 16)} /></Field>
                <Field label={t("دقائق الاستراحة", "Break minutes")}><input name="break_minutes" type="number" min="0" max="1440" required defaultValue={action.record?.break_minutes ?? 0} /></Field>
                <Field label={t("الوصف", "Description")}><textarea name="description" maxLength={5000} defaultValue={action.record?.description} /></Field>
            </>}
            {["approved", "rejected"].includes(action.type) && <input type="hidden" name="status" value={action.type} />}
            {action.type === "rejected" && <Field label={t("سبب الرفض", "Rejection reason")}><textarea name="reason" required maxLength={1000} /></Field>}
        </Editor>}
        {!action && <Records load={(page) => workforceList(base, page)} cacheKey={prefix} t={t}>
            {(items) => items.length ? <ul className="account-stack">{items.map((item) => {
                const path = `${base}/${item.public_id}`;
                return <li key={item.public_id} className="account-panel">
                    <strong>{teams ? (arabic ? item.name_ar : item.name_en) : item.work_type}</strong>
                    <p>{teams ? item.code : `${item.started_at?.slice(0, 16).replace("T", " ")} UTC · ${item.worked_minutes} ${t("دقيقة", "min")}`} · {statuses[item.status]}</p>
                    {teams && button(t("عرض الأعضاء", "View members"), () => setSelectedTeam(item.public_id))}
                    {!teams && item.status === "draft" && can("update") && <div className="onboarding-actions">
                        {button(t("تعديل", "Edit"), () => start("edit", "put", path, t("تعديل المسودة", "Edit draft"), item))}
                        {item.ended_at && button(t("إرسال للمراجعة", "Submit for review"), () => start("submit", "post", `${path}/submit`, t("إرسال للمراجعة", "Submit for review")))}
                    </div>}
                    {!teams && ["pending", "submitted"].includes(item.status) && can("approve") && <div className="onboarding-actions">
                        {button(t("اعتماد", "Approve"), () => start("approved", "post", `${path}/decision`, t("اعتماد السجل", "Approve work log")))}
                        {button(t("رفض", "Reject"), () => start("rejected", "post", `${path}/decision`, t("رفض السجل", "Reject work log")))}
                    </div>}
                </li>;
            })}</ul> : <p>{t("لا توجد سجلات.", "No records.")}</p>}
        </Records>}
        {!action && selectedTeam && <>
            <h2>{t("عضوية الفريق", "Team membership")}</h2>
            {can("update") && canViewEmployees && button(t("إضافة عضو", "Add member"), () => start("join", "post", members, t("إضافة عضو", "Add member")))}
            <Records key={members} load={(page) => workforceList(members, page)} cacheKey={[...prefix, members]} t={t}>
                {(items) => items.length ? <ul className="account-stack">{items.map((item) => <li key={item.id}>
                    {item.employee?.employee_number} · {statuses[item.status]} · {item.joined_at?.slice(0, 10)}
                    {!item.left_at && can("update") && button(t("إنهاء العضوية", "End membership"),
                        () => start("end", "patch", `${members}/${item.id}/end`, t("إنهاء العضوية", "End membership")))}
                </li>)}</ul> : <p>{t("لا توجد عضويات.", "No memberships.")}</p>}
            </Records>
        </>}
    </section>;
}

export default function AdminWorkforcePage({ module }) {
    const { i18n } = useTranslation();
    const arabic = i18n.language.startsWith("ar");
    const t = (ar, en) => arabic ? ar : en;
    const user = useAuthStore((auth) => auth.user);
    const [organization, setOrganization] = useState("");
    const [employee, setEmployee] = useState("");
    if (!canViewWorkforce(user, module)) return <Navigate to="/forbidden" replace />;

    const teams = module === "teams";
    const choose = t("اختر…", "Select…");
    const selectOrganization = (value) => { setOrganization(value); setEmployee(""); };
    return <div className="account-stack">
        <section className="account-panel account-stack">
            <h1>{teams ? t("الفرق", "Teams") : t("سجلات العمل", "Work logs")}</h1>
            <Records load={(page) => adminBusinessService.organizations({ page })} cacheKey={["admin", "workforce-organizations"]} t={t} resetSelection={selectOrganization}>
                {(items) => <Picker label={t("المؤسسة", "Organization")} selected={organization} caption={choose}
                    onSelect={selectOrganization}
                    items={items.map((item) => ({ ...item, name: item.commercial_name || item.legal_name }))} />}
            </Records>
            {!teams && organization && <Records key={organization} load={(page) => workforceEmployees(organization, page)}
                cacheKey={["admin", "workforce-employees", organization]} t={t} resetSelection={setEmployee}>
                {(items) => <Picker label={t("الموظف", "Employee")} selected={employee} onSelect={setEmployee} caption={choose}
                    items={items.map((item) => ({ ...item, name: `${item.name} · ${item.employee_number}` }))} />}
            </Records>}
        </section>
        {organization && (teams || employee) && <WorkforceActions key={`${module}-${organization}-${employee}`}
            module={module} organization={organization} employee={employee} arabic={arabic} t={t}
            canViewEmployees={user.permissions.includes("employees.view")}
            can={(action) => user.permissions.includes(`${module}.${action}`)} />}
    </div>;
}
