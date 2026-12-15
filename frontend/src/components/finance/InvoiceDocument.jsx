import { formatMinor } from '../../utils/invoiceMoney.js';
import { useTranslation } from 'react-i18next';
import { Printer } from 'lucide-react';

export default function InvoiceDocument({ data }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const { invoice, lines, credit_notes: credits } = data;

    const money = (value) => formatMinor(
        value, invoice.currency, invoice.currency_decimals
    );

    return (
        <section className="account-panel account-stack">
            <button
                className="account-secondary print:hidden"
                onClick={() => window.print()}
            >
                <Printer size={18} />
                {t('Print document', 'طباعة المستند')}
            </button>

            <style>{`
                @media print {
                    body * { visibility: hidden !important; }
                    #khadra-invoice-print,
                    #khadra-invoice-print * {
                        visibility: visible !important;
                    }
                    #khadra-invoice-print {
                        position: absolute;
                        top: 0;
                        left: 0;
                        width: 100%;
                        background: white;
                        color: black;
                        padding: 20px;
                    }
                    #khadra-invoice-print tr {
                        break-inside: avoid;
                    }
                }
            `}</style>

            <article
                id="khadra-invoice-print"
                className="account-stack rounded-xl border p-6"
                dir={ar ? 'rtl' : 'ltr'}
            >
                <header className="flex flex-wrap justify-between gap-4">
                    <div>
                        <h2 className="text-3xl font-bold text-green-800">
                            KHADRA
                        </h2>
                        <p>{t('Marketplace', 'السوق الزراعي')}</p>
                    </div>

                    <div>
                        <h3 className="text-xl font-bold">
                            {t('Sales document', 'مستند المبيعات')}
                        </h3>
                        <p>{invoice.document_number}</p>
                        <p>{invoice.issued_at}</p>
                    </div>
                </header>

                <p className="rounded border border-amber-400 p-3 font-bold">
                    {t(
                        'SANDBOX - Internal document. Not a tax invoice.',
                        'مستند تجريبي داخلي - ليس فاتورة ضريبية.'
                    )}
                </p>

                <div className="grid gap-3 md:grid-cols-2">
                    <p>{t('Customer', 'العميل')}: {invoice.customer_number}</p>
                    <p>{t('Order', 'الطلب')}: {invoice.order_public_id}</p>
                    <p>{t('Payment provider', 'مزود الدفع')}: {invoice.provider}</p>
                    <p>{t('Paid at', 'تاريخ الدفع')}: {invoice.paid_at}</p>
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b">
                                {[
                                    'SKU',
                                    t('Product', 'المنتج'),
                                    t('Quantity', 'الكمية'),
                                    t('Unit price', 'سعر الوحدة'),
                                    t('Total', 'الإجمالي'),
                                ].map((heading) => (
                                    <th key={heading} className="p-3 text-start">
                                        {heading}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {lines.map((line) => (
                                <tr key={line.id} className="border-b">
                                    <td className="p-3">{line.sku}</td>
                                    <td className="p-3">{ar ? line.name_ar : line.name_en}</td>
                                    <td className="p-3">{line.quantity}</td>
                                    <td className="p-3">{money(line.unit_price_minor)}</td>
                                    <td className="p-3">{money(line.total_minor)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <div className="rounded-xl border p-4 account-stack">
                    <div className="flex justify-between">
                        <span>{t('Original total', 'الإجمالي الأصلي')}</span>
                        <strong>{money(invoice.total_minor)}</strong>
                    </div>
                    <div className="flex justify-between">
                        <span>{t('Issued credits', 'الإشعارات الدائنة الصادرة')}</span>
                        <strong>{money(data.credited_minor)}</strong>
                    </div>
                    <div className="flex justify-between border-t pt-3">
                        <strong>{t('Documented net', 'الصافي الموثق')}</strong>
                        <strong>{money(data.net_documented_minor)}</strong>
                    </div>
                </div>

                <h3 className="font-bold">
                    {t('Credit notes', 'الإشعارات الدائنة')}
                </h3>

                {credits.length === 0 && (
                    <p>{t('No credit notes issued.', 'لا توجد إشعارات دائنة صادرة.')}</p>
                )}

                {credits.map((credit) => (
                    <div key={credit.public_id} className="rounded border p-3">
                        <strong>{credit.document_number}</strong>
                        <p>{money(credit.amount_minor)}</p>
                        <p>{t('Quantity', 'الكمية')}: {credit.quantity}</p>
                        <p>{credit.issued_at}</p>
                    </div>
                ))}
            </article>
        </section>
    );
}