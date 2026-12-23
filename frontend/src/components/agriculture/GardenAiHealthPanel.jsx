import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useAuthStore } from '../../stores/authStore';
import { gardenService } from '../../services/gardenService';
import { todayDate } from '../../utils/gardenDates';

export default function GardenAiHealthPanel({ plant, editable, ar }) {
    const t = (en, arabic) => ar ? arabic : en;
    const client = useQueryClient();
    const userId = useAuthStore(state => state.user?.id);
    const [open, setOpen] = useState(false);
    const [page, setPage] = useState(1);
    const [diagnosis, setDiagnosis] = useState('');
    const [symptoms, setSymptoms] = useState('');
    const [severity, setSeverity] = useState('moderate');
    const [date, setDate] = useState(todayDate);
    const [checked, setChecked] = useState(false);
    const options = useQuery({
        queryKey: ['garden', 'ai-health-options', userId, plant, page],
        queryFn: () => gardenService.aiHealthOptions(plant, page),
        enabled: open && editable,
        retry: false,
    });
    const links = useQuery({
        queryKey: ['garden', 'ai-health-links', userId, plant],
        queryFn: () => gardenService.aiHealthLinks(plant),
        enabled: open,
        retry: false,
    });
    const mutation = useMutation({
        mutationFn: () => gardenService.attachDiagnosis(plant, {
            diagnosis_public_id: diagnosis, observed_on: date,
            severity, symptoms, confirmed_plant: checked,
        }),
        onSuccess: () => {
            setDiagnosis('');
            setSymptoms('');
            setChecked(false);
            client.invalidateQueries({ queryKey: ['garden'] });
        },
    });
    return (
        <section className="kh-garden-workflow">
            <button type="button" className="account-secondary" aria-expanded={open} onClick={() => setOpen(!open)}>
                {t('Link previous AI assessment', 'ربط تقييم ذكاء اصطناعي سابق')}
            </button>
            {open && (
                <>
                    <p>{t('An AI result is preliminary. Record your own observations and severity. No condition or treatment is confirmed automatically.', 'نتيجة الذكاء الاصطناعي أولية. سجّل ملاحظاتك وشدة الحالة بنفسك. لا يتم تأكيد مرض أو علاج تلقائياً.')}</p>
                    {editable && (
                        <form className="kh-garden-form" onSubmit={event => { event.preventDefault(); if (checked && diagnosis && !mutation.isPending) mutation.mutate(); }}>
                            {options.isError && <p role="alert">{t('Assessment history unavailable.', 'تعذر تحميل التقييمات.')}</p>}
                            {options.isPending && <p>{t('Loading assessments...', 'تحميل التقييمات...')}</p>}
                            <label>{t('Completed assessment', 'التقييم المكتمل')}
                                <select className="account-field" required value={diagnosis} disabled={mutation.isPending}
                                    onChange={event => {
                                        setDiagnosis(event.target.value);
                                        const row = options.data?.data?.find(item => item.public_id === event.target.value);
                                        setSymptoms(row?.symptoms || '');
                                        setChecked(false);
                                    }}>
                                    <option value="">{t('Select assessment', 'اختر تقييماً')}</option>
                                    {(options.data?.data || []).map(row => <option key={row.public_id} value={row.public_id}>
                                        {row.created_at?.slice(0, 10)} — {(row.symptoms || t('Plant image', 'صورة نبات')).slice(0, 80)}
                                    </option>)}
                                </select>
                            </label>
                            {options.isSuccess && !options.data?.data?.length && <p>{t('No unused completed assessments match this plant.', 'لا توجد تقييمات مكتملة وغير مرتبطة تطابق هذا النبات.')}</p>}
                            {(options.data?.last_page || 1) > 1 && <div className="kh-garden-actions">
                                <button type="button" className="account-secondary" disabled={page <= 1 || mutation.isPending}
                                    onClick={() => { setDiagnosis(''); setSymptoms(''); setChecked(false); setPage(page - 1); }}>{t('Previous', 'السابق')}</button>
                                <button type="button" className="account-secondary" disabled={page >= options.data.last_page || mutation.isPending}
                                    onClick={() => { setDiagnosis(''); setSymptoms(''); setChecked(false); setPage(page + 1); }}>{t('Next', 'التالي')}</button>
                            </div>}
                            <label>{t('Observation date', 'تاريخ الملاحظة')}
                                <input type="date" className="account-field" max={todayDate()} required value={date} onChange={event => setDate(event.target.value)} />
                            </label>
                            <label>{t('Your symptoms / observations', 'الأعراض والملاحظات التي رصدتها')}
                                <textarea className="account-field" required maxLength={5000} value={symptoms} onChange={event => setSymptoms(event.target.value)} />
                            </label>
                            <label>{t('Severity reported by you', 'الشدة حسب تقييمك')}
                                <select className="account-field" value={severity} onChange={event => setSeverity(event.target.value)}>
                                    {[
                                        ['low', 'Low', 'منخفضة'], ['moderate', 'Moderate', 'متوسطة'],
                                        ['high', 'High', 'مرتفعة'], ['critical', 'Critical', 'حرجة'],
                                    ].map(([value, en, arabic]) => <option key={value} value={value}>{t(en, arabic)}</option>)}
                                </select>
                            </label>
                            <label className="kh-garden-confirm"><input type="checkbox" checked={checked} onChange={event => setChecked(event.target.checked)} />
                                {t('I confirm this assessment concerns this plant.', 'أؤكد أن هذا التقييم يخص هذا النبات.')}
                            </label>
                            <button className="account-primary" disabled={!diagnosis || !symptoms.trim() || !checked || mutation.isPending}>
                                {t('Create linked health observation', 'إنشاء ملاحظة صحية مرتبطة')}
                            </button>
                            {mutation.isSuccess && <p role="status">{t('Health observation saved.', 'تم حفظ الملاحظة الصحية.')}</p>}
                            {mutation.isError && <p role="alert">{mutation.error?.response?.data?.message || t('Could not link assessment.', 'تعذر ربط التقييم.')}</p>}
                        </form>
                    )}
                    {links.isError && <p role="alert">{t('Linked history unavailable.', 'تعذر تحميل سجل الربط.')}</p>}
                    {!!links.data?.length && <div><strong>{t('Linked preliminary assessments', 'التقييمات الأولية المرتبطة')}: {links.data.length}</strong></div>}
                </>
            )}
        </section>
    );
}
