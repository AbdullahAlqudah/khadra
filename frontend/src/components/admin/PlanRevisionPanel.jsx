import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { operationsService } from '../../services/operationsService';
import { formatMinor } from '../../utils/invoiceMoney.js';

export default function PlanRevisionPanel({ plan, currencies, ar, onClose }) {
    const t = (en, arabic) => ar ? arabic : en;
    const client = useQueryClient();
    const [form, setForm] = useState({
        revision: plan.revision, name_en: plan.name_en, name_ar: plan.name_ar,
        currency_id: String(plan.currency_id), price_minor: String(plan.price_minor),
        billing_interval: plan.billing_interval, is_active: Boolean(plan.is_active),
        features: (plan.features || []).map(row => ({ ...row, feature_limit: row.feature_limit ?? '' })),
        reason: '',
    });
    const [page, setPage] = useState(1);
    const history = useQuery({
        queryKey: ['plan-revisions', plan.public_id, page],
        queryFn: () => operationsService.planRevisions(plan.public_id, page),
        retry: false,
    });
    const mutation = useMutation({
        mutationFn: payload => operationsService.revisePlan(plan.public_id, payload),
        onSuccess: result => {
            setForm({ ...result, currency_id: String(result.currency_id), price_minor: String(result.price_minor),
                features: result.features.map(row => ({ ...row, feature_limit: row.feature_limit ?? '' })), reason: '' });
            client.invalidateQueries({ queryKey: ['admin-operations'] });
            client.invalidateQueries({ queryKey: ['operations-catalog', 'plans'] });
            client.invalidateQueries({ queryKey: ['plan-revisions', plan.public_id] });
        },
    });
    const set = (key, value) => setForm(current => ({ ...current, [key]: value }));
    const feature = (index, key, value) => setForm(current => ({
        ...current, features: current.features.map((row, i) => i === index ? { ...row, [key]: value } : row),
    }));
    function submit(event) {
        event.preventDefault();
        mutation.mutate({
            revision: form.revision, name_en: form.name_en, name_ar: form.name_ar,
            currency_id: Number(form.currency_id), price_minor: Number(form.price_minor),
            billing_interval: form.billing_interval, is_active: form.is_active, reason: form.reason.trim(),
            features: form.features.map(row => ({
                feature_code: row.feature_code.trim(),
                feature_limit: row.feature_limit === '' ? null : Number(row.feature_limit),
            })),
        });
    }
    return (
        <section className="account-panel account-stack" aria-label={t('Edit plan', 'تعديل الباقة')}>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h3 className="font-bold text-lg">{t('Edit future plan terms', 'تعديل شروط الباقة المستقبلية')}</h3>
                <button type="button" className="account-secondary" disabled={mutation.isPending} onClick={onClose}>{t('Close', 'إغلاق')}</button>
            </div>
            <p className="text-sm opacity-80">{t('Existing subscription price and benefits remain unchanged. Paid activation is still disabled.', 'تبقى أسعار ومزايا الاشتراكات الحالية كما هي. تفعيل الاشتراكات المدفوعة ما زال معطلاً.')}</p>
            <form className="account-stack" onSubmit={submit}>
                <fieldset disabled={mutation.isPending} className="grid gap-3 md:grid-cols-2">
                    {['name_ar', 'name_en'].map(key => (
                        <label key={key}>{key === 'name_ar' ? t('Arabic name', 'الاسم بالعربية') : t('English name', 'الاسم بالإنجليزية')}
                            <input className="account-field" required maxLength={150} value={form[key]} onChange={e => set(key, e.target.value)} />
                        </label>
                    ))}
                    <label>{t('Currency', 'العملة')}
                        <select className="account-field" required value={form.currency_id} onChange={e => set('currency_id', e.target.value)}>
                            {!currencies.some(item => String(item.id) === form.currency_id) &&
                                <option value={form.currency_id}>{t('Current currency', 'العملة الحالية')} ({plan.currency})</option>}
                            {currencies.map(item => <option value={item.id} key={item.id}>{item.code}</option>)}
                        </select>
                    </label>
                    <label>{t('Price (minor units)', 'السعر بالوحدة الصغرى')}
                        <input className="account-field" required type="number" min="0" max="1000000000000" step="1" value={form.price_minor} onChange={e => set('price_minor', e.target.value)} />
                        <small>{formatMinor(form.price_minor, currencies.find(item => String(item.id) === form.currency_id)?.code || plan.currency,
                            currencies.find(item => String(item.id) === form.currency_id)?.decimal_places ?? plan.currency_decimals)}</small>
                    </label>
                    <label>{t('Billing period', 'دورة الاشتراك')}
                        <select className="account-field" value={form.billing_interval} onChange={e => set('billing_interval', e.target.value)}>
                            <option value="monthly">{t('Monthly', 'شهري')}</option>
                            <option value="yearly">{t('Yearly', 'سنوي')}</option>
                        </select>
                    </label>
                    <label className="flex items-center gap-2"><input type="checkbox" checked={form.is_active} onChange={e => set('is_active', e.target.checked)} />{t('Available for new requests', 'متاحة للطلبات الجديدة')}</label>
                </fieldset>
                <h4 className="font-semibold">{t('Benefits', 'المزايا')}</h4>
                <p className="text-sm">{t('Leave limit empty for unlimited; use 0 to disable a benefit.', 'اترك الحد فارغاً للاستخدام غير المحدود، أو 0 لتعطيل الميزة.')}</p>
                {form.features.map((row, index) => (
                    <div key={index} className="grid gap-2 sm:grid-cols-[1fr_1fr_auto]">
                        <input className="account-field" aria-label={t('Feature code', 'رمز الميزة')} required maxLength={80}
                            pattern="[A-Za-z0-9_-]+" value={row.feature_code} disabled={mutation.isPending}
                            onChange={e => feature(index, 'feature_code', e.target.value)} />
                        <input className="account-field" aria-label={t('Limit', 'الحد')} placeholder={t('Unlimited', 'غير محدود')} type="number" min="0" max="1000000" step="1"
                            value={row.feature_limit} disabled={mutation.isPending} onChange={e => feature(index, 'feature_limit', e.target.value)} />
                        <button type="button" className="account-secondary" disabled={mutation.isPending} onClick={() => set('features', form.features.filter((_, i) => i !== index))}>{t('Remove', 'إزالة')}</button>
                    </div>
                ))}
                <button type="button" className="account-secondary self-start" disabled={mutation.isPending || form.features.length >= 100}
                    onClick={() => set('features', [...form.features, { feature_code: '', feature_limit: '' }])}>{t('Add benefit', 'إضافة ميزة')}</button>
                <label>{t('Reason for revision', 'سبب التعديل')}
                    <textarea className="account-field" required maxLength={500} value={form.reason} onChange={e => set('reason', e.target.value)} />
                </label>
                {mutation.isError && <div role="alert" className="text-red-700">{mutation.error?.response?.status === 409
                    ? t('Another revision was saved. Close and reopen the latest plan before editing.', 'تم حفظ تعديل آخر. أغلق المحرر وافتح أحدث نسخة من الباقة.')
                    : mutation.error?.response?.data?.message || t('Unable to save plan.', 'تعذر حفظ الباقة.')}</div>}
                {mutation.isSuccess && <p role="status" className="text-green-700">{t('Plan saved.', 'تم حفظ الباقة.')}</p>}
                <button type="submit" className="account-primary" disabled={mutation.isPending || !form.reason.trim() || !form.revision}>{t('Save revision', 'حفظ التعديل')}</button>
            </form>
            <h4 className="font-semibold">{t('Revision history', 'سجل التعديلات')}</h4>
            {history.isError && <p role="alert">{t('History unavailable.', 'تعذر تحميل السجل.')}</p>}
            {history.isPending && <p role="status">{t('Loading…', 'جار التحميل…')}</p>}
            {history.isSuccess && !history.data?.data?.length && <p>{t('No recorded revisions.', 'لا توجد تعديلات مسجلة.')}</p>}
            {(history.data?.data || []).map(event => (
                <article key={event.id} className="rounded-xl border p-3 text-sm">
                    <p className="font-semibold">{event.metadata?.reason || event.action}</p>
                    <p>{event.created_at} · {t('Actor', 'المستخدم')}: {event.actor_user_id ?? '—'}</p>
                    <p>{event.old_values ? formatMinor(event.old_values.price_minor, event.old_values.currency, event.old_values.currency_decimals) : '—'} → {formatMinor(event.new_values?.price_minor, event.new_values?.currency, event.new_values?.currency_decimals)}</p>
                    <p>{t('Benefits', 'المزايا')}: {event.old_values?.features?.length ?? 0} → {event.new_values?.features?.length ?? 0}</p>
                </article>
            ))}
            <div className="flex items-center justify-between">
                <button type="button" className="account-secondary" disabled={page <= 1} onClick={() => setPage(p => p - 1)}>{t('Previous', 'السابق')}</button>
                <span>{page} / {history.data?.last_page || 1}</span>
                <button type="button" className="account-secondary" disabled={page >= (history.data?.last_page || 1)} onClick={() => setPage(p => p + 1)}>{t('Next', 'التالي')}</button>
            </div>
        </section>
    );
}
