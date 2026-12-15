import api from "./api";
import { initializeCsrf } from "./csrfService";

export function canViewInventory(user) {
    return ["organizations.view", "inventory.view"].every(
        (permission) => user?.permissions?.includes(permission)
    );
}

export function inventoryPath(organization, resource) {
    return `/admin/inventory/organizations/${encodeURIComponent(organization)}/${resource}`;
}

export async function inventoryList(organization, resource, page = 1) {
    const { data } = await api.get(
        inventoryPath(organization, resource),
        { params: { page } }
    );

    if (Array.isArray(data.data)) {
        return { items: data.data, meta: data.meta };
    }

    return {
        items: data.data.data,
        meta: data.data,
    };
}

export async function saveInventory(organization, resource, fields) {
    await initializeCsrf();

    const { data } = await api.post(
        inventoryPath(organization, resource),
        fields
    );

    return data;
}