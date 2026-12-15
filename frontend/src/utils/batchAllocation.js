const labels = {
  held: {
    en: "Reserved",
    ar: "محجوز",
  },
  consumed: {
    en: "Consumed",
    ar: "مصروف",
  },
  released: {
    en: "Released",
    ar: "محرر",
  },
  expired: {
    en: "Expired",
    ar: "منتهي",
  },
};

export function allocationLabel(status, language = "en") {
  return labels[status]?.[language === "ar" ? "ar" : "en"]
    ?? (language === "ar" ? "غير معروف" : "Unknown");
}

export function allocationHealth(report) {
  if (
    !report
    || typeof report.healthy !== "boolean"
    || !Array.isArray(report.violations)
    || !report.warnings
    || typeof report.warnings !== "object"
    || Array.isArray(report.warnings)
  ) {
    return "unknown";
  }

  if (!report.healthy || report.violations.length > 0) {
    return "attention_required";
  }

  const warnings = Object.values(report.warnings);

  if (
    warnings.some(
      (value) => !Number.isSafeInteger(value) || value < 0
    )
  ) {
    return "unknown";
  }

  return warnings.some((value) => value > 0)
    ? "warning"
    : "healthy";
}

export function allocationAvailable(quantity, reserved) {
  if (
    !Number.isSafeInteger(quantity)
    || !Number.isSafeInteger(reserved)
    || quantity < 0
    || quantity > 1_000_000_000_000
    || reserved < 0
    || reserved > quantity
  ) {
    return null;
  }

  return quantity - reserved;
}