import { QueryClientProvider } from "@tanstack/react-query";
import { BrowserRouter } from "react-router-dom";
import { Toaster } from "sonner";

import queryClient from "./queryClient";

export default function AppProviders({ children }) {
    return (
        <QueryClientProvider client={queryClient}>
            <BrowserRouter>
                {children}

                <Toaster
                    richColors
                    position="top-center"
                />
            </BrowserRouter>
        </QueryClientProvider>
    );
}