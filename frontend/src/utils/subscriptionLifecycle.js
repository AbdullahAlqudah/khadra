const labels = {
  pending: ["Pending activation", "بانتظار التفعيل"],
  active: ["Active", "فعال"],
  cancelled: ["Cancelled", "ملغى"],
  expired: ["Expired", "منتهي"],
};

export function subscriptionLabel(status, ar = false) {
  return labels[status]?.[ar ? 1 : 0]
    ?? (ar ? "غير معروف" : "Unknown");
}

export function canRenewSubscription(record) {
  return record?.status === "expired"
    && typeof record.public_id === "string"
    && /^[0-9A-HJKMNP-TV-Z]{26}$/.test(record.public_id);
}

export function subscriptionMoney(minor, currency, decimals) {
  const raw = typeof minor === "number"
    && Number.isSafeInteger(minor)
    ? String(minor)
    : minor;

  if (
    typeof raw !== "string"
    || !/^\d{1,30}$/.test(raw)
    || typeof currency !== "string"
    || !/^[A-Z]{3}$/.test(currency)
    || !Number.isInteger(decimals)
    || decimals < 0
    || decimals > 6
  ) {
    return "—";
  }

  const value = BigInt(raw).toString().padStart(decimals + 1, "0");

  if (decimals === 0) {
    return `${value} ${currency}`;
  }

  return `${value.slice(0, -decimals)}.${value.slice(-decimals)} ${currency}`;
}