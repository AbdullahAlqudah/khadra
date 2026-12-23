import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { aiService } from '../../services/aiService';

const statusLabels = {
    awaiting_provider: ['Ready for analysis', 'جاهز للتحليل'],
    processing: ['Analysis in progress', 'التحليل قيد التنفيذ'],
    completed: ['Preliminary assessment ready', 'التقييم الأولي جاهز'],
    analysis_failed: ['Analysis not completed', 'لم يكتمل التحليل'],
};
const assessmentLabels = {
    possible_issue: ['Possible plant issue', 'مشكلة نباتية محتملة'],
    no_visible_issue: ['No obvious visible symptoms', 'لا توجد أعراض ظاهرة بوضوح'],
    uncertain: ['Uncertain assessment', 'تقييم غير حاسم'],
    insufficient_image: ['Insufficient image evidence', 'الصورة غير كافية للتقييم'],
};

function PrivateImage({ id, ar }) {
    const [src, setSrc] = useState('');
    const [failed, setFailed] = useState(false);
    useEffect(() => {
        let active = true;
        let url;
        aiService.image(id).then(blob => {
            if (!active) return;
            url = URL.createObjectURL(blob);
            setSrc(url);
        }).catch(() => { if (active) setFailed(true); });
        return () => {
            active = false;
            if (url) URL.revokeObjectURL(url);
        };
    }, [id]);
    return src
        ? <img className="kh-ai-photo" src={src} alt={ar ? 'صورة النبات المرفوعة' : 'Uploaded plant photograph'} />
        : <p>{failed ? (ar ? 'الصورة غير متاحة' : 'Image unavailable') : (ar ? 'تحميل الصورة...' : 'Loading image...')}</p>;
}

export function DiagnosisAssessment({ result, ar }) {
    const t = (en, arabic) => ar ? arabic : en;
    if (!result || !Object.hasOwn(assessmentLabels, result.assessment)) return null;
    return (
        <section className="kh-ai-assessment">
            <h3>{t(...assessmentLabels[result.assessment])}</h3>
            <p className="kh-ai-caution" role="note">{t(
                'AI assessment only, not a confirmed diagnosis or treatment plan. Consult a qualified agricultural expert. Do not use pesticides based on this result.',
                'هذا تقييم آلي أولي وليس تشخيصاً مؤكداً أو خطة علاج. استشر مختصاً زراعياً ولا تستخدم مبيدات اعتماداً على هذه النتيجة.'
            )}</p>
            <div className="kh-ai-evidence">
                {[
                    ['observations', 'Visible observations', 'الملاحظات الظاهرة'],
                    ['possible_causes', 'Possible causes', 'الأسباب المحتملة'],
                    ['next_steps', 'Suggested next steps', 'الخطوات المقترحة'],
                    ['missing_information', 'Information still needed', 'المعلومات اللازمة'],
                ].map(([key, en, arabic]) => (
                    <section key={key}>
                        <h4>{t(en, arabic)}</h4>
                        {Array.isArray(result[key]) && result[key].length > 0
                            ? <ul>{result[key].map((item, index) => <li key={index}>{item}</li>)}</ul>
                            : <p>{t('None identified', 'لم يتم تحديد عناصر')}</p>}
                    </section>
                ))}
            </div>
            {Array.isArray(result.knowledge_references) && result.knowledge_references.length > 0 && (
                <section>
                    <h4>{t('Related verified knowledge (not diagnosis evidence)', 'معرفة مراجعة ذات صلة (ليست إثباتاً للتشخيص)')}</h4>
                    <ul>{result.knowledge_references.map((item, index) => <li key={index}>{item.title}</li>)}</ul>
                </section>
            )}
        </section>
    );
}

export default function DiagnosisAnalysisPanel({ id, ar, provider }) {
    const t = (en, arabic) => ar ? arabic : en;
    const client = useQueryClient();
    const [consent, setConsent] = useState(false);
    const [error, setError] = useState('');
    const detail = useQuery({
        queryKey: ['ai-diagnosis-detail', id],
        queryFn: () => aiService.diagnosis(id),
        refetchInterval: query => query.state.data?.status === 'processing' ? 5000 : false,
        retry: false,
    });
    const attempts = useQuery({
        queryKey: ['ai-diagnosis-attempts', id],
        queryFn: () => aiService.attempts(id),
        refetchInterval: detail.data?.status === 'processing' ? 5000 : false,
        retry: false,
    });
    const row = detail.data;
    const running = row?.status === 'processing';
    const newest = attempts.data?.[0];
    const stale = running && newest?.started_at && row?.analysis_retry_available;
    const available = provider?.available && provider?.supports_images
        && ['openai', 'gemini'].includes(provider.provider);
    const count = row?.attempts_count ?? attempts.data?.length ?? 0;
    const maxAttempts = provider?.diagnosis_attempt_limit ?? 3;
    const allowed = ['awaiting_provider', 'analysis_failed'].includes(row?.status) || stale;
    const request = useMutation({
        mutationFn: () => aiService.analyze(id, {
            consent: true,
            confirmed_provider: provider.provider,
            consent_version: provider.diagnosis_consent_version,
        }),
        onMutate: () => setError(''),
        onError: e => setError(e.response?.data?.message || t(
            'Analysis did not return. Refresh the request status before retrying.',
            'لم تصل نتيجة التحليل. حدّث حالة الطلب قبل إعادة المحاولة.'
        )),
        onSettled: () => {
            setConsent(false);
            client.invalidateQueries({ queryKey: ['ai-diagnosis-detail', id] });
            client.invalidateQueries({ queryKey: ['ai-diagnosis-attempts', id] });
            client.invalidateQueries({ queryKey: ['ai-diagnoses'] });
            client.invalidateQueries({ queryKey: ['ai-status'] });
        },
    });

    if (detail.isPending) return <p>{t('Loading request...', 'تحميل الطلب...')}</p>;
    if (detail.isError) return <p role="alert">{t('Request unavailable.', 'الطلب غير متاح.')}</p>;

    return (
        <div className="kh-ai-detail">
            <div className="kh-ai-summary">
                <PrivateImage key={id} id={id} ar={ar} />
                <div>
                    <p className="kh-ai-state" role="status">{statusLabels[row.status] ? t(...statusLabels[row.status]) : row.status}</p>
                    <p>{row.symptoms || t('No additional symptoms provided.', 'لم يتم إدخال أعراض إضافية.')}</p>
                    <p>{t('Analysis attempts', 'محاولات التحليل')}: {count}/{maxAttempts}</p>
                    {row.status !== 'completed' && !available && <p>{t('Image analysis requires a configured provider.', 'يحتاج تحليل الصور إلى إعداد مزود الذكاء الاصطناعي.')}</p>}
                    {stale && <p>{t('The previous attempt timed out. Refresh or retry if attempts remain.', 'انتهت مهلة المحاولة السابقة. حدّث الحالة أو أعد المحاولة إن بقيت محاولات.')}</p>}
                    {running && !stale && <p>{t('The request is running. Do not send it again.', 'الطلب قيد التنفيذ. لا تعد إرساله.')}</p>}
                    {allowed && available && count < maxAttempts && (
                        <>
                            <label className="kh-ai-consent">
                                <input type="checkbox" checked={consent} disabled={request.isPending}
                                    onChange={event => setConsent(event.target.checked)} />
                                {t(
                                    'I agree to send the plant image and entered symptoms to the configured AI provider for this attempt. Do not include people or personal information.',
                                    'أوافق على إرسال صورة النبات والأعراض المدخلة إلى مزود الذكاء الاصطناعي لهذه المحاولة. لا ترفق أشخاصاً أو معلومات شخصية.'
                                )} ({provider.provider})
                            </label>
                            <button type="button" className="account-primary"
                                disabled={!consent || request.isPending || attempts.isError || attempts.isPending}
                                onClick={() => request.mutate()}>
                                {request.isPending ? t('Analyzing...', 'جاري التحليل...') : t('Analyze image', 'تحليل الصورة')}
                            </button>
                        </>
                    )}
                    {row.status !== 'completed' && count >= maxAttempts && <p>{t('Attempt limit reached. Consult an expert.', 'تم بلوغ حد المحاولات. استشر مختصاً.')}</p>}
                    {error && <p role="alert">{error}</p>}
                    <button type="button" className="account-secondary"
                        onClick={() => { detail.refetch(); attempts.refetch(); }}
                        disabled={request.isPending}>{t('Refresh status', 'تحديث الحالة')}</button>
                </div>
            </div>
            {row.status === 'completed' && <DiagnosisAssessment result={row.result} ar={ar} />}
            {attempts.isError && <p role="alert">{t('Attempt history unavailable.', 'سجل المحاولات غير متاح.')}</p>}
            {!!attempts.data?.length && (
                <details>
                    <summary>{t('Analysis attempts', 'سجل محاولات التحليل')}</summary>
                    <ul>{attempts.data.map(item => <li key={item.attempt_no}>
                        #{item.attempt_no} — {({
                            running: t('Running', 'قيد التنفيذ'),
                            completed: t('Completed', 'مكتملة'),
                            failed: t('Failed', 'غير مكتملة'),
                        })[item.status] || item.status}
                    </li>)}</ul>
                </details>
            )}
        </div>
    );
}
