import { useRef, useState } from "react";
import { normalizeApiError } from "../utils/apiErrors";

export default function useApiForm(initialValues) {
    const [values, setValues] = useState(initialValues);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);
    const [success, setSuccess] = useState(null);

    const pending = useRef(false);

    function update(field, value) {
        setValues((previous) => ({
            ...previous,
            [field]: value,
        }));
    }

    async function execute(action, successMessage = null) {
        if (pending.current) {
            return null;
        }

        pending.current = true;

        setLoading(true);
        setError(null);
        setSuccess(null);

        try {
            const result = await action(values);

            setSuccess(
                successMessage ||
                result?.message ||
                null
            );

            return {
                success: true,
                data: result,
            };
        } catch (failure) {
            setError(normalizeApiError(failure));

            return {
                success: false,
                data: null,
            };
        } finally {
            pending.current = false;
            setLoading(false);
        }
    }

    function reset() {
        setValues(initialValues);
        setError(null);
        setSuccess(null);
    }

    return {
        values,
        update,
        loading,
        error,
        success,
        execute,
        reset,
        setError,
    };
}