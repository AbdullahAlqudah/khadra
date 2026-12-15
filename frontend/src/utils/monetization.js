export function commissionPercentage(bps) {
  return Number.isInteger(bps) && bps >= 0 && bps <= 10000
    ? bps / 100
    : null;
}

export function featureAvailable(
  report,
  code,
  used = 0,
  requested = 1
) {
  if (
    report?.active !== true
    || report.conflict
    || !report.features
    || !Object.hasOwn(report.features, code)
    || !Number.isSafeInteger(used)
    || used < 0
    || !Number.isSafeInteger(requested)
    || requested <= 0
  ) {
    return false;
  }

  const limit = report.features[code];

  return limit === null
    || (
      Number.isSafeInteger(limit)
      && limit >= used
      && requested <= limit - used
    );
}

export function formatMetric(value, locale = "en") {
  return Number.isSafeInteger(value) && value >= 0
    ? new Intl.NumberFormat(locale).format(value)
    : "—";
}