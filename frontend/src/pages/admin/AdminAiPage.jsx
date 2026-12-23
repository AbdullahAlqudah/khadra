import { useQuery } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Bot, MessageSquare, Camera, Activity } from 'lucide-react';
import { aiService } from '../../services/aiService';

export default function AdminAiPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const query = useQuery({
        queryKey: ['admin-ai-overview'],
        queryFn: aiService.overview,
        retry: false,
    });

    if (query.isPending) {
        return <p>{t('Loading...', 'جاري التحميل...')}</p>;
    }

    if (query.isError) {
        return (
            <p role="alert">
                {query.error?.response?.data?.message ||
                    t('Access unavailable.', 'الوصول غير متاح.')}
            </p>
        );
    }

    const data = query.data;

    return (
        <div className="account-stack" dir={ar ? 'rtl' : 'ltr'}>
            <section className="account-panel">
                <Bot size={32} className="text-green-600" />

                <h1 className="text-2xl font-bold">
                    {t('AI Management', 'إدارة الذكاء الاصطناعي')}
                </h1>

                <p>
                    {data.provider.available
                        ? t('Provider available', 'النموذج متاح')
                        : t('Provider not configured', 'لم يتم إعداد النموذج')}
                </p>
            </section>

            <div className="grid gap-4 md:grid-cols-3">
                {[
                    [Bot, data.conversations, 'Conversations', 'المحادثات'],
                    [MessageSquare, data.messages, 'Messages', 'الرسائل'],
                    [Camera, data.diagnoses, 'Diagnosis requests', 'طلبات التشخيص'],
                ].map(([Icon, total, en, arabic]) => (
                    <section key={en} className="account-panel">
                        <Icon size={24} className="text-green-600" />
                        <p>{t(en, arabic)}</p>
                        <strong className="text-3xl">{total}</strong>
                    </section>
                ))}
            </div>

            <section className="account-panel account-stack">
                <h2 className="text-xl font-bold">
                    {t('Diagnosis statuses', 'حالات التشخيص')}
                </h2>

                {data.diagnosis_statuses.map((row) => (
                    <div key={row.status} className="flex justify-between border-b py-2">
                        <span>{row.status}</span>
                        <strong>{row.total}</strong>
                    </div>
                ))}
            </section>

            {data.diagnosis_execution && (
                <section className="account-panel account-stack">
                    <h2 className="text-xl font-bold">{t('Image analysis control', 'رقابة تحليل الصور')}</h2>
                    <div className="grid gap-3 sm:grid-cols-3">
                        <div>{t('Last 24h attempts', 'محاولات آخر 24 ساعة')}: <strong>{data.diagnosis_execution.attempts_last_24h}</strong></div>
                        <div>{t('Stale attempts', 'محاولات متوقفة')}: <strong>{data.diagnosis_execution.stale_running}</strong></div>
                        <div>{t('Daily limit per user', 'الحد اليومي للمستخدم')}: <strong>{data.diagnosis_execution.daily_limit}</strong></div>
                    </div>
                    {data.diagnosis_execution.statuses.map(row => (
                        <div key={row.status} className="flex justify-between border-b py-2">
                            <span>{({ running: t('Running', 'قيد التنفيذ'), completed: t('Completed', 'مكتملة'), failed: t('Failed', 'غير مكتملة') })[row.status] || row.status}</span>
                            <strong>{row.total}</strong>
                        </div>
                    ))}
                    <p>{t('The overview does not expose private photographs or user symptoms.', 'لا تعرض لوحة الرقابة الصور الخاصة أو أعراض المستخدمين.')}</p>
                </section>
            )}

            {data.request_budget && (
                <section className="account-panel account-stack">
                    <h2 className="text-xl font-bold">{t('Provider request budget · rolling 24 hours', 'ميزانية طلبات المزود · آخر 24 ساعة')}</h2>
                    <div className="grid gap-3 sm:grid-cols-3">
                        {[
                            [t('Chat attempts', 'محاولات المحادثة'), data.request_budget.chat_attempts],
                            [t('Diagnosis attempts', 'محاولات التشخيص'), data.request_budget.diagnosis_attempts],
                            [t('Remaining platform allowance', 'المتبقي للمنصة'), data.request_budget.remaining],
                        ].map(([label, value]) => (
                            <div key={label} className="rounded-xl border p-3"><p>{label}</p><strong className="text-2xl">{value}</strong></div>
                        ))}
                    </div>
                    <p className="text-sm opacity-70">{t('Request ceiling:', 'سقف الطلبات:')} {data.request_budget.limit}. {t('Attempts include failed calls; this is not a monetary spending cap.', 'تحتسب المحاولات الفاشلة؛ هذا ليس سقف إنفاق مالي.')}</p>
                </section>
            )}
            <section className="account-panel account-stack">
                <h2 className="text-xl font-bold">{t('Provider-reported tokens · 30 days', 'الرموز المبلغة من المزود · 30 يوماً')}</h2>
                <p className="text-sm opacity-70">{t('Reported successful responses only. Missing usage and additional billing categories are not estimated.', 'الردود الناجحة المبلغة فقط. لا نقدر الاستخدام المفقود أو فئات الفوترة الإضافية.')}</p>
                {(data.reported_usage || []).length === 0 && <p>{t('No reported usage yet.', 'لا يوجد استخدام مبلغ عنه بعد.')}</p>}
                {(data.reported_usage || []).map(row => (
                    <div key={row.provider + ':' + row.operation} className="rounded-xl border p-3">
                        <strong>{row.provider} · {row.operation === 'chat' ? t('Chat', 'المحادثة') : t('Diagnosis', 'التشخيص')}</strong>
                        <p>{t('Input tokens', 'رموز الإدخال')}: {row.input_tokens ?? '—'} ({row.input_reports}/{row.completed})</p>
                        <p>{t('Response tokens', 'رموز الاستجابة')}: {row.output_tokens ?? '—'} ({row.output_reports}/{row.completed})</p>
                    </div>
                ))}
            </section>
            <section className="account-panel account-stack">
                <h2 className="flex items-center gap-2 text-xl font-bold">
                    <Activity size={20} />
                    {t('Usage - last 30 days', 'الاستخدام خلال آخر 30 يوماً')}
                </h2>

                {data.operations.map((row) => (
                    <div
                        key={`${row.operation}-${row.status}`}
                        className="flex justify-between border-b py-2"
                    >
                        <span>{row.operation} - {row.status}</span>
                        <strong>{row.total}</strong>
                    </div>
                ))}
            </section>
        </div>
    );
}