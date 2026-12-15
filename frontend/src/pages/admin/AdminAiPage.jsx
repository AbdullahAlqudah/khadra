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