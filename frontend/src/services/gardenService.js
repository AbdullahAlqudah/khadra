import api from './api';

const base = '/garden';
const unwrap = (response) => response.data.data;

export const gardenService = {
    dashboard: () =>
        api.get(`${base}/dashboard`).then(unwrap),

    gardens: (page = 1) =>
        api.get(`${base}/gardens`, {
            params: { page },
        }).then(unwrap),

    createGarden: (payload) =>
        api.post(`${base}/gardens`, payload).then(unwrap),

    updateGarden: (id, payload) =>
        api.put(`${base}/gardens/${id}`, payload).then(unwrap),

    archiveGarden: (id) =>
        api.post(`${base}/gardens/${id}/archive`).then(unwrap),

    plants: (garden, page = 1) =>
        api.get(`${base}/gardens/${garden}/plants`, {
            params: { page },
        }).then(unwrap),

    createPlant: (garden, payload) =>
        api.post(`${base}/gardens/${garden}/plants`, payload).then(unwrap),

    updatePlant: (plant, payload) =>
        api.put(`${base}/plants/${plant}`, payload).then(unwrap),

    archivePlant: (plant) =>
        api.post(`${base}/plants/${plant}/archive`).then(unwrap),

    records: (plant, resource, page = 1) =>
        api.get(`${base}/plants/${plant}/${resource}`, {
            params: { page },
        }).then(unwrap),

    createRecord: (plant, resource, payload) =>
        api.post(`${base}/plants/${plant}/${resource}`, payload).then(unwrap),

    completeTask: (plant, record) =>
        api.post(`${base}/plants/${plant}/tasks/${record}/complete`).then(unwrap),

    cancelTask: (plant, record) =>
        api.post(`${base}/plants/${plant}/tasks/${record}/cancel`).then(unwrap),

    resolveHealth: (plant, record, payload) =>
        api.post(`${base}/plants/${plant}/health/${record}/resolve`, payload).then(unwrap),
};