import api from "./api";
import { initializeCsrf } from "./csrfService";

export function canViewAttendance(user) {
    return ["organizations.view", "employees.view", "attendance.view"].every(
        (permission) => user?.permissions?.includes(permission)
    );
}

function attendancePath(organization, employee) {
    return `/admin/workforce/organizations/${encodeURIComponent(organization)}/employees/${encodeURIComponent(employee)}/attendance`;
}

async function paginate(url, params) {
    const { data } = await api.get(url, { params });
    return { items: data.data, meta: data.meta };
}

export const adminAttendanceService = {
    employees(organization, params) {
        return paginate("/admin/workforce/employees", {
            ...params,
            organization_public_id: organization,
            status: "active",
        });
    },
    records(organization, employee, params) {
        return paginate(attendancePath(organization, employee), params);
    },
    async perform(organization, employee, action, recordId, payload) {
        const base = attendancePath(organization, employee);
        const path = action === "check-in" ? base : `${base}/${encodeURIComponent(recordId)}`;
        await initializeCsrf();
        const { data } = await api.post(`${path}/${action}`, payload);
        return data.data;
    },
};
