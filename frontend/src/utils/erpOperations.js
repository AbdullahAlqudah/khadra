export function formatOperationalCount(value, locale = "en") {
  if (!Number.isSafeInteger(value) || value < 0) {
    return "—";
  }

  return new Intl.NumberFormat(locale).format(value);
}

export function formatOperationalRate(value, locale = "en") {
  if (
    typeof value !== "number"
    || !Number.isFinite(value)
    || value < 0
    || value > 100
  ) {
    return "—";
  }

  return new Intl.NumberFormat(locale, {
    style: "percent",
    maximumFractionDigits: 2,
  }).format(value / 100);
}

export function operationalHealth(report) {
  if (!report || typeof report.healthy !== "boolean") {
    return "unknown";
  }

  if (!report.healthy) {
    return "attention_required";
  }

  return "healthy";
}