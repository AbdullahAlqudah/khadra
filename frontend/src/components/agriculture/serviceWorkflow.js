export const serviceTypes = [
    'consultation',
    'landscaping',
    'irrigation',
    'maintenance',
    'soil_testing',
    'plant_care',
    'other',
];

export const propagationMethods = [
    'seed',
    'cutting',
    'grafting',
    'division',
    'tissue_culture',
    'other',
];

export const productionStages = [
    'propagation',
    'establishment',
    'growing',
    'hardening',
    'ready',
];

export function requestActions(status, admin = false) {
    if (admin) {
        return ({
            requested: ['quote'],
            quoted: ['quote'],
            accepted: ['schedule'],
            scheduled: ['start'],
            in_progress: ['complete'],
        })[status] || [];
    }

    return ({
        requested: ['cancel'],
        quoted: ['accept', 'cancel'],
    })[status] || [];
}

export function nextStage(stage) {
    const index = productionStages.indexOf(stage);

    return index < 0
        ? null
        : productionStages[index + 1] || null;
}

export function nurseryActions(batch) {
    if (batch.status !== 'active') return [];

    const remaining =
        Number(batch.initial_quantity) -
        Number(batch.lost_quantity);

    const actions = ['observation'];

    if (remaining > 0) {
        actions.push('loss');

        if (nextStage(batch.stage)) {
            actions.push('stage_change');
        }
    }

    if (batch.stage === 'ready' || remaining === 0) {
        actions.push('close');
    }

    return actions;
}

export function dateOnly(value) {
    return value ? String(value).slice(0, 10) : '';
}