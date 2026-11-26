import axios from "axios";

export const csrfService = {
    async initialize() {
        await axios.get(
            `${import.meta.env.VITE_BACKEND_URL}/sanctum/csrf-cookie`,
            {
                withCredentials: true,
                withXSRFToken: true,

                headers: {
                    Accept: "application/json",
                },
            }
        );
    },
};