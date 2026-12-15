export function milliQuantity(value) {
    const input = String(value ?? "");

    if (!/^\d+$/.test(input)) return "-";

    const quantity = BigInt(input);

    return `${quantity / 1000n}.${String(
        quantity % 1000n
    ).padStart(3, "0")}`;
}

export function outstandingQuantity(ordered, received) {
    const a = String(ordered ?? "");
    const b = String(received ?? "");

    if (!/^\d+$/.test(a) || !/^\d+$/.test(b)) {
        return "-";
    }

    const difference = BigInt(a) - BigInt(b);

    return difference < 0n
        ? "-"
        : milliQuantity(difference);
}