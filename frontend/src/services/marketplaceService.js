import api from "./api";
import { initializeCsrf } from "./csrfService";

const customers = (id) => `/marketplace/customers/${encodeURIComponent(id)}`;
const sellers = (id) => `/marketplace/sellers/${encodeURIComponent(id)}/inventory`;

async function write(method, url, data) {
    await initializeCsrf();
    return (await api.request({ method, url, data })).data.data;
}

export function canShop(workspace) {
    return workspace?.type === "customer" && workspace.operational
        && (workspace.owner_type !== "organization" || ["owner", "manager"].includes(workspace.membership_role));
}

export function marketplaceActivity(workspace) {
    return workspace?.type === "partner" && workspace.owner_type === "organization"
        && ["owner", "manager"].includes(workspace.membership_role)
        ? workspace.activities?.find((activity) => activity.code === "marketplace_seller" && activity.operational)
        : undefined;
}

export function formatMinor(amount, currency, scale, language) {
    return new Intl.NumberFormat(language, {
        style: "currency", currency, minimumFractionDigits: scale, maximumFractionDigits: scale,
    }).format(amount / (10 ** scale));
}

export const marketplaceService = {
    async offers(slug, page) {
        return (await api.get(`/catalog/products/${encodeURIComponent(slug)}/offers`, { params: { page } })).data;
    },
    async cart(customer) {
        return (await api.get(`${customers(customer)}/cart`)).data.data;
    },
    quantity(customer, listing, quantity) {
        return write("put", `${customers(customer)}/cart/${encodeURIComponent(listing)}`, { quantity });
    },
    checkout(customer, key) {
        return write("post", `${customers(customer)}/checkout`, { request_key: key });
    },
    async order(customer, order) {
        return (await api.get(`${customers(customer)}/orders/${encodeURIComponent(order)}`)).data.data;
    },
    async orders(customer, page) {
        return (await api.get(`${customers(customer)}/orders`, { params: { page } })).data;
    },
    cancel(customer, order) {
        return write("post", `${customers(customer)}/orders/${encodeURIComponent(order)}/cancel`);
    },
    async simulatePayment(customer, order) {
        const path = `${customers(customer)}/orders/${encodeURIComponent(order)}/payments`;
        const attempt = await write("post", path);
        return write("post", `${path}/${encodeURIComponent(attempt.public_id)}/simulate`, { outcome: "captured" });
    },
    destination(customer, order, fields) {
        return write("put", `${customers(customer)}/orders/${encodeURIComponent(order)}/destination`, fields);
    },
    receive(customer, order, shipment) {
        return write("post", `${customers(customer)}/orders/${encodeURIComponent(order)}/shipments/${encodeURIComponent(shipment)}/receive`);
    },
    requestReturn(customer, order, line, fields) {
        return write("post", `${customers(customer)}/orders/${encodeURIComponent(order)}/lines/${line}/returns`, fields);
    },
    async sellerReturns(activity, page, status) {
        return (await api.get(`/marketplace/sellers/${encodeURIComponent(activity)}/returns`, { params: { page, status: status || undefined } })).data;
    },
    decideReturn(activity, request, fields) {
        return write("post", `/marketplace/sellers/${encodeURIComponent(activity)}/returns/${encodeURIComponent(request)}/decision`, fields);
    },
    async settlements(activity, page) {
        const path = activity
            ? `/marketplace/sellers/${encodeURIComponent(activity)}/settlements` : "/admin/marketplace/settlements";
        return (await api.get(path, { params: { page } })).data;
    },
    recordSettlement(shipment) {
        return write("post", `/admin/marketplace/settlements/${encodeURIComponent(shipment)}`);
    },
    async journal(order, page) {
        return (await api.get("/admin/marketplace/journal", { params: { order: order || undefined, page } })).data;
    },
    async sellerOrders(activity, page, status) {
        return (await api.get(`/marketplace/sellers/${encodeURIComponent(activity)}/orders`, { params: { page, status: status || undefined } })).data;
    },
    async sellerOrder(activity, order) {
        return (await api.get(`/marketplace/sellers/${encodeURIComponent(activity)}/orders/${encodeURIComponent(order)}`)).data.data;
    },
    dispatch(activity, order, fields) {
        return write("post", `/marketplace/sellers/${encodeURIComponent(activity)}/orders/${encodeURIComponent(order)}/dispatch`, fields);
    },
    async inventory(activity, page) {
        return (await api.get(sellers(activity), { params: { page } })).data;
    },
    listing(activity, balance, fields) {
        return write("put", `${sellers(activity)}/${balance}/listing`, fields);
    },
};
