import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useAuthStore } from '../../stores/authStore';
import { gardenService } from '../../services/gardenService';
import { todayDate } from '../../utils/gardenDates';
import '../../styles/garden-workflows.css';

const steps = {
    baseline: ['Baseline observation', 'الملاحظة الأولية'],
    week_one: ['Growing conditions review', 'مراجعة ظروف النمو'],
    week_two: ['Growth & health review', 'مراجعة النمو والصحة'],
};

export function PlanProgress({ plan, ar }) {
    const t = (en, arabic) => ar ? arabic : en;
    const tasks = plan.tasks || [];
    const completed = tasks.filter(item => item.status === 'completed').length;
    return (
        <>
            <p>{t('Completed observation milestones', 'مهام المتابعة المكتملة')}: <strong>{completed}/{tasks.length}</strong></p>
            <progress max={tasks.length || 1} value={completed} aria-label={t('Care plan progress', 'تقدم خطة العناية')} />
            {(!plan.species_currently_published || !plan.species_unchanged || plan.advisor_profile_current === false) &&
                <p role="alert">{t('The original species evidence is no longer current. Review the plan before continuing.', 'بيانات النوع الأصلية غير متاحة أو غير مطابقة حالياً. راجع الخطة قبل المتابعة.')}</p>}
            <ul className="kh-plan-steps">
                {tasks.map(task => (
                    <li key={task.public_id}>
                        <strong>{steps[task.step_key] ? t(...steps[task.step_key]) : task.title}</strong>
                        <span>{task.due_on} · {({ pending: t('Pending', 'معلقة'), completed: t('Completed', 'مكتملة'), cancelled: t('Cancelled', 'ملغاة') })[task.status] || task.status}</span>
                    </li>
                ))}
            </ul>
        </>
    );
}

export default function GardenPlanPanel({ plant, editable, speciesId, ar }) {
    const t = (en, arabic) => ar ? arabic : en;
    const client = useQueryClient();
    const userId = useAuthStore(state => state.user?.id);
    const [start, setStart] = useState(todayDate);
    const query = useQuery({
        queryKey: ['garden', 'care-plan', userId, plant],
        queryFn: () => gardenService.carePlan(plant),
        retry: false,
    });
    const create = useMutation({
        mutationFn: () => gardenService.createCarePlan(plant, { start_on: start, language: ar ? 'ar' : 'en' }),
        onSuccess: () => client.invalidateQueries({ queryKey: ['garden'] }),
    });
    return (
        <section className="kh-garden-workflow">
            <h3>{t('Observation plan', 'خطة المتابعة')}</h3>
            {query.isPending && <p>{t('Loading plan...', 'تحميل الخطة...')}</p>}
            {query.isError && <p role="alert">{t('Care plan unavailable.', 'تعذر تحميل خطة المتابعة.')}</p>}
            {query.isSuccess && query.data && (
                <>
                    <PlanProgress plan={query.data} ar={ar} />
                    {query.data.evidence?.advisor && <p>{t('Based on a saved assessment; not a guarantee of suitability.', 'مرتبطة بتقييم محفوظ وليست ضماناً لملاءمة الزراعة.')}</p>}
                    <p>{t('Complete or cancel individual milestones in Care tasks below.', 'أكمل أو ألغِ المهام من سجل مهام العناية أدناه.')}</p>
                </>
            )}
            {query.isSuccess && !query.data && editable && speciesId && (
                <form className="kh-garden-form" onSubmit={event => { event.preventDefault(); create.mutate(); }}>
                    <label>{t('Observation start date', 'تاريخ بدء المتابعة')}
                        <input className="account-field" type="date" required min={todayDate()} value={start}
                            disabled={create.isPending} onChange={event => setStart(event.target.value)} />
                    </label>
                    <p>{t('Create three general observation checkpoints, not a watering or treatment prescription.', 'إنشاء ثلاث نقاط متابعة للرصد، وليست وصفة ري أو علاج.')}</p>
                    <button className="account-primary" disabled={create.isPending}>{t('Create observation plan', 'إنشاء خطة المتابعة')}</button>
                </form>
            )}
            {query.isSuccess && !query.data && !speciesId && <p>{t('A published species is required to create a linked plan.', 'يجب ربط النبات بنوع منشور لإنشاء خطة مرتبطة به.')}</p>}
            {create.isError && <p role="alert">{create.error?.response?.data?.message || t('Could not create plan.', 'تعذر إنشاء الخطة.')}</p>}
        </section>
    );
}
