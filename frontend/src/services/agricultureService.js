import api from './api';

const profiles = [
    'growing-profiles',
    'seasons',
    'irrigation',
    'nutrition',
    'treatments',
];

const base = (resource) =>
    profiles.includes(resource)
        ? `/admin/agricultural-profiles/${resource}`
        : `/admin/agriculture/${resource}`;

const reviewBase = '/admin/agricultural-profiles';

export const agricultureService = {
    async list(resource, params = {}) {
        const { data } = await api.get(base(resource), { params });
        return data.data;
    },

    async show(resource, id) {
        const { data } = await api.get(`${base(resource)}/${id}`);
        return data.data;
    },

    async create(resource, payload) {
        const { data } = await api.post(base(resource), payload);
        return data.data;
    },

    async update(resource, id, payload) {
        const { data } = await api.put(
            `${base(resource)}/${id}`,
            payload
        );
        return data.data;
    },

    async setActive(resource, id, isActive) {
        const { data } = await api.patch(
            `${base(resource)}/${id}/status`,
            { is_active: isActive }
        );
        return data.data;
    },

    async verifySource(id) {
        const { data } = await api.post(
            `${reviewBase}/sources/${id}/verify`,
            { confirmed_review: true }
        );
        return data.data;
    },

    async cite(resource, id, payload) {
        const { data } = await api.post(
            `${reviewBase}/${resource}/${id}/citations`,
            payload
        );
        return data.data;
    },

    async linkCondition(id, payload) {
        const { data } = await api.post(
            `${reviewBase}/conditions/${id}/species`,
            payload
        );
        return data.data;
    },

    async publish(resource, id) {
        const { data } = await api.post(
            `${reviewBase}/${resource}/${id}/publish`,
            { confirmed_review: true }
        );
        return data.data;
    },

    async unpublish(resource, id) {
        const { data } = await api.post(
            `${reviewBase}/${resource}/${id}/unpublish`
        );
        return data.data;
    },

    async publicSpecies(params = {}) {
        const { data } = await api.get('/agriculture/species', {
            params,
        });
        return data.data;
    },

    async publicSpeciesDetails(slug) {
        const { data } = await api.get(
            `/agriculture/species/${encodeURIComponent(slug)}`
        );
        return data.data;
    },
};
