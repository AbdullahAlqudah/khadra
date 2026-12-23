import { useRef, useState } from 'react';
import {
    useQuery,
    useMutation,
    useQueryClient,
} from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import {
    Bot,
    Camera,
    MessageSquare,
    Archive,
    Upload,
} from 'lucide-react';
import { aiService } from '../../services/aiService';
import DiagnosisAnalysisPanel from '../../components/ai/DiagnosisAnalysisPanel';
import '../../styles/ai-diagnosis.css';

export default function AgriculturalAiPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const client = useQueryClient();

    const [tab, setTab] = useState('chat');
    const [title, setTitle] = useState('');
    const [conversation, setConversation] = useState(null);
    const [message, setMessage] = useState('');
    const [chatConsent, setChatConsent] = useState(null);
    const chatRequest = useRef(null);
    const [canRestartChat, setCanRestartChat] = useState(false);
    const [image, setImage] = useState(null);
    const [selectedDiagnosis, setSelectedDiagnosis] = useState(null);
    const [fileRevision, setFileRevision] = useState(0);
    const [symptoms, setSymptoms] = useState('');
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const [chatPage, setChatPage] = useState(1);
    const [diagnosisPage, setDiagnosisPage] = useState(1);

    const status = useQuery({
        queryKey: ['ai-status'],
        queryFn: aiService.status,
        retry: false,
    });

    const conversations = useQuery({
        queryKey: ['ai-conversations', chatPage],
        queryFn: () => aiService.conversations(chatPage),
        enabled: status.isSuccess && tab === 'chat',
    });

    const messages = useQuery({
        queryKey: ['ai-messages', conversation],
        queryFn: () => aiService.messages(conversation),
        enabled: Boolean(conversation) && tab === 'chat',
    });

    const diagnoses = useQuery({
        queryKey: ['ai-diagnoses', diagnosisPage],
        queryFn: () => aiService.diagnoses(diagnosisPage),
        enabled: status.isSuccess && tab === 'diagnosis',
    });

    const mutation = useMutation({
        mutationFn: (action) => action(),

        onSuccess: () => {
            setError('');
            setNotice(t('Saved successfully.', 'تم الحفظ بنجاح.'));

            client.invalidateQueries({ queryKey: ['ai-conversations'] });
            client.invalidateQueries({ queryKey: ['ai-messages'] });
            client.invalidateQueries({ queryKey: ['ai-diagnoses'] });
            client.invalidateQueries({ queryKey: ['ai-status'] });
        },

        onError: (exception) => {
            const data = exception.response?.data;
            client.invalidateQueries({ queryKey: ['ai-status'] });
            client.invalidateQueries({ queryKey: ['ai-messages'] });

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

    const createConversation = (event) => {
        event.preventDefault();

        run(async () => {
            const created = await aiService.createConversation({
                title,
                language: ar ? 'ar' : 'en',
            });

            setConversation(created.public_id);
            setChatConsent(null);
            setCanRestartChat(false);
            setTitle('');
        });
    };

    const consentContext = conversation && status.data?.provider
        ? conversation + ':' + status.data.provider + ':' + status.data.chat_consent_version : null;

    const send = (event) => {
        event.preventDefault();
        if (!consentContext || chatConsent !== consentContext || mutation.isPending || !message.trim()) return;

        if (!chatRequest.current || chatRequest.current.context !== consentContext
            || chatRequest.current.message !== message.trim()) {
            chatRequest.current = { context: consentContext, message: message.trim(), key: crypto.randomUUID() };
        }
        const payload = {
            message: chatRequest.current.message,
            request_key: chatRequest.current.key,
            consent: true,
            confirmed_provider: status.data.provider,
            consent_version: status.data.chat_consent_version,
        };
        setCanRestartChat(false);
        run(async () => {
            try {
                await aiService.send(conversation, payload);
                chatRequest.current = null;
                setMessage('');
                setChatConsent(null);
            } catch (error) {
                setCanRestartChat(true);
                throw error;
            }
        });
    };

    const upload = (event) => {
        event.preventDefault();

        if (!image) return;
        if (image.size > 5 * 1024 * 1024) {
            setError(t('Maximum image size is 5 MB.', 'الحد الأقصى لحجم الصورة 5 ميغابايت.'));
            return;
        }

        const form = new FormData();

        form.append('image', image);
        form.append('symptoms', symptoms);
        form.append('language', ar ? 'ar' : 'en');

        run(async () => {
            const saved = await aiService.createDiagnosis(form);
            setSelectedDiagnosis(saved.public_id);
            setFileRevision(value => value + 1);
            setImage(null);
            setSymptoms('');
            setDiagnosisPage(1);
        });
    };

    return (
        <main
            dir={ar ? 'rtl' : 'ltr'}
            className="mx-auto max-w-7xl space-y-6 px-4 py-10"
        >
            <section className="rounded-3xl bg-green-950 p-10 text-white">
                <Bot size={48} />

                <h1 className="mt-4 text-4xl font-bold">
                    {t('Khadra AI', 'خضراء AI')}
                </h1>

                <p className="mt-3 text-green-100">
                    {t(
                        'Agricultural assistant and plant image analysis.',
                        'المساعد الزراعي وتحليل صور النباتات.'
                    )}
                </p>
            </section>

            {status.isPending && (
                <p>{t('Loading...', 'جاري التحميل...')}</p>
            )}

            {status.isError && (
                <p role="alert" className="account-panel">
                    {status.error?.response?.status === 401
                        ? t('Please sign in first.', 'يرجى تسجيل الدخول أولاً.')
                        : t('Unable to load AI services.', 'تعذر تحميل خدمات الذكاء الاصطناعي.')}
                </p>
            )}

            {status.isSuccess && (
                <>
                    {!status.data.available && (
                        <section className="rounded-xl bg-amber-50 p-4 text-amber-900">
                            {t(
                                'The AI infrastructure is ready for configuration. Model responses and image diagnosis are currently unavailable.',
                                'البنية التحتية جاهزة للإعداد. إجابات النموذج وتشخيص الصور غير متاحين حالياً.'
                            )}
                        </section>
                    )}

                    <div className="flex flex-wrap gap-3">
                        <button
                            className={tab === 'chat' ? 'account-primary' : 'account-secondary'}
                            onClick={() => setTab('chat')}
                        >
                            <MessageSquare size={18} />
                            {t('AI Assistant', 'المساعد الزراعي')}
                        </button>

                        <button
                            className={tab === 'diagnosis' ? 'account-primary' : 'account-secondary'}
                            onClick={() => setTab('diagnosis')}
                        >
                            <Camera size={18} />
                            {t('Plant diagnosis', 'تشخيص النباتات')}
                        </button>
                    </div>

                    {error && <p role="alert" className="text-red-600">{error}</p>}
                    {notice && <p role="status" className="text-green-700">{notice}</p>}

                    {tab === 'chat' ? (
                        <div className="grid gap-5 lg:grid-cols-[300px_1fr]">
                            <aside className="account-panel account-stack">
                                <form className="account-stack" onSubmit={createConversation}>
                                    <input
                                        className="account-field"
                                        placeholder={t('Conversation title', 'عنوان المحادثة')}
                                        value={title}
                                        maxLength={150}
                                        required
                                        onChange={(event) => setTitle(event.target.value)}
                                    />

                                    <button
                                        className="account-primary"
                                        disabled={mutation.isPending}
                                    >
                                        {t('New conversation', 'محادثة جديدة')}
                                    </button>
                                </form>

                                {conversations.isError && (
                                    <p>{t('Could not load conversations.', 'تعذر تحميل المحادثات.')}</p>
                                )}

                                {(conversations.data?.data || []).map((row) => (
                                    <div key={row.public_id} className="rounded-xl border p-3">
                                        <button
                                            className="w-full text-start font-semibold"
                                            disabled={mutation.isPending}
                                            onClick={() => {
                                                setConversation(row.public_id);
                                                setChatConsent(null);
                                                setCanRestartChat(false);
                                            }}
                                        >
                                            {row.title}
                                        </button>

                                        <p className="text-xs opacity-60">{row.status}</p>

                                        {row.status === 'active' && (
                                            <button
                                                className="mt-2 flex items-center gap-2 text-sm"
                                                disabled={mutation.isPending}
                                                onClick={() => run(() => aiService.archive(row.public_id))}
                                            >
                                                <Archive size={14} />
                                                {t('Archive', 'أرشفة')}
                                            </button>
                                        )}
                                    </div>
                                ))}

                                <div className="flex justify-between">
                                    <button
                                        disabled={chatPage <= 1}
                                        onClick={() => setChatPage(chatPage - 1)}
                                    >
                                        {t('Previous', 'السابق')}
                                    </button>

                                    <button
                                        disabled={chatPage >= (conversations.data?.last_page || 1)}
                                        onClick={() => setChatPage(chatPage + 1)}
                                    >
                                        {t('Next', 'التالي')}
                                    </button>
                                </div>
                            </aside>

                            <section className="account-panel account-stack">
                                <h2 className="text-xl font-bold">
                                    {t('Agricultural Assistant', 'المساعد الزراعي')}
                                </h2>

                                <div className="min-h-64 space-y-3">
                                    {!conversation && (
                                        <p>{t('Select a conversation.', 'اختر محادثة.')}</p>
                                    )}

                                    {messages.isError && (
                                        <p>{t('Unable to load messages.', 'تعذر تحميل الرسائل.')}</p>
                                    )}

                                    {[...(messages.data?.data || [])].reverse().map((row) => (
                                        <article
                                            key={row.public_id}
                                            className="rounded-xl bg-green-50 p-4 text-gray-900"
                                        >
                                            <strong>{row.role}</strong>
                                            <p className="whitespace-pre-wrap">{row.content}</p>
                                        </article>
                                    ))}
                                </div>

                                <form className="account-stack" onSubmit={send}>
                                    {status.data.allowance && (
                                        <p className="rounded-xl border border-green-200 bg-green-50 p-3 text-sm text-green-950" role="status">
                                            {t('Chat requests remaining:', 'طلبات المحادثة المتبقية:')} {status.data.allowance.chat.remaining}
                                            {' / '}{status.data.allowance.chat.daily_limit} {t('per rolling 24 hours (subscription limits may also apply).', 'خلال 24 ساعة متحركة (قد تنطبق حدود الاشتراك أيضاً).')}
                                            {!status.data.allowance.platform_available && <span className="block">{t('Platform limit reached. Try again later.', 'تم بلوغ حد المنصة، حاول لاحقاً.')}</span>}
                                        </p>
                                    )}
                                    <textarea
                                        className="account-field"
                                        rows={4}
                                        maxLength={4000}
                                        value={message}
                                        disabled={!status.data.available || !conversation || mutation.isPending}
                                        placeholder={t('Ask an agricultural question...', 'اسأل سؤالاً زراعياً...')}
                                        onChange={(event) => {
                                            setMessage(event.target.value);
                                            setChatConsent(null);
                                            setCanRestartChat(false);
                                        }}
                                    />
                                    {consentContext && (
                                        <label className="flex items-start gap-2 rounded-xl border p-3 text-sm">
                                            <input type="checkbox" checked={chatConsent === consentContext}
                                                disabled={mutation.isPending || !message.trim()}
                                                onChange={event => setChatConsent(event.target.checked ? consentContext : null)} />
                                            <span>
                                                {t('I consent to sending this message, recent conversation history and related public agricultural knowledge to', 'أوافق على إرسال هذه الرسالة وسجل المحادثة الأخير والمعرفة الزراعية العامة ذات الصلة إلى')} <strong>{status.data.provider}</strong>.
                                                {' '}{t('Do not include personal or confidential information.', 'لا تدرج معلومات شخصية أو سرية.')}
                                            </span>
                                        </label>
                                    )}
                                    {canRestartChat && (
                                        <div className="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                                            <p>{t('Check your conversation before starting a new attempt. Sending again with the same request does not repeat a provider call.', 'تحقق من المحادثة قبل بدء محاولة جديدة. إعادة الإرسال بنفس الطلب لا تكرر الاتصال بالمزود.')}</p>
                                            <button type="button" className="account-secondary mt-2" disabled={mutation.isPending}
                                                onClick={() => {
                                                    chatRequest.current = null;
                                                    setChatConsent(null);
                                                    setCanRestartChat(false);
                                                }}>{t('Prepare new attempt', 'تهيئة محاولة جديدة')}</button>
                                        </div>
                                    )}

                                    <button
                                        className="account-primary"
                                        disabled={
                                            !status.data.available ||
                                            !conversation ||
                                            !message.trim() ||
                                            !consentContext ||
                                            chatConsent !== consentContext ||
                                            ((!status.data.allowance?.platform_available || status.data.allowance?.chat?.remaining === 0) && !canRestartChat) ||
                                            mutation.isPending
                                        }
                                    >
                                        {t('Send', 'إرسال')}
                                    </button>
                                </form>
                            </section>
                        </div>
                    ) : (
                        <>
                            <section className="account-panel account-stack">
                                <h2 className="text-xl font-bold">
                                    {t('Upload plant image', 'رفع صورة النبات')}
                                </h2>

                                <p className="text-sm opacity-70">
                                    {t(
                                        'Images are stored privately without metadata. Save a request, then choose whether to send it to the AI provider for a preliminary assessment.',
                                        'تُخزن الصور الجديدة بشكل خاص بعد إزالة بياناتها الوصفية. احفظ الطلب ثم اختر إرسال الصورة لمزود الذكاء الاصطناعي لإجراء تقييم أولي.'
                                    )}
                                </p>

                                <form className="account-stack" onSubmit={upload}>
                                    <input
                                        className="account-field"
                                        key={fileRevision}
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        required
                                        onChange={(event) => setImage(event.target.files?.[0] || null)}
                                    />

                                    <label>{t('Plant, symptoms, watering and recent changes (optional)', 'النبات والأعراض والري والتغيرات الأخيرة (اختياري)')}</label>
                                    <textarea
                                        className="account-field"
                                        rows={4}
                                        maxLength={4000}
                                        placeholder={t('Describe plant symptoms', 'صف أعراض النبات')}
                                        value={symptoms}
                                        onChange={(event) => setSymptoms(event.target.value)}
                                    />

                                    <button
                                        className="account-primary"
                                        disabled={!image || mutation.isPending}
                                    >
                                        <Upload size={18} />
                                        {t('Save diagnosis request', 'حفظ طلب التشخيص')}
                                    </button>
                                </form>
                            </section>

                            <section className="account-panel account-stack">
                                <h2 className="text-xl font-bold">
                                    {t('Diagnosis history', 'سجل التشخيصات')}
                                </h2>

                                {diagnoses.isError && (
                                    <p>{t('Could not load history.', 'تعذر تحميل السجل.')}</p>
                                )}

                                {(diagnoses.data?.data || []).map((row) => (
                                    <article key={row.public_id} className="rounded-xl border p-4">
                                        <p>{row.symptoms || t('Plant image request', 'طلب تحليل صورة نبات')}</p>
                                        <p>{({
                                            awaiting_provider: t('Ready for analysis', 'جاهز للتحليل'),
                                            processing: t('Processing', 'قيد التحليل'),
                                            completed: t('Preliminary result ready', 'التقييم الأولي جاهز'),
                                            analysis_failed: t('Analysis incomplete', 'لم يكتمل التحليل'),
                                        })[row.status] || row.status}</p>
                                        <button type="button" className="account-secondary"
                                            aria-expanded={selectedDiagnosis === row.public_id}
                                            onClick={() => setSelectedDiagnosis(selectedDiagnosis === row.public_id ? null : row.public_id)}>
                                            {selectedDiagnosis === row.public_id ? t('Close details', 'إغلاق التفاصيل') : t('Open request', 'فتح الطلب')}
                                        </button>
                                        {selectedDiagnosis === row.public_id && (
                                            <DiagnosisAnalysisPanel key={row.public_id + (status.data.provider || '')}
                                                id={row.public_id} ar={ar} provider={status.data} />
                                        )}
                                    </article>
                                ))}

                                <div className="flex justify-between">
                                    <button
                                        disabled={diagnosisPage <= 1}
                                        onClick={() => setDiagnosisPage(diagnosisPage - 1)}
                                    >
                                        {t('Previous', 'السابق')}
                                    </button>

                                    <button
                                        disabled={diagnosisPage >= (diagnoses.data?.last_page || 1)}
                                        onClick={() => setDiagnosisPage(diagnosisPage + 1)}
                                    >
                                        {t('Next', 'التالي')}
                                    </button>
                                </div>
                            </section>
                        </>
                    )}
                </>
            )}
        </main>
    );
}