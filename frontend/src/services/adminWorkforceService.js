import api from "./api";
import { initializeCsrf } from "./csrfService";

export function canViewWorkforce(user, module) {
    const permissions = ["organizations.view", `${module}.view`];
    if (module === "work_logs") permissions.push("employees.view");
    return permissions.every(
        (permission) => user?.permissions?.includes(permission)
    );
}

export async function workforceEmployees(organization, page, status) {
    const { data } = await api.get("/admin/workforce/employees", {
        params: { organization_public_id: organization, page, status },
    });
    return { items: data.data, meta: data.meta };
}

export function workforcePath(organization, resource) {
    return `/admin/workforce/organizations/${encodeURIComponent(organization)}/${resource}`;
}

export async function workforceList(path, page) {
    const { data: { data } } = await api.get(path, { params: { page } });
    return { items: data.data, meta: data };
}

export async function saveWorkforce(method, path, fields) {
    await initializeCsrf();
    await api.request({ method, url: path, data: fields });
}
