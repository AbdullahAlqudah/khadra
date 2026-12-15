import { LoaderCircle } from "lucide-react";

export default function AuthSubmit({
    children,
    loading = false,
    disabled = false,
}) {
    return (
        <button
            type="submit"
            className="auth-submit"
            disabled={loading || disabled}
            aria-busy={loading}
        >
            {loading && (
                <LoaderCircle
                    size={20}
                    className="animate-spin"
                    aria-hidden="true"
                />
            )}

            {children}
        </button>
    );
}