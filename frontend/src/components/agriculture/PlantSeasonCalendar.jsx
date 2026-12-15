import { useTranslation } from 'react-i18next';
import {
    monthName,
    monthWindow,
} from '../../utils/encyclopediaRules';

const months = Array.from({ length: 12 }, (_, index) => index + 1);

export default function PlantSeasonCalendar({ season }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const planting = monthWindow(
        season.planting_start_month,
        season.planting_end_month
    );

    const harvest = monthWindow(
        season.harvest_start_month,
        season.harvest_end_month
    );

    const rows = [
        {
            key: 'planting',
            label: t('Planting', 'الزراعة'),
            months: planting,
        },
        {
            key: 'harvest',
            label: t('Harvest', 'الحصاد'),
            months: harvest,
        },
    ];

    return (
        <div className="kh-plant-calendar" dir={ar ? 'rtl' : 'ltr'}>
            {rows.map(row => (
                <section key={row.key}>
                    <h5>{row.label}</h5>

                    {!row.months.length ? (
                        <p className="kh-plant-muted">
                            {t('Not documented', 'غير موثق')}
                        </p>
                    ) : (
                        <div className="kh-plant-months">
                            {months.map(month => {
                                const active = row.months.includes(month);
                                const label = monthName(month, ar ? 'ar-JO' : 'en');

                                return (
                                    <span
                                        key={month}
                                        className={`kh-plant-month ${active ? `is-${row.key}` : ''}`}
                                        aria-label={`${label}: ${
                                            active
                                                ? t('Within documented window', 'ضمن الفترة الموثقة')
                                                : t('Outside documented window', 'خارج الفترة الموثقة')
                                        }`}
                                    >
                                        {label}
                                        {active && <span aria-hidden="true"> ✓</span>}
                                    </span>
                                );
                            })}
                        </div>
                    )}
                </section>
            ))}

            <p className="kh-plant-muted">
                {t(
                    'These windows apply to the documented region and growing environment, not every location.',
                    'تخص هذه الفترات المنطقة وبيئة الزراعة الموثقتين، ولا تنطبق بالضرورة على جميع المناطق.'
                )}
            </p>
        </div>
    );
}