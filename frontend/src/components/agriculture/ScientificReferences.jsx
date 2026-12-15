import { BookOpen, ExternalLink } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { safeReferenceUrl } from '../../utils/encyclopediaRules';

export default function ScientificReferences({
    references = [],
    compact = false,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const sources = Array.isArray(references) ? references : [];

    return (
        <details
            className="kh-scientific-references"
            open={compact ? undefined : true}
        >
            <summary>
                <BookOpen size={18} aria-hidden="true" />

                {t('Scientific references', 'المراجع العلمية')}

                <span>({sources.length})</span>
            </summary>

            {!sources.length && (
                <p className="kh-plant-muted">
                    {t(
                        'No references available for this record.',
                        'لا توجد مراجع متاحة لهذا السجل.'
                    )}
                </p>
            )}

            {sources.map((source, index) => {
                const url = safeReferenceUrl(source.url);

                return (
                    <article
                        className="kh-scientific-source"
                        key={`${source.public_id || source.doi || source.title}-${index}`}
                    >
                        <strong>{source.title}</strong>

                        {source.authors && <p>{source.authors}</p>}
                        {source.publisher && <p>{source.publisher}</p>}
                        {source.published_on && <p>{source.published_on}</p>}

                        {source.page_reference && (
                            <p>
                                {t('Reference pages', 'الصفحات المرجعية')}: {source.page_reference}
                            </p>
                        )}

                        {source.doi && <p>DOI: {source.doi}</p>}

                        {url && (
                            <a
                                href={url}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                {t('Open source', 'فتح المصدر')}
                                <ExternalLink size={14} aria-hidden="true" />
                            </a>
                        )}
                    </article>
                );
            })}
        </details>
    );
}