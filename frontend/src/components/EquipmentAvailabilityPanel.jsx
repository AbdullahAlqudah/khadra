import { useState } from "react";
import { useMutation } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import operationsWorkflowService from "../services/operationsWorkflowService";
import { validRentalDates } from "../utils/operationsWorkflow";

export default function EquipmentAvailabilityPanel({
    equipmentPublicId,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");

    const [start, setStart] = useState("");
    const [end, setEnd] = useState("");

    const mutation = useMutation({
        mutationFn: ({ startsOn, endsOn }) =>
            operationsWorkflowService.availability(
                equipmentPublicId,
                startsOn,
                endsOn
            ),
    });

    function submit(event) {
        event.preventDefault();

        if (!validRentalDates(start, end)) {
            return;
        }

        mutation.mutate({
            startsOn: start,
            endsOn: end,
        });
    }

    const result = mutation.data;

    return (
        <section className="kea-details">
            <h3>
                {ar ? "التحقق من توفر المعدات" : "Check equipment availability"}
            </h3>

            <form onSubmit={submit}>
                <label>
                    {ar ? "من تاريخ" : "Start date"}

                    <input
                        type="date"
                        value={start}
                        required
                        disabled={mutation.isPending}
                        onChange={(event) => {
                            setStart(event.target.value);
                            mutation.reset();
                        }}
                    />
                </label>

                <label>
                    {ar ? "إلى تاريخ" : "End date"}

                    <input
                        type="date"
                        value={end}
                        min={start || undefined}
                        required
                        disabled={mutation.isPending}
                        onChange={(event) => {
                            setEnd(event.target.value);
                            mutation.reset();
                        }}
                    />
                </label>

                <button
                    type="submit"
                    disabled={
                        mutation.isPending
                        || !validRentalDates(start, end)
                    }
                >
                    {mutation.isPending
                        ? (ar ? "جاري التحقق..." : "Checking...")
                        : (ar ? "تحقق" : "Check availability")}
                </button>
            </form>

            {mutation.isError && (
                <p role="alert">
                    {ar
                        ? "تعذر التحقق من التوفر."
                        : "Unable to check availability."}
                </p>
            )}

            {result && (
                <div role="status">
                    <strong>
                        {result.available
                            ? (ar ? "متاح مبدئيا" : "Currently available")
                            : (ar ? "غير متاح" : "Unavailable")}
                    </strong>

                    {result.maintenance_conflict && (
                        <p>
                            {ar
                                ? "يوجد تعارض مع الصيانة."
                                : "Maintenance conflict."}
                        </p>
                    )}

                    {result.rental_conflict && (
                        <p>
                            {ar
                                ? "يوجد حجز متعارض."
                                : "Existing rental conflict."}
                        </p>
                    )}

                    <small>
                        {ar
                            ? "التحقق لا يضمن الحجز النهائي."
                            : "Availability does not guarantee a reservation."}
                    </small>
                </div>
            )}
        </section>
    );
}