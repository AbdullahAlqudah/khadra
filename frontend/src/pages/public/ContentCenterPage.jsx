import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { BookOpen, Megaphone, HelpCircle, Leaf } from 'lucide-react';
import { platformService } from '../../services/platformService';

const tabs = [
    ['entries', 'Articles & news', 'المقالات والأخبار', BookOpen],
    ['faqs', 'FAQs', 'الأسئلة الشائعة', HelpCircle],
    ['announcements', 'Announcements', 'الإعلانات', Megaphone],
    ['campaigns', 'Campaigns', 'الحملات', Leaf],
];

export default function ContentCenterPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const [resource, setResource] = useState('entries');
    const [page, setPage] = useState(1);
    const [slug, setSlug] = useState(null);

    const records = useQuery({
        queryKey: ['public-content', resource, page],
        queryFn: () => platformService.publicList(resource, page),
    });

    const article = useQuery({
        queryKey: ['public-article', slug],
        queryFn: () => platformService.article(slug),
        enabled: Boolean(slug),
    });

    return (
        <main className="mx-auto max-w-7xl space-y-8 p-6" dir={ar ? 'rtl' : 'ltr'}>
            <header className="rounded-3xl bg-green-950 p-10 text-white">
                <BookOpen size={46} />

                <h1 className="mt-4 text-4xl font-bold">
                    {t('Khadra Knowledge & Community', 'خضراء للمعرفة والمجتمع')}
                </h1>

                <p className="mt-3 text-green-100">
                    {t(
                        'Discover agricultural news, educational content and community initiatives.',
                        'اكتشف الأخبار الزراعية والمحتوى التوعوي والمبادرات المجتمعية.'
                    )}
                </p>
            </header>

            <nav className="flex flex-wrap gap-3">
                {tabs.map(([key, en, arabic, Icon]) => (
                    <button
                        key={key}
                        className={resource === key
                            ? 'account-primary'
                            : 'account-secondary'}
                        onClick={() => {
                            setResource(key);
                            setPage(1);
                            setSlug(null);
                        }}
                    >
                        <Icon size={18} />
                        {t(en, arabic)}
                    </button>
                ))}
            </nav>

            {slug ? (
                <article className="account-panel account-stack">
                    <button
                        className="account-secondary"
                        onClick={() => setSlug(null)}
                    >
                        {t('Back to articles', 'العودة للمقالات')}
                    </button>

                    {article.isPending && (
                        <p>{t('Loading...', 'جاري التحميل...')}</p>
                    )}

                    {article.isError && (
                        <p>{t('Article unavailable.', 'المقال غير متاح.')}</p>
                    )}

                    {article.data && (
                        <>
                            <h2 className="text-3xl font-bold">
                                {ar ? article.data.title_ar : article.data.title_en}
                            </h2>

                            <p className="whitespace-pre-wrap break-words leading-relaxed">
                                {ar ? article.data.body_ar : article.data.body_en}
                            </p>
                        </>
                    )}
                </article>
            ) : (
                <>
                    {records.isPending && (
                        <p>{t('Loading...', 'جاري التحميل...')}</p>
                    )}

                    {records.isError && (
                        <p>{t('Content unavailable.', 'المحتوى غير متاح.')}</p>
                    )}

                    <section className="grid gap-5 md:grid-cols-2">
                        {(records.data?.data || []).map(record => (
                            <article key={record.public_id} className="account-panel account-stack">
                                <h2 className="text-xl font-bold">
                                    {resource === 'faqs'
                                        ? (ar ? record.question_ar : record.question_en)
                                        : (ar ? record.title_ar : record.title_en)}
                                </h2>

                                <p className="whitespace-pre-wrap break-words leading-relaxed">
                                    {resource === 'faqs'
                                        ? (ar ? record.answer_ar : record.answer_en)
                                        : resource === 'entries'
                                            ? (ar ? record.summary_ar : record.summary_en)
                                            : (ar ? record.body_ar : record.body_en)}
                                </p>

                                {resource === 'entries' && (
                                    <button
                                        className="account-primary"
                                        onClick={() => setSlug(record.slug)}
                                    >
                                        {t('Read more', 'اقرأ المزيد')}
                                    </button>
                                )}
                            </article>
                        ))}
                    </section>

                    {records.isSuccess && !records.data?.data?.length && (
                        <p>{t('No published content yet.', 'لا يوجد محتوى منشور حالياً.')}</p>
                    )}

                    <div className="flex justify-between">
                        <button
                            className="account-secondary"
                            disabled={page <= 1}
                            onClick={() => setPage(page - 1)}
                        >
                            {t('Previous', 'السابق')}
                        </button>

                        <span>{page} / {records.data?.last_page || 1}</span>

                        <button
                            className="account-secondary"
                            disabled={page >= (records.data?.last_page || 1)}
                            onClick={() => setPage(page + 1)}
                        >
                            {t('Next', 'التالي')}
                        </button>
                    </div>
                </>
            )}
        </main>
    );
}