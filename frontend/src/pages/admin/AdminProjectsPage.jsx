import { useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import ProjectMaterialReadinessPanel from '../../components/agriculture/ProjectMaterialReadinessPanel';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { FolderKanban, ListChecks, Wallet, Users } from 'lucide-react';
import ResourceForm from '../../components/agriculture/ResourceForm';
import { projectService as service } from '../../services/projectService';

export default function AdminProjectsPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const client = useQueryClient();

    const [params] = useSearchParams();
    const linkedProject = params.get("project");

    const [selected, setSelected] = useState(
        /^[0-7][0-9A-HJKMNP-TV-Z]{25}$/.test(linkedProject ?? "")
            ? linkedProject
            : null
    );
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [tab, setTab] = useState('phase');
    const [version, setVersion] = useState(0);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');

    const projects = useQuery({
        queryKey: ['projects', 'list', page, search],
        queryFn: () => service.list({ page, search }),
        retry: false,
    });

    const details = useQuery({
        queryKey: ['projects', 'details', selected],
        queryFn: () => service.show(selected),
        enabled: Boolean(selected),
        retry: false,
    });

    const options = useQuery({
        queryKey: ['projects', 'options', selected],
        queryFn: () => service.options(selected),
        enabled: Boolean(selected),
    });

    const mutation = useMutation({
        mutationFn: (action) => action(),

        onSuccess: () => {
            setError('');
            setNotice(t('Saved successfully.', 'تم الحفظ بنجاح.'));
            setVersion((value) => value + 1);
            client.invalidateQueries({ queryKey: ['projects'] });
        },

        onError: (exception) => {
            const data = exception.response?.data;

            setNotice('');
            setError(
                Object.values(data?.errors || {}).flat().join(' | ') ||
                data?.message ||
                exception.message
            );
        },
    });

    const run = (action) => {
        setError('');
        setNotice('');
        mutation.mutate(action);
    };

    const select = (key, label, values) => ({
        key,
        label,
        type: 'select',
        required: true,
        options: values.map((value) => ({
            value,
            label: value,
        })),
    });

    const number = (key, label, min = 1) => ({
        key,
        label,
        type: 'number',
        required: true,
        min,
    });

    const relation = (key, label, rows, name) => ({
        key,
        label,
        type: 'select',
        required: true,
        options: (rows || []).map((row) => ({
            value: row.id,
            label: name(row),
        })),
    });

    const data = details.data;
    const choices = options.data || {};
    const project = data?.project;

    const fields = {
        phase: [
            { key: 'name', label: t('Phase name', 'اسم المرحلة'), required: true },
            { ...number('sort_order', t('Order', 'الترتيب'), 0), default: 0 },
            { key: 'due_on', label: t('Due date', 'تاريخ الاستحقاق'), type: 'date' },
        ],

        task: [
            relation('project_phase_id', t('Phase', 'المرحلة'), data?.phases, (row) => row.name),
            { key: 'title', label: t('Task title', 'عنوان المهمة'), required: true },
            { key: 'description', label: t('Description', 'الوصف'), type: 'textarea' },
            select('priority', t('Priority', 'الأولوية'), ['low', 'normal', 'high', 'urgent']),
            { key: 'due_on', label: t('Due date', 'تاريخ الاستحقاق'), type: 'date' },
        ],

        'task-status': [
            relation('task_id', t('Task', 'المهمة'), data?.tasks, (row) => `${row.title} (${row.status})`),
            select('status', t('Status', 'الحالة'), ['pending', 'in_progress', 'completed']),
        ],

        team: [
            relation('team_id', t('Team', 'الفريق'), choices.teams, (row) => ar ? row.name_ar : row.name_en),
        ],

        assignment: [
            relation('project_task_id', t('Task', 'المهمة'), data?.tasks, (row) => row.title),
            relation('team_member_id', t('Team member', 'عضو الفريق'), choices.members, (row) => `#${row.employee_id} — ${row.team_role}`),
        ],

        material: [
            relation('inventory_item_id', t('Inventory item', 'عنصر المخزون'), choices.inventory, (row) => `${row.sku} — ${ar ? row.name_ar : row.name_en}`),
            number('required_milli', t('Required quantity × 1000', 'الكمية المطلوبة × 1000')),
            { key: 'notes', label: t('Notes', 'الملاحظات'), type: 'textarea' },
        ],

        expense: [
            select('category', t('Category', 'التصنيف'), ['materials', 'labor', 'transport', 'equipment', 'services', 'other']),
            { ...number('amount', t('Amount', 'المبلغ'), 0.001), step: '0.001' },
            { key: 'expense_date', label: t('Expense date', 'تاريخ المصروف'), type: 'date', required: true },
            { key: 'description', label: t('Description', 'الوصف'), type: 'textarea', required: true },
        ],

        status: [
            select('status', t('Project status', 'حالة المشروع'), ({
                draft: ['active', 'cancelled'],
                active: ['on_hold', 'completed'],
                on_hold: ['active'],
            })[project?.status] || []),
        ],

        note: [
            { key: 'description', label: t('Progress note', 'ملاحظة التقدم'), type: 'textarea', required: true },
        ],
    };

    const tabs = [
        ['phase', 'Phases', 'المراحل'],
        ['task', 'Tasks', 'المهام'],
        ['task-status', 'Task status', 'حالة المهمة'],
        ['team', 'Teams', 'الفرق'],
        ['assignment', 'Assignments', 'توزيع المهام'],
        ['material', 'Materials', 'المواد'],
        ['expense', 'Expenses', 'المصاريف'],
        ['status', 'Project status', 'حالة المشروع'],
        ['note', 'Progress notes', 'ملاحظات التقدم'],
    ].filter(([key]) => {
        if (project?.status === 'on_hold') return key === 'status';
        if (project?.status === 'draft') {
            return !['expense', 'task-status'].includes(key);
        }
        return true;
    });

    const currentTab = tabs.some(([key]) => key === tab)
        ? tab
        : 'status';

    return (
        <main dir={ar ? 'rtl' : 'ltr'} className="account-stack">
            <section className="rounded-3xl bg-green-950 p-8 text-white">
                <FolderKanban size={40} />
                <h1 className="mt-3 text-3xl font-bold">
                    {t('Agricultural Projects', 'المشاريع الزراعية')}
                </h1>
                <p className="mt-2 text-green-100">
                    {t('Plan projects, assign teams and monitor delivery.', 'خطط للمشاريع ووزع الفرق وتابع التنفيذ.')}
                </p>
            </section>

            {error && <p role="alert" className="text-red-600">{error}</p>}
            {notice && <p role="status" className="text-green-700">{notice}</p>}

            <section className="account-panel account-stack">
                <h2 className="text-xl font-bold">
                    {t('Create project', 'إنشاء مشروع')}
                </h2>

                <ResourceForm
                    key={`create-${version}`}
                    fields={[
                        number('organization_id', t('Organization ID', 'رقم المؤسسة')),
                        { key: 'reference', label: t('Reference', 'المرجع'), required: true },
                        { key: 'name_ar', label: 'الاسم العربي', required: true },
                        { key: 'name_en', label: 'English name', required: true },
                        { key: 'description', label: t('Description', 'الوصف'), type: 'textarea' },
                        select('project_type', t('Project type', 'نوع المشروع'), ['landscaping', 'farming', 'irrigation', 'nursery', 'maintenance', 'other']),
                        { key: 'starts_on', label: t('Start date', 'تاريخ البدء'), type: 'date', required: true },
                        { key: 'ends_on', label: t('End date', 'تاريخ الانتهاء'), type: 'date' },
                        { ...number('budget', t('Budget', 'الميزانية'), 0), step: '0.001', default: 0 },
                        { key: 'currency_code', label: t('Currency', 'العملة'), default: 'JOD', required: true, maxLength: 3 },
                    ]}
                    pending={mutation.isPending}
                    label={t('Create project', 'إنشاء المشروع')}
                    onSubmit={(payload) => run(async () => {
                        const result = await service.create(payload);
                        setSelected(result.public_id);
                        setTab('phase');
                    })}
                />
            </section>

            <section className="account-panel account-stack">
                <input
                    className="account-field"
                    placeholder={t('Search projects...', 'ابحث عن مشروع...')}
                    value={search}
                    onChange={(event) => {
                        setSearch(event.target.value);
                        setPage(1);
                    }}
                />

                {projects.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}
                {projects.isError && <p role="alert">{t('Unable to load projects.', 'تعذر تحميل المشاريع.')}</p>}

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {(projects.data?.data || []).map((row) => (
                        <article key={row.public_id} className="rounded-xl border p-4 space-y-3">
                            <h3 className="font-bold">{ar ? row.name_ar : row.name_en}</h3>
                            <p>{row.reference}</p>
                            <p>{row.status}</p>
                            <p>{row.budget} {row.currency_code}</p>
                            <button
                                className="account-secondary"
                                onClick={() => {
                                    setSelected(row.public_id);
                                    setTab('phase');
                                }}
                            >
                                {t('Manage project', 'إدارة المشروع')}
                            </button>
                        </article>
                    ))}
                </div>

                <div className="flex justify-between">
                    <button disabled={page <= 1} onClick={() => setPage(page - 1)}>
                        {t('Previous', 'السابق')}
                    </button>
                    <span>{page} / {projects.data?.last_page || 1}</span>
                    <button disabled={page >= (projects.data?.last_page || 1)} onClick={() => setPage(page + 1)}>
                        {t('Next', 'التالي')}
                    </button>
                </div>
            </section>

            {selected && details.isPending && <p>{t('Loading project...', 'جاري تحميل المشروع...')}</p>}
            {selected && details.isError && <p role="alert">{t('Unable to load project.', 'تعذر تحميل المشروع.')}</p>}

            {project && (
                <>
                    <section className="account-panel account-stack">
                        <h2 className="text-2xl font-bold">
                            {ar ? project.name_ar : project.name_en}
                        </h2>
                        <p>{project.status}</p>

                        {data.service_execution && (
                            <div className="rounded-xl border p-4">
                                <strong>
                                    {t("Linked agricultural service", "الخدمة الزراعية المرتبطة")}
                                </strong>
                                <p>{data.service_execution.request_status}</p>
                                <Link className="auth-link" to="/admin/agricultural-services">
                                    {t("Open services workspace", "فتح إدارة الخدمات")}
                                </Link>
                            </div>
                        )}

                        <ProjectMaterialReadinessPanel
                            key={project.public_id}
                            projectId={project.public_id}
                            ar={ar}
                        />

                        <div className="grid gap-3 md:grid-cols-4">
                            {[
                                [ListChecks, t('Tasks', 'المهام'), data.metrics.tasks],
                                [FolderKanban, t('Progress', 'الإنجاز'), `${data.metrics.progress_percent}%`],
                                [Users, t('Teams', 'الفرق'), data.teams.length],
                                [Wallet, t('Recorded expenses', 'المصاريف المسجلة'), `${data.metrics.recorded_expenses} ${project.currency_code}`],
                            ].map(([Icon, label, value]) => (
                                <article key={label} className="rounded-xl border p-4">
                                    <Icon className="text-green-700" />
                                    <p className="mt-2 text-sm">{label}</p>
                                    <strong className="text-xl">{value}</strong>
                                </article>
                            ))}
                        </div>

                        <progress
                            className="w-full accent-green-700"
                            max="100"
                            value={data.metrics.progress_percent}
                        />
                    </section>

                    {!['completed', 'cancelled'].includes(project.status) && (
                        <section className="account-panel account-stack">
                            <div className="flex flex-wrap gap-2">
                                {tabs.map(([key, en, arabic]) => (
                                    <button
                                        key={key}
                                        className={currentTab === key ? 'account-primary' : 'account-secondary'}
                                        onClick={() => setTab(key)}
                                    >
                                        {t(en, arabic)}
                                    </button>
                                ))}
                            </div>

                            <ResourceForm
                                key={`${selected}-${currentTab}-${version}`}
                                fields={fields[currentTab]}
                                pending={mutation.isPending}
                                label={t('Save', 'حفظ')}
                                onSubmit={(payload) => {
                                    if (currentTab === 'expense') {
                                        payload.request_key = crypto.randomUUID();
                                    }

                                    run(() => service.action(selected, currentTab, payload));
                                }}
                            />
                        </section>
                    )}

                    {[
                        [t('Phases', 'المراحل'), data.phases, (row) => row.name],
                        [t('Tasks', 'المهام'), data.tasks, (row) => `${row.title} — ${row.status}`],
                        [t('Teams', 'الفرق'), data.teams, (row) => ar ? row.name_ar : row.name_en],
                        [t('Assignments', 'التكليفات'), data.assignments, (row) => `Task #${row.project_task_id} — Employee #${row.employee_id}`],
                        [t('Required materials', 'المواد المطلوبة'), data.materials, (row) => `#${row.inventory_item_id} — ${row.required_milli / 1000}`],
                        [t('Expenses', 'المصاريف'), data.expenses, (row) => `${row.category} — ${row.amount} ${project.currency_code} — ${row.description}`],
                        [t('Progress log', 'سجل التقدم'), data.logs, (row) => `${row.created_at} — ${row.description}`],
                    ].map(([label, rows, display]) => (
                        <section key={label} className="account-panel account-stack">
                            <h2 className="text-lg font-bold">{label}</h2>
                            {rows.length === 0 && <p>{t('No records.', 'لا توجد سجلات.')}</p>}
                            {rows.map((row) => (
                                <div key={row.id} className="border-b py-3">
                                    {display(row)}
                                </div>
                            ))}
                        </section>
                    ))}
                </>
            )}
        </main>
    );
}