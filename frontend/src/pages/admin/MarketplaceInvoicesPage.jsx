import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Receipt } from 'lucide-react';
import { invoiceService } from '../../services/invoiceService';
import InvoiceDocument from '../../components/finance/InvoiceDocument';

export default function MarketplaceInvoicesPage({ admin = false }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const client = useQueryClient();
    const [tab, setTab] = useState('');
    const [page, setPage] = useState(1);
    const [selected, setSelected] = useState(null);

    const records = useQuery({
        queryKey: ['marketplace-invoices', admin, tab, page],
        queryFn: () => invoiceService.list(admin, page, tab),
        retry: false,
        gcTime: 0,
    });

    const details = useQuery({
        queryKey: ['marketplace-invoice-details', admin, selected],
        queryFn: () => invoiceService.show(admin, selected),
        enabled: Boolean(selected),
        retry: false,
        gcTime: 0,
    });

    const mutation = useMutation({
        mutationFn: ({ id, credit }) => credit
            ? invoiceService.credit(id)
            : invoiceService.issue(id),
        onSuccess: (data) => {
            client.invalidateQueries({
                queryKey: ['marketplace-invoices'],
            });

            client.invalidateQueries({
                queryKey: ['marketplace-invoice-details'],
            });

            if (data.invoice?.public_id) {
                setSelected(data.invoice.public_id);
                setTab('');
                setPage(1);
            }
        },
    });

    function changeTab(next) {
        setTab(next);
        setPage(1);
        setSelected(null);
        mutation.reset();
    }

    function issue(id) {
        const credit = tab === 'eligible-returns';

        const confirmed = window.confirm(credit
            ? t('Issue this credit note?', 'إصدار الإشعار الدائن؟')
            : t('Issue this sales document?', 'إصدار مستند المبيعات؟'));

        if (confirmed) {
            mutation.mutate({ id, credit });
        }
    }

    return (
        <main className="account-stack" dir={ar ? 'rtl' : 'ltr'}>
            <section className="rounded-3xl bg-green-950 p-8 text-white print:hidden">
                <Receipt size={40} />
                <h1 className="mt-4 text-3xl font-bold">
                    {admin
                        ? t('Financial documents', 'المستندات المالية')
                        : t('My invoices', 'فواتيري')}
                </h1>
                <p className="mt-2 text-green-100">
                    {t(
                        'Sales documents and recorded credits.',
                        'مستندات المبيعات والإشعارات الدائنة.'
                    )}
                </p>
            </section>

            <section className="account-panel account-stack print:hidden">
                {admin && (
                    <div className="flex flex-wrap gap-2">
                        {[
                            ['', 'Issued documents', 'المستندات الصادرة'],
                            ['eligible-orders', 'Paid orders', 'الطلبات المدفوعة'],
                            ['eligible-returns', 'Refunded returns', 'المرتجعات المستردة'],
                        ].map(([key, en, arabic]) => (
                            <button
                                key={key}
                                disabled={mutation.isPending}
                                className={tab === key
                                    ? 'account-primary'
                                    : 'account-secondary'}
                                onClick={() => changeTab(key)}
                            >
                                {t(en, arabic)}
                            </button>
                        ))}
                    </div>
                )}

                {records.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}

                {records.isError && (
                    <p role="alert">
                        {t('Unable to load documents.', 'تعذر تحميل المستندات.')}
                    </p>
                )}

                {mutation.isError && (
                    <p role="alert" className="text-red-600">
                        {mutation.error?.response?.data?.errors?.invoice?.[0] ||
                            mutation.error?.response?.data?.message ||
                            t('Unable to issue document.', 'تعذر إصدار المستند.')}
                    </p>
                )}

                {mutation.isSuccess && (
                    <p role="status" className="text-green-700">
                        {t('Document issued.', 'تم إصدار المستند.')}
                    </p>
                )}

                {(records.data?.data || []).map((record) => (
                    <article
                        key={record.public_id}
                        className="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4"
                    >
                        <div>
                            <strong>
                                {record.document_number || record.public_id}
                            </strong>
                            <p>{record.currency}</p>
                            <p>
                                {record.issued_at ||
                                    record.captured_at ||
                                    record.decided_at}
                            </p>
                        </div>

                        {tab ? (
                            <button
                                className="account-primary"
                                disabled={mutation.isPending}
                                onClick={() => issue(record.public_id)}
                            >
                                {t('Issue document', 'إصدار المستند')}
                            </button>
                        ) : (
                            <button
                                className="account-secondary"
                                onClick={() => setSelected(record.public_id)}
                            >
                                {t('View document', 'عرض المستند')}
                            </button>
                        )}
                    </article>
                ))}

                {records.isSuccess && !records.data?.data?.length && (
                    <p>{t('No records found.', 'لا توجد سجلات.')}</p>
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
            </section>

            {selected && details.isFetching && (
                <p>{t('Loading document...', 'جاري تحميل المستند...')}</p>
            )}

            {selected && details.isError && (
                <p role="alert">
                    {t('Document unavailable.', 'المستند غير متاح.')}
                </p>
            )}

            {selected && details.isSuccess && !details.isFetching && (
                <InvoiceDocument data={details.data} />
            )}
        </main>
    );
}