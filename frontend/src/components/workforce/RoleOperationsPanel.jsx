import { cloneElement, createContext, useContext, useEffect, useId, useRef, useState } from "react";
import { ArrowUpRight, RefreshCw, Search, X } from "lucide-react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import api from "../../services/api";
import initializeCsrf from "../../services/csrfService";
import { formatRoleDate, matchesRoleRecord, roleOperationAnchor, roleOperationError, roleOperationLabel, roleOperationModes } from "../../utils/roleOperationsExperience";
import "../../styles/role-operations.css";

const endpoint = {
    employee: "/employee-operations",
    nursery: "/partner-operations/nursery",
    services: "/partner-operations/services",
};

const statusLabels = {
    active: ["نشط", "Active"], closed: ["مغلق", "Closed"],
    pending: ["قيد المراجعة", "Pending"], approved: ["معتمد", "Approved"],
    rejected: ["مرفوض", "Rejected"], draft: ["مسودة", "Draft"],
    scheduled: ["مجدول", "Scheduled"], working_day: ["يوم عمل", "Working day"],
    requested: ["طلب جديد", "Requested"], quoted: ["تم تقديم عرض", "Quoted"],
    accepted: ["مقبول", "Accepted"], confirmed: ["مؤكد", "Confirmed"],
    proposed: ["مقترح", "Proposed"], declined: ["مرفوض", "Declined"],
    cancelled: ["ملغى", "Cancelled"], completed: ["مكتمل", "Completed"],
    in_progress: ["قيد التنفيذ", "In progress"], propagation: ["إكثار", "Propagation"],
    establishment: ["تأسيس", "Establishment"], growing: ["نمو", "Growing"],
    hardening: ["تقسية", "Hardening"], ready: ["جاهز", "Ready"],
};
const stages = ["propagation", "establishment", "growing", "hardening", "ready"];
const today = () => new Date().toISOString().slice(0, 10);

const EditorErrors = createContext([]);
const fieldAliases = { plant: ["plant", "plant_species_id"], started_at: ["started_at"], ended_at: ["ended_at"] };
const tones = {
    active: "success", approved: "success", completed: "success", accepted: "success", confirmed: "success", ready: "success",
    pending: "warning", requested: "warning", proposed: "warning", draft: "neutral",
    rejected: "danger", declined: "danger", cancelled: "neutral", closed: "neutral",
};

function DataTable({ id, title, columns, rows, empty, t }) {
    const [search, setSearch] = useState("");
    const searchId = useId();
    const filtered = rows.filter(row => matchesRoleRecord(row, search));
    return <section className="role-ops-section" id={id} tabIndex={-1} aria-labelledby={id + "-title"}>
        <div className="role-ops-table-heading">
            <h3 id={id + "-title"}>{title}</h3>
            {rows.length > 0 && <span className="role-ops-count" role="status">{filtered.length} / {rows.length}</span>}
        </div>
        {rows.length > 3 && <div className="role-ops-filter">
            <Search size={18} aria-hidden="true"/>
            <label className="role-ops-sr-only" htmlFor={searchId}>{t("بحث في", "Search in")} {title}</label>
            <input id={searchId} type="search" value={search} onChange={event => setSearch(event.target.value)}
                placeholder={t("ابحث في السجلات المعروضة", "Search displayed records")}/>
            {search && <button type="button" onClick={() => setSearch("")} aria-label={t("مسح البحث", "Clear search")}><X size={18} aria-hidden="true"/></button>}
        </div>}
        {filtered.length ? <div className="role-ops-scroll" role="region" aria-label={title} tabIndex={0}>
            <table role="table"><thead role="rowgroup"><tr role="row">{columns.map(([label]) => <th key={label} scope="col" role="columnheader">{label}</th>)}</tr></thead>
                <tbody role="rowgroup">{filtered.map((item, index) => <tr role="row" key={item.public_id || index}>
                    {columns.map(([label, render]) => <td role="cell" key={label}><span className="role-ops-mobile-label" aria-hidden="true">{label}</span><div>{render(item) ?? "—"}</div></td>)}
                </tr>)}</tbody>
            </table>
        </div> : <div className="role-ops-empty" role="status">
            <p>{rows.length ? t("لا توجد نتائج مطابقة في السجلات المعروضة.", "No matching displayed records.") : empty}</p>
            {search && <button className="account-secondary" type="button" onClick={() => setSearch("")}>{t("مسح البحث", "Clear search")}</button>}
        </div>}
    </section>;
}

function Field({ label, children }) {
    const errors = useContext(EditorErrors);
    const id = useId();
    const control = children.props.name;
    const invalid = (fieldAliases[control] || [control]).some(name => errors.includes(name));
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    return <div className="role-ops-field">
        <label htmlFor={id}>{label}{children.props.required && <span aria-hidden="true"> *</span>}</label>
        {cloneElement(children, { id, "aria-invalid": invalid || undefined, "aria-describedby": invalid ? id + "-error" : undefined })}
        {invalid && <span id={id + "-error"} className="role-ops-field-error">{ar ? "تحقق من قيمة هذا الحقل." : "Check the value of this field."}</span>}
    </div>;
}

function Editor({ title, onSubmit, busy, onCancel, children, t, error, kind, unavailable = false }) {
    const ref = useRef(null);
    const titleRef = useRef(null);
    const errorRef = useRef(null);
    const titleId = useId();
    const requiresConfirmation = ["loss", "close", "stage_change", "quote"].includes(kind);
    useEffect(() => {
        titleRef.current?.focus();
        titleRef.current?.scrollIntoView?.({ block: "nearest" });
    }, []);
    useEffect(() => {
        if (error) (ref.current?.querySelector('[aria-invalid="true"]') || errorRef.current)?.focus();
    }, [error]);
    const labels = {
        work: t("إرسال للمراجعة", "Submit for review"),
        create: t("إنشاء دفعة", "Create batch"),
        quote: t("إرسال العرض الأولي", "Send initial quote"),
        loss: t("تأكيد تسجيل التلف", "Confirm loss"),
        close: t("تأكيد الإغلاق", "Confirm closure"),
        stage_change: t("تأكيد المرحلة", "Confirm stage"),
        observation: t("حفظ الملاحظة", "Save observation"),
    };
    return <form ref={ref} className="role-ops-form" onSubmit={onSubmit} aria-labelledby={titleId} aria-busy={busy}>
        <h3 id={titleId} ref={titleRef} tabIndex={-1}>{title}</h3>
        {kind === "work" && <p className="role-ops-help">{t("السجل سيبقى قيد المراجعة؛ إرساله لا يعني اعتماده.", "The work log remains pending review; submitting it does not approve it.")}</p>}
        {kind === "quote" && <p className="role-ops-help">{t("سيصل العرض الأولي للطلب. القبول والمراجعات والدفعات تبقى ضمن المسارات المعتمدة.", "This sends the initial offer. Acceptance, revisions and payments remain in their existing workflows.")}</p>}
        {error && <div className="role-ops-alert" role="alert" tabIndex={-1} ref={errorRef}>{error.message}</div>}
        <EditorErrors.Provider value={error?.fields || []}>
            <fieldset disabled={busy} className="role-ops-fields">{children}</fieldset>
        </EditorErrors.Provider>
        {requiresConfirmation && <label className="role-ops-confirm">
            <input type="checkbox" required disabled={busy}/>
            <span>{t("راجعت التفاصيل وأؤكد تنفيذ الإجراء على هذا السجل.", "I reviewed the details and confirm this action on the record.")}</span>
        </label>}
        <div className="role-ops-actions">
            <button className="account-primary" disabled={busy || unavailable} type="submit">{busy ? t("جاري الحفظ...", "Saving...") : labels[kind]}</button>
            <button className="account-secondary" disabled={busy} type="button" onClick={onCancel}>{error?.status === 409 ? t("إلغاء وتحديث", "Cancel and refresh") : t("إلغاء", "Cancel")}</button>
        </div>
    </form>;
}

function Operations({ workspace, mode }) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, b) => ar ? a : b;
    const status = (value) => statusLabels[value]?.[ar ? 0 : 1] || value;
    const name = (row) => ar ? row.name_ar : row.name_en;
    const minute = (value) => value == null ? "—" : String(value);
    const queryClient = useQueryClient();
    const [editor, setEditor] = useState(null);
    const [busy, setBusy] = useState(false);
    const [notice, setNotice] = useState("");
    const [error, setError] = useState(null);
    const submitLock = useRef(false);
    const lastTrigger = useRef(null);
    const successRef = useRef(null);
    const sectionId = roleOperationAnchor(mode);
    const key = ["role-operations", workspace.key, mode];
    const headers = { "X-Workspace-Key": workspace.key };
    const query = useQuery({
        queryKey: key,
        queryFn: async ({ signal }) => (await api.get(endpoint[mode], { headers, signal })).data.data,
        retry: false,
        refetchOnWindowFocus: !editor,
        refetchOnReconnect: !editor,
    });
    const title = roleOperationLabel(mode, ar);
    useEffect(() => {
        if (notice) successRef.current?.focus();
    }, [notice]);
    const cancel = () => {
        setEditor(null); setError(null);
        window.requestAnimationFrame(() => lastTrigger.current?.focus());
    };
    const empty = t("لا توجد سجلات حالياً.", "No records yet.");
    const open = (type, row, event) => {
        lastTrigger.current = event.currentTarget;
        setNotice(""); setError(null);
        setEditor({ type, row, requestKey: crypto.randomUUID() });
    };
    async function submit(event) {
        event.preventDefault();
        if (submitLock.current || !editor) return;
        const data = Object.fromEntries(new FormData(event.currentTarget));
        if (editor.type === "create" && !species.some(plant => plant.public_id === data.plant)) {
            setError({ message: t("اختر نباتاً منشوراً متاحاً ثم أعد المحاولة.", "Select an available published plant and try again."), fields: ["plant"], status: 422 });
            return;
        }
        submitLock.current = true;
        setBusy(true); setError(null); setNotice("");
        let path = endpoint[mode];
        try {
            if (editor.type === "work") {
                path += "/work-logs";
                data.started_at = new Date(data.started_at).toISOString();
                data.ended_at = new Date(data.ended_at).toISOString();
            } else if (editor.type === "create") {
                path += "/batches";
                if (!data.expected_ready_on) delete data.expected_ready_on;
            } else if (editor.type === "quote") {
                path += "/" + encodeURIComponent(editor.row.public_id) + "/quote";
            } else {
                path += "/batches/" + encodeURIComponent(editor.row.public_id) + "/events";
                data.request_key = editor.requestKey;
                data.event_type = editor.type;
                if (editor.type === "stage_change") data.stage = stages[stages.indexOf(editor.row.stage) + 1];
            }
            await initializeCsrf();
            await api.post(path, data, { headers });
            setEditor(null);
            setNotice(editor.type === "work"
                ? t("تم إرسال سجل العمل للمراجعة.", "Work log submitted for review.")
                : editor.type === "quote"
                    ? t("تم إرسال العرض الأولي.", "Initial quote submitted.")
                    : t("تم الحفظ بنجاح.", "Saved successfully."));
            // Refresh separately: a failed read cannot turn a completed write into a failed submission.
            void queryClient.invalidateQueries({ queryKey: key });
        } catch (failure) {
            setError(roleOperationError(failure, ar));
        } finally {
            submitLock.current = false;
            setBusy(false);
        }
    }
    const common = { t, busy, onSubmit: submit, onCancel: () => { cancel(); if (error?.status === 409) void query.refetch(); }, error, kind: editor?.type };
    const data = query.data || {};
    const species = Array.isArray(data.species) ? data.species : [];
    const canCreateBatch = species.length > 0;
    const table = (id, title, rows, columns) => <DataTable id={sectionId + "-" + id} title={title} rows={rows || []} columns={columns} empty={empty} t={t}/>;
    const action = (label, type, row = null, unavailable = false) => <button type="button" className="account-secondary" disabled={unavailable || busy || !!editor || query.isFetching} onClick={event => open(type, row, event)}>{label}</button>;
    const state = [t("الحالة", "Status"), (r) => <span className={"role-ops-status role-ops-status--" + (tones[r.status] || "neutral")}>{status(r.status)}</span>];
    const date = value => formatRoleDate(value, ar, true);
    const dateTime = value => formatRoleDate(value, ar);
    const summaries = mode === "employee" ? [
        ["schedules", t("جدول الدوام", "Work schedule")], ["attendance", t("الحضور", "Attendance")],
        ["logs", t("سجلات العمل", "Work logs")], ["teams", t("الفرق", "Teams")], ["tasks", t("مهامي", "My tasks")],
    ] : mode === "nursery" ? [
        ["batches", t("دفعات الإنتاج", "Production batches")], ["stock", t("المخزون", "Stock")],
    ] : [["requests", t("الطلبات", "Requests")], ["appointments", t("المواعيد", "Appointments")]];
    const titleCol = [t("الاسم", "Name"), name];
    const notes = <Field label={t("ملاحظات", "Notes")}><textarea name="notes" required maxLength={5000}/></Field>;

    return <section className="account-panel role-ops" id={sectionId} tabIndex={-1} dir={ar ? "rtl" : "ltr"} aria-labelledby={sectionId + "-title"}>
        <header className="role-ops-heading"><div><h2 id={sectionId + "-title"}>{title}</h2>
            {workspace.name && <p className="role-ops-org">{workspace.name}</p>}
            <p>{t("سجلات مساحة العمل الحالية فقط.", "Records for the current workspace only.")}</p></div>
            <button className="account-secondary role-ops-refresh" type="button" disabled={query.isFetching || busy || !!editor} onClick={() => query.refetch()}>
                <RefreshCw size={16} aria-hidden="true"/>{query.isFetching ? t("جاري التحديث...", "Refreshing...") : t("تحديث", "Refresh")}
            </button></header>
        {query.isPending && <div className="role-ops-loading" role="status" aria-live="polite"><span className="role-ops-spinner" aria-hidden="true"/>{t("جاري التحميل...", "Loading...")}</div>}
        {query.isError && <div role="alert" className="role-ops-alert">{roleOperationError(query.error, ar).message}</div>}
        {notice && <p role="status" className="role-ops-success" ref={successRef} tabIndex={-1}>{notice}</p>}
        {query.isSuccess && <>
            <p className="role-ops-snapshot-label">{t("الأعداد أدناه للسجلات المعروضة فقط، وليست الإجمالي.", "Counts below reflect displayed records, not all records.")}</p>
            <nav className="role-ops-summary" aria-label={t("انتقل إلى السجلات المعروضة", "Jump to displayed records")}>
                {summaries.map(([id, label]) => <a key={id} href={"#" + sectionId + "-" + id} className="role-ops-summary-card">
                    <span>{label}</span><strong>{data[id]?.length || 0}</strong><ArrowUpRight size={17} aria-hidden="true"/>
                </a>)}
            </nav>
            {mode === "employee" && <>
                <div className="role-ops-actions">{action(t("إرسال سجل عمل للمراجعة", "Submit work log"), "work")}</div>
                {editor?.type === "work" && <Editor title={t("سجل عمل جديد", "New work log")} {...common}>
                    <Field label={t("بدء العمل (الوقت المحلي)", "Start (local time)")}><input name="started_at" type="datetime-local" required/></Field>
                    <Field label={t("نهاية العمل (الوقت المحلي)", "End (local time)")}><input name="ended_at" type="datetime-local" required/></Field>
                    <Field label={t("استراحة بالدقائق", "Break minutes")}><input name="break_minutes" type="number" min="0" max="1440" defaultValue="0" required/></Field>
                    <Field label={t("وصف العمل", "Work description")}><textarea name="description" required maxLength={5000}/></Field>
                </Editor>}
                {table("schedules", t("جدول الدوام", "Work schedule"), data.schedules, [[t("التاريخ", "Date"), r => date(r.work_date)], [t("البداية (UTC)", "Start (UTC)"), r => dateTime(r.scheduled_start_at)], [t("النهاية (UTC)", "End (UTC)"), r => dateTime(r.scheduled_end_at)], state])}
                {table("attendance", t("الحضور - آخر 30", "Attendance - last 30"), data.attendance, [[t("التاريخ", "Date"), r => date(r.work_date)], [t("الدخول (UTC)", "Check-in (UTC)"), r => dateTime(r.check_in_at)], [t("الخروج (UTC)", "Check-out (UTC)"), r => dateTime(r.check_out_at)], [t("دقائق العمل", "Minutes"), r => minute(r.worked_minutes)], state])}
                {table("logs", t("سجلات العمل - آخر 30", "Work logs - last 30"), data.logs, [[t("البداية (UTC)", "Start (UTC)"), r => dateTime(r.started_at)], [t("الوصف", "Description"), r => r.description], [t("الدقائق", "Minutes"), r => minute(r.worked_minutes)], state])}
                {table("teams", t("الفرق", "Teams"), data.teams, [titleCol, [t("الدور", "Role"), r => r.team_role]])}
                {table("tasks", t("المهام المسندة إلي", "My assigned tasks"), data.tasks, [[t("المشروع", "Project"), name], [t("المهمة", "Task"), r => r.title], [t("الموعد", "Due"), r => date(r.due_on)], state])}
            </>}
            {mode === "nursery" && <>
                {!canCreateBatch && <div className="role-ops-empty" role="status">
                    <p><strong>{t("لا توجد نباتات منشورة متاحة", "No published plants available")}</strong></p>
                    <p>{t("يجب مراجعة النباتات ونشرها ضمن الموسوعة قبل إنشاء دفعة إنتاج. استخدم زر التحديث بعد اعتمادها. يمكنك متابعة المخزون والدفعات القائمة.",
                        "Plants must be reviewed and published in the encyclopedia before creating a production batch. Refresh after approval. Existing batches and stock remain available.")}</p>
                </div>}
                <div className="role-ops-actions">{action(t("دفعة إنتاج جديدة", "New production batch"), "create", null, !canCreateBatch)}</div>
                {editor?.type === "create" && <Editor title={t("إنشاء دفعة إنتاج", "Create production batch")} {...common} unavailable={!canCreateBatch}>
                    <Field label={t("النبات المنشور", "Published plant")}><select name="plant" required defaultValue=""><option value="">{t("اختر نباتاً", "Select plant")}</option>{species.map(p => <option key={p.public_id} value={p.public_id}>{name(p)}</option>)}</select></Field>
                    <Field label={t("المرجع", "Reference")}><input name="reference" required maxLength={80}/></Field>
                    <Field label={t("طريقة الإكثار", "Propagation method")}><select name="propagation_method">{[["seed","بذور","Seed"],["cutting","عقل","Cutting"],["grafting","تطعيم","Grafting"],["division","تقسيم","Division"],["tissue_culture","زراعة أنسجة","Tissue culture"],["other","أخرى","Other"]].map(([v,a,b]) => <option key={v} value={v}>{t(a,b)}</option>)}</select></Field>
                    <Field label={t("الكمية الأولية", "Initial quantity")}><input name="initial_quantity" type="number" min="1" max="10000000" required/></Field>
                    <Field label={t("تاريخ البدء", "Start date")}><input name="started_on" type="date" required defaultValue={today()}/></Field>
                    <Field label={t("تاريخ الجاهزية المتوقع", "Expected ready date")}><input name="expected_ready_on" type="date"/></Field>
                </Editor>}
                {editor && ["loss","stage_change","observation","close"].includes(editor.type) && <Editor title={t("إجراء على دفعة", "Batch action") + " — " + editor.row.reference} {...common}>
                    {editor.type === "loss" && <Field label={t("الكمية التالفة", "Lost quantity")}><input name="quantity" type="number" min="1" max={editor.row.initial_quantity - editor.row.lost_quantity} required/></Field>}
                    {editor.type === "stage_change" && <p>{status(editor.row.stage)} → {status(stages[stages.indexOf(editor.row.stage) + 1])}</p>}
                    {notes}
                </Editor>}
                {table("batches", t("دفعات الإنتاج - آخر 50", "Production batches - last 50"), data.batches, [[t("المرجع", "Reference"), r => r.reference], titleCol, [t("المرحلة", "Stage"), r => status(r.stage)], [t("المتبقي", "Remaining"), r => r.initial_quantity - r.lost_quantity], state, [t("إجراءات", "Actions"), r => r.status === "active" && <div className="role-ops-actions">
                    {action(t("ملاحظة", "Observation"), "observation", r)}
                    {Number(r.initial_quantity) > Number(r.lost_quantity) && action(t("تسجيل تلف", "Record loss"), "loss", r)}
                    {Number(r.initial_quantity) > Number(r.lost_quantity) && stages.indexOf(r.stage) >= 0 && stages.indexOf(r.stage) < stages.length - 1 && action(t("المرحلة التالية", "Next stage"), "stage_change", r)}
                    {(r.stage === "ready" || Number(r.initial_quantity) === Number(r.lost_quantity)) && action(t("إغلاق", "Close"), "close", r)}
                </div>]])}
                {table("stock", t("المخزون - عرض فقط (حتى 100)", "Stock - read only (up to 100)"), data.stock, [[t("الرمز", "SKU"), r => r.sku], titleCol, [t("المستودع", "Warehouse"), r => ar ? r.warehouse_ar : r.warehouse_en], [t("الرصيد", "On hand"), r => (Number(r.on_hand_milli) / 1000).toFixed(3)], [t("المحجوز", "Reserved"), r => (Number(r.reserved_milli) / 1000).toFixed(3)]])}
            </>}
            {mode === "services" && <>
                {editor?.type === "quote" && <Editor title={t("عرض أولي للطلب", "Initial quote for request")} {...common}>
                    <p>{editor.row.description}</p>
                    <Field label={t("المبلغ", "Amount")}><input name="amount" type="number" min="0.001" max="999999999999" step="0.001" required/></Field>
                    <Field label={t("العملة", "Currency")}><select name="currency_code" defaultValue="JOD" required>{data.currencies.map(c => <option key={c}>{c}</option>)}</select></Field>
                    <Field label={t("صالح حتى", "Valid until")}><input name="valid_until" type="date" min={today()} required/></Field>
                    <Field label={t("نطاق العمل", "Scope")}><textarea name="scope" required maxLength={10000}/></Field>
                </Editor>}
                {table("requests", t("طلبات المؤسسة - آخر 50", "Organization requests - last 50"), data.requests, [titleCol, [t("الوصف", "Description"), r => r.description], [t("المنطقة", "Region"), r => r.region], [t("التاريخ المطلوب", "Preferred date"), r => date(r.preferred_date)], state, [t("إجراءات", "Actions"), r => r.status === "requested" ? action(t("تقديم عرض", "Submit quote"), "quote", r) : "—"]])}
                {table("appointments", t("المواعيد - عرض فقط (آخر 50)", "Appointments - read only (last 50)"), data.appointments, [titleCol, [t("البداية (UTC)", "Start (UTC)"), r => dateTime(r.starts_at)], [t("النهاية (UTC)", "End (UTC)"), r => dateTime(r.ends_at)], state])}
            </>}
        </>}
    </section>;
}

export default function RoleOperationsPanel({ workspace, canManage = false }) {
    const modes = roleOperationModes(workspace, canManage);
    return modes.map(mode => <Operations key={workspace.key + ":" + mode} workspace={workspace} mode={mode}/>);
}
