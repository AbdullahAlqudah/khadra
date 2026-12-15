import {
    CheckCircle2,
    CircleAlert,
    CircleHelp,
    Thermometer,
    Droplets,
    Sun,
    Sprout,
} from "lucide-react";

import {
    normalizeChecks,
    validPercentage,
} from "../../utils/growingAdvisorRules";

import "../../styles/growing-advisor.css";

export default function GrowingRecommendationDetails({
    evaluation,
    arabic = false,
}) {
    const t = (en, ar) => arabic ? ar : en;

    const locale = arabic ? "ar-JO" : "en-JO";

    const format = value => value === null
        ? "—"
        : new Intl.NumberFormat(locale, {
            maximumFractionDigits: 2,
        }).format(value);

    const score = validPercentage(evaluation?.score);
    const coverage = validPercentage(evaluation?.coverage);
    const completeness = validPercentage(
        evaluation?.input_completeness
    );

    const checks = normalizeChecks(evaluation?.checks);

    const metrics = {
        temperature_c: {
            name: t("Temperature", "درجة الحرارة"),
            unit: "°C",
            icon: Thermometer,
        },
        soil_ph: {
            name: t("Soil pH", "حموضة التربة"),
            unit: "pH",
            icon: Sprout,
        },
        humidity_percent: {
            name: t("Humidity", "الرطوبة"),
            unit: "%",
            icon: Droplets,
        },
        sunlight_hours: {
            name: t("Sunlight", "ساعات الشمس"),
            unit: t("hours", "ساعة"),
            icon: Sun,
        },
    };

    const statuses = {
        compatible: {
            label: t("Compatible", "متوافق"),
            icon: CheckCircle2,
        },
        outside_range: {
            label: t("Outside range", "خارج النطاق"),
            icon: CircleAlert,
        },
        unknown: {
            label: t("Insufficient data", "بيانات غير كافية"),
            icon: CircleHelp,
        },
    };

    const indicators = [
        {
            label: t("Compatibility", "التوافق"),
            value: score,
        },
        {
            label: t("Data coverage", "تغطية البيانات"),
            value: coverage,
        },
        {
            label: t("Input completeness", "اكتمال المدخلات"),
            value: completeness,
        },
    ];

    return (
        <div className="kh-growing-explanation">

            <div className="kh-growing-indicators">
                {indicators.map(item => (
                    <div
                        key={item.label}
                        className="kh-growing-indicator"
                    >
                        <span>{item.label}</span>

                        <strong>
                            {item.value === null
                                ? "—"
                                : `${format(item.value)}%`}
                        </strong>

                        {item.value !== null && (
                            <progress
                                value={item.value}
                                max={100}
                                aria-label={item.label}
                            />
                        )}
                    </div>
                ))}
            </div>

            {(
                score === null ||
                coverage === null ||
                coverage < 100 ||
                completeness === null ||
                completeness < 100
            ) && (
                <div className="kh-growing-notice">
                    <CircleHelp size={19} />

                    <p>
                        {t(
                            "Some conditions could not be evaluated. A high compatibility score does not guarantee suitability.",
                            "بعض الظروف لم يتم تقييمها. ارتفاع درجة التوافق لا يضمن ملاءمة النبات للزراعة."
                        )}
                    </p>
                </div>
            )}

            {checks.length > 0 && (
                <div className="kh-growing-checks">
                    <h4>
                        {t(
                            "Why this recommendation?",
                            "لماذا هذه التوصية؟"
                        )}
                    </h4>

                    {checks.map(check => {
                        const metric = metrics[check.key];
                        const status = statuses[check.status];

                        const MetricIcon = metric.icon;
                        const StatusIcon = status.icon;

                        return (
                            <div
                                className="kh-growing-check"
                                data-status={check.status}
                                key={check.key}
                            >
                                <div className="kh-growing-check-heading">
                                    <span>
                                        <MetricIcon size={17} />
                                        {metric.name}
                                    </span>

                                    <span className="kh-growing-check-status">
                                        <StatusIcon size={16} />
                                        {status.label}
                                    </span>
                                </div>

                                <dl>
                                    <div>
                                        <dt>
                                            {t("Your condition", "ظروفك الحالية")}
                                        </dt>

                                        <dd>
                                            <bdi>
                                                {format(check.input)}
                                                {" "}
                                                {metric.unit}
                                            </bdi>
                                        </dd>
                                    </div>

                                    <div>
                                        <dt>
                                            {t("Recorded range", "النطاق المسجل")}
                                        </dt>

                                        <dd>
                                            <bdi>
                                                {format(check.min)}
                                                {" – "}
                                                {format(check.max)}
                                                {" "}
                                                {metric.unit}
                                            </bdi>
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        );
                    })}
                </div>
            )}
        </div>
    );
}