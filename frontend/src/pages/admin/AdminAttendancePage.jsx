import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Navigate } from "react-router-dom";
import { useTranslation } from "react-i18next";
import FormError from "../../components/common/FormError";
import Pagination from "../../components/common/Pagination";
import { adminAttendanceService, canViewAttendance } from "../../services/adminAttendanceService";
import adminBusinessService from "../../services/adminBusinessService";
import { useAuthStore } from "../../stores/authStore";
import { normalizeApiError } from "../../utils/apiErrors";
import "../../styles/account.css";
import "../../styles/onboarding.css";

export default function AdminAttendancePage() {
    const { i18n } = useTranslation();
    const arabic = i18n.language.startsWith("ar");
    const t = (ar, en) => arabic ? ar : en;
    const user = useAuthStore((auth) => auth.user);
    const canView = canViewAttendance(user);
    const queryClient = useQueryClient();
    const [organizationPage, setOrganizationPage] = useState(1);
    const [employeePage, setEmployeePage] = useState(1);
    const [recordPage, setRecordPage] = useState(1);
    const [organization, setOrganization] = useState(null);
    const [employee, setEmployee] = useState(null);
    const [status, setStatus] = useState("");
    const [action, setAction] = useState(null);
    const [notice, setNotice] = useState("");
    const recordKey = ["admin", "attendance", organization?.public_id, employee?.public_id];

    const organizations = useQuery({
        queryKey: ["admin", "attendance-organizations", organizationPage],
        queryFn: () => adminBusinessService.organizations({ page: organizationPage }),
        enabled: canView,
    });
    const employees = useQuery({
        queryKey: ["admin", "attendance-employees", organization?.public_id, employeePage],
        queryFn: () => adminAttendanceService.employees(organization.public_id, { page: employeePage }),
        enabled: canView && Boolean(organization),
    });
    const records = useQuery({
        queryKey: [...recordKey, recordPage, status],
        queryFn: () => adminAttendanceService.records(organization.public_id, employee.public_id, {
            page: recordPage,
            status: status || undefined,
        }),
        enabled: canView && Boolean(employee),
    });
    const mutation = useMutation({
        mutationFn: (payload) => adminAttendanceService.perform(
            organization.public_id, employee.public_id, action.type, action.record?.id, payload
        ),
        async onSuccess() {
            setAction(null);
            setNotice(t("تم حفظ الإجراء.", "Attendance updated."));
            await queryClient.invalidateQueries({ queryKey: recordKey });
        },
    });

    if (!canView) return <Navigate to="/forbidden" replace />;

    const labels = {
        pending: t("قيد المراجعة", "Pending"),
        approved: t("معتمد", "Approved"),
        rejected: t("مرفوض", "Rejected"),
        "check-in": t("تسجيل الحضور", "Check in"),
        "check-out": t("تسجيل الانصراف", "Check out"),
        approve: t("اعتماد", "Approve"),
        reject: t("رفض", "Reject"),
    };
    const permissions = user.permissions;
    const formatter = new Intl.DateTimeFormat(arabic ? "ar-JO" : "en-JO", {
        dateStyle: "short", timeStyle: "short", timeZone: "Asia/Amman",
    });
    const formatPunch = (value) => value ? formatter.format(new Date(value.replace(" ", "T") + "Z")) : "—";

    function selectOrganization(id) {
        setOrganization(organizations.data?.items.find((item) => item.public_id === id) ?? null);
        setEmployee(null);
        setEmployeePage(1);
        setRecordPage(1);
        setAction(null);
        setNotice("");
    }

    function begin(type, record) {
        mutation.reset();
        setNotice("");
        setAction({ type, record });
    }

    function submit(event) {
        event.preventDefault();
        const fields = Object.fromEntries(new FormData(event.currentTarget));
        if (action.type === "check-out") fields.break_minutes = Number(fields.break_minutes);
        mutation.mutate(fields);
    }

    function queryMessage(query, empty) {
        if (query.isPending) return <p role="status">{t("جارٍ التحميل…", "Loading…")}</p>;
        if (query.isError) return (
            <div className="account-stack">
                <FormError message={normalizeApiError(query.error).message} />
                <button type="button" className="account-secondary" onClick={() => query.refetch()}>
                    {t("إعادة المحاولة", "Retry")}
                </button>
            </div>
        );
        return query.data?.items.length === 0 ? <p>{empty}</p> : null;
    }

    return (
        <div className="account-stack">
            <section className="account-panel account-stack">
                <h1>{t("الحضور والانصراف", "Attendance")}</h1>
                {queryMessage(organizations, t("لا توجد مؤسسات.", "No organizations found."))}
                <label className="account-field">
                    {t("المؤسسة", "Organization")}
                    <select value={organization?.public_id ?? ""} disabled={mutation.isPending}
                        onChange={(event) => selectOrganization(event.target.value)}>
                        <option value="">{t("اختر مؤسسة", "Select an organization")}</option>
                        {organizations.data?.items.map((item) => (
                            <option key={item.public_id} value={item.public_id}>{item.commercial_name || item.legal_name}</option>
                        ))}
                    </select>
                </label>
                <Pagination meta={organizations.data?.meta} disabled={mutation.isPending} onChange={(page) => {
                    selectOrganization("");
                    setOrganizationPage(page);
                }} />
                {organization && <>
                    {queryMessage(employees, t("لا يوجد موظفون نشطون.", "No active employees found."))}
                    <label className="account-field">
                        {t("الموظف", "Employee")}
                        <select value={employee?.public_id ?? ""} disabled={mutation.isPending} onChange={(event) => {
                            setEmployee(employees.data?.items.find((item) => item.public_id === event.target.value) ?? null);
                            setRecordPage(1);
                            setAction(null);
                            setNotice("");
                        }}>
                            <option value="">{t("اختر موظفاً", "Select an employee")}</option>
                            {employees.data?.items.map((item) => (
                                <option key={item.public_id} value={item.public_id}>{item.name} · {item.employee_number}</option>
                            ))}
                        </select>
                    </label>
                    <Pagination meta={employees.data?.meta} disabled={mutation.isPending} onChange={(page) => {
                        setEmployee(null);
                        setAction(null);
                        setNotice("");
                        setEmployeePage(page);
                    }} />
                </>}
            </section>

            {employee && <section className="account-panel account-stack">
                <div className="onboarding-actions">
                    <label className="account-field">
                        {t("الحالة", "Status")}
                        <select value={status} onChange={(event) => { setStatus(event.target.value); setRecordPage(1); }}>
                            <option value="">{t("الكل", "All")}</option>
                            {["pending", "approved", "rejected"].map((value) => (
                                <option key={value} value={value}>{labels[value]}</option>
                            ))}
                        </select>
                    </label>
                    {permissions.includes("attendance.create") && (
                        <button type="button" className="account-primary" disabled={mutation.isPending}
                            onClick={() => begin("check-in")}>{labels["check-in"]}</button>
                    )}
                </div>

                {notice && <p role="status">{notice}</p>}
                {action && (
                    <form className="account-form" key={`${action.type}-${action.record?.id}`} onSubmit={submit}>
                        <h2>{labels[action.type]} {action.record?.work_date}</h2>
                        <FormError message={mutation.error ? normalizeApiError(mutation.error).message : null} />
                        {action.type === "check-in" && <label className="account-field">
                            {t("تاريخ العمل", "Work date")}
                            <input type="date" name="work_date" required />
                        </label>}
                        {action.type === "check-out" && <label className="account-field">
                            {t("دقائق الاستراحة", "Break minutes")}
                            <input type="number" name="break_minutes" min="0" max="1440" defaultValue="0" required />
                        </label>}
                        {action.type === "reject" && <label className="account-field">
                            {t("سبب الرفض", "Rejection reason")}
                            <textarea name="reason" rows="3" maxLength={1000} required />
                        </label>}
                        <div className="onboarding-actions">
                            <button className="account-primary" disabled={mutation.isPending}>{t("تأكيد", "Confirm")}</button>
                            <button type="button" className="account-secondary" disabled={mutation.isPending}
                                onClick={() => setAction(null)}>{t("إلغاء", "Cancel")}</button>
                        </div>
                    </form>
                )}
                {queryMessage(records, t("لا توجد سجلات حضور.", "No attendance records found."))}
                {!!records.data?.items.length && (
                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse text-sm">
                            <caption className="sr-only">{t("سجلات الحضور", "Attendance records")}</caption>
                            <thead>
                                <tr>{[
                                    t("التاريخ", "Date"), t("الحضور", "Check-in"), t("الانصراف", "Check-out"),
                                    t("دقائق العمل", "Worked minutes"), t("الحالة", "Status"), t("الإجراءات", "Actions"),
                                ].map((label) => <th key={label} scope="col" className="p-3 text-start">{label}</th>)}</tr>
                            </thead>
                            <tbody>
                                {records.data.items.map((record) => (
                                    <tr key={record.id} className="border-t border-gray-200">
                                        <td className="p-3 tabular-nums">{record.work_date}</td>
                                        <td className="p-3">{formatPunch(record.check_in_at)}</td>
                                        <td className="p-3">{formatPunch(record.check_out_at)}</td>
                                        <td className="p-3">{record.worked_minutes}</td>
                                        <td className="p-3">{labels[record.status]}</td>
                                        <td className="p-3">
                                            {record.status === "pending" && <div className="flex flex-wrap gap-2">
                                                {!record.check_out_at && record.check_in_at && permissions.includes("attendance.update") && (
                                                    <button type="button" className="account-secondary" disabled={mutation.isPending}
                                                        onClick={() => begin("check-out", record)}>{labels["check-out"]}</button>
                                                )}
                                                {permissions.includes("attendance.approve") && <>
                                                    {record.check_in_at && record.check_out_at && <button type="button" className="account-secondary"
                                                        disabled={mutation.isPending} onClick={() => begin("approve", record)}>{labels.approve}</button>}
                                                    <button type="button" className="account-secondary" disabled={mutation.isPending}
                                                        onClick={() => begin("reject", record)}>{labels.reject}</button>
                                                </>}
                                            </div>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <Pagination meta={records.data?.meta} onChange={setRecordPage} disabled={mutation.isPending} />
            </section>}
        </div>
    );
}
