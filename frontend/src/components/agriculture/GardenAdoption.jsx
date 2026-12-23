import { useRef, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { useAuthStore } from '../../stores/authStore';
import { gardenService } from '../../services/gardenService';
import '../../styles/garden-workflows.css';
import { todayDate } from '../../utils/gardenDates';

function requestKey() {
    if (typeof globalThis.crypto?.randomUUID === 'function') return globalThis.crypto.randomUUID();
    const bytes = globalThis.crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    const hex = Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('');
    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

export default function GardenAdoption({ species, ar, session = null }) {
    const t = (en, arabic) => ar ? arabic : en;
    const client = useQueryClient();
    const auth = useAuthStore(state => state.status);
    const userId = useAuthStore(state => state.user?.id);
    const [open, setOpen] = useState(false);
    const [page, setPage] = useState(1);
    const [garden, setGarden] = useState('');
    const [quantity, setQuantity] = useState('1');
    const [start, setStart] = useState(todayDate);
    const [error, setError] = useState('');
    const operation = useRef(null);
    const lock = useRef(false);
    const gardens = useQuery({
        queryKey: ['garden', 'adoption-options', userId, page],
        queryFn: () => gardenService.gardens(page),
        enabled: open && auth === 'authenticated',
        retry: false,
    });
    const save = useMutation({
        mutationFn: payload => gardenService.adopt(garden, payload),
        onSuccess: () => {
            setError('');
            client.invalidateQueries({ queryKey: ['garden'] });
        },
        onError: e => setError(e.response?.data?.message || t('Unable to save. Retry with the same details to check the result.', 'تعذر الحفظ. أعد المحاولة بنفس التفاصيل للتحقق من النتيجة.')),
        onSettled: () => { lock.current = false; },
    });
    if (!species?.public_id) return null;
    if (auth !== 'authenticated') return (
        <Link className="account-secondary" to="/auth/login">{t('Sign in to add to your garden', 'سجّل الدخول للإضافة إلى حديقتك')}</Link>
    );

    const choices = (gardens.data?.data || []).filter(row => row.status === 'active'
        && (!session?.input?.growing_environment || row.environment === session.input.growing_environment));

    const submit = event => {
        event.preventDefault();
        if (!garden || lock.current || save.isPending || save.isSuccess) return;
        const payload = {
            species_public_id: species.public_id,
            advisor_session_public_id: session?.public_id || null,
            quantity: Number(quantity),
            start_on: start,
            language: ar ? 'ar' : 'en',
        };
        const signature = JSON.stringify({ garden, ...payload });
        if (operation.current?.signature !== signature) {
            operation.current = { signature, key: requestKey() };
        }
        lock.current = true;
        setError('');
        save.mutate({ ...payload, request_key: operation.current.key });
    };

    return (
        <section className="kh-garden-workflow">
            <button type="button" aria-expanded={open} className="account-secondary"
                onClick={() => setOpen(value => !value)}>
                {open ? t('Close garden form', 'إغلاق نموذج الحديقة') : t('Add to my garden', 'إضافة إلى حديقتي')}
            </button>
            {open && (
                <form className="kh-garden-form" onSubmit={submit}>
                    <p>{t('Creates a plant record and three optional-to-complete observation tasks. It does not confirm suitability or planting.', 'ينشئ سجل نبات وثلاث مهام متابعة للرصد. لا يؤكد ملاءمة الزراعة أو تنفيذها فعلياً.')}</p>
                    {gardens.isPending && <p>{t('Loading gardens...', 'تحميل الحدائق...')}</p>}
                    {gardens.isError && <p role="alert">{t('Gardens unavailable.', 'تعذر تحميل الحدائق.')}</p>}
                    {gardens.isSuccess && (
                        <>
                            <label>{t('Garden', 'الحديقة')}
                                <select className="account-field" value={garden} required disabled={save.isPending || save.isSuccess}
                                    onChange={event => setGarden(event.target.value)}>
                                    <option value="">{t('Choose active garden', 'اختر حديقة نشطة')}</option>
                                    {choices.map(row => <option key={row.public_id} value={row.public_id}>{row.name}</option>)}
                                </select>
                            </label>
                            {!choices.length && <p>{t('No matching active garden on this page.', 'لا توجد حديقة نشطة مطابقة في هذه الصفحة.')} <Link to="/my-garden">{t('Manage gardens', 'إدارة الحدائق')}</Link></p>}
                            {(gardens.data.last_page || 1) > 1 && (
                                <div className="kh-garden-actions">
                                    <button type="button" className="account-secondary" disabled={page <= 1 || save.isPending || save.isSuccess}
                                        onClick={() => { setGarden(''); setPage(page - 1); }}>{t('Previous', 'السابق')}</button>
                                    <button type="button" className="account-secondary" disabled={page >= gardens.data.last_page || save.isPending || save.isSuccess}
                                        onClick={() => { setGarden(''); setPage(page + 1); }}>{t('Next', 'التالي')}</button>
                                </div>
                            )}
                        </>
                    )}
                    <label>{t('Quantity', 'العدد')}
                        <input className="account-field" type="number" min="1" max="1000000" step="1" required
                            disabled={save.isPending || save.isSuccess} value={quantity} onChange={event => setQuantity(event.target.value)} />
                    </label>
                    <label>{t('Observation start date', 'تاريخ بدء المتابعة')}
                        <input className="account-field" type="date" min={todayDate()} required
                            disabled={save.isPending || save.isSuccess} value={start} onChange={event => setStart(event.target.value)} />
                    </label>
                    <button className="account-primary" disabled={!garden || save.isPending || save.isSuccess}>
                        {save.isPending ? t('Saving...', 'جاري الحفظ...') : t('Create plant & care plan', 'إضافة النبات وخطة المتابعة')}
                    </button>
                    {error && <p role="alert">{error}</p>}
                    {save.isSuccess && <p role="status">{t('Plant and observation plan created.', 'تم إنشاء النبات وخطة المتابعة.')} <Link to="/my-garden">{t('Open my garden', 'افتح حديقتي')}</Link></p>}
                </form>
            )}
        </section>
    );
}
