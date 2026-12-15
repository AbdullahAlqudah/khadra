import { http } from "./api";

let pendingRequest = null;

export function initializeCsrf() {
    if (!pendingRequest) {
        pendingRequest = http
            .get("/sanctum/csrf-cookie")
            .finally(() => {
                pendingRequest = null;
            });
    }

    return pendingRequest;
}

export const getCsrfCookie = initializeCsrf;

export default initializeCsrf;