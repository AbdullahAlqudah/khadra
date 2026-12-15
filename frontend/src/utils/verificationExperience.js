export function documentReadiness(documents) {
    const items = Array.isArray(documents)
        ? documents
        : [];

    const counts = {
        total: items.length,
        clean: 0,
        pending: 0,
        failed: 0,
        infected: 0,
        unknown: 0,
    };

    for (const item of items) {
        switch (item?.scan_status) {
            case "clean":
                counts.clean++;
                break;
            case "pending":
            case "scanning":
                counts.pending++;
                break;
            case "failed":
                counts.failed++;
                break;
            case "infected":
                counts.infected++;
                break;
            default:
                counts.unknown++;
        }
    }

    let state = "ready";

    if (!counts.total) {
        state = "empty";
    } else if (counts.infected) {
        state = "infected";
    } else if (counts.failed) {
        state = "failed";
    } else if (counts.unknown) {
        state = "unknown";
    } else if (counts.pending) {
        state = "pending";
    }

    return {
        ...counts,
        state,
        allScanned:
            counts.total > 0 &&
            counts.clean === counts.total,
        percentage: counts.total
            ? Math.round(counts.clean / counts.total * 100)
            : 0,
    };
}