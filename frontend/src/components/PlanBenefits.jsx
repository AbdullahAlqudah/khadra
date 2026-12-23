import { formatMinor } from '../utils/invoiceMoney.js';

const known = {
    ai_chat: ['AI chat', 'محادثات الذكاء الاصطناعي'],
    ai_chat_requests: ['AI chat requests', 'طلبات محادثة الذكاء الاصطناعي'],
};

export default function PlanBenefits({ plan, ar, showPrice = false }) {
    const t = (en, arabic) => ar ? arabic : en;
    return (
        <div className="space-y-2 text-sm">
            {showPrice && <p className="font-semibold text-green-700">{formatMinor(plan.price_minor, plan.currency, plan.currency_decimals)} / {plan.billing_interval === 'yearly' ? t('year', 'سنة') : t('month', 'شهر')}</p>}
            {(plan.features || []).length > 0 ? (
                <ul className="divide-y rounded-lg border">
                    {plan.features.map(row => (
                        <li key={row.feature_code} className="flex items-center justify-between gap-3 px-3 py-2">
                            <span className="break-all">{known[row.feature_code]?.[ar ? 1 : 0] || row.feature_code}</span>
                            <strong className="shrink-0">{row.feature_limit === null ? t('Unlimited', 'غير محدود') : row.feature_limit === 0 ? t('Not included', 'غير مشمول') : new Intl.NumberFormat(ar ? 'ar-JO' : 'en-JO').format(row.feature_limit)}</strong>
                        </li>
                    ))}
                </ul>
            ) : <p className="opacity-70">{t('No additional benefits listed.', 'لا توجد مزايا إضافية مدرجة.')}</p>}
        </div>
    );
}
