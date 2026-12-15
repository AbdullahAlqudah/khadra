import { QueryClient } from "@tanstack/react-query";

import {
    shouldRetryQuery,
    queryRetryDelay,
} from "../utils/requestPolicy";

const queryClient = new QueryClient({
    defaultOptions: {
        queries: {
            staleTime: 60 * 1000,
            gcTime: 5 * 60 * 1000,
            retry: shouldRetryQuery,
            retryDelay: queryRetryDelay,
            refetchOnWindowFocus: false,
            refetchOnReconnect: true,
        },

        mutations: {
            retry: false,
        },
    },
});

export default queryClient;