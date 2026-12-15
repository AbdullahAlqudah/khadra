import AppointmentExpertSelector from "./AppointmentExpertSelector";
import AppointmentAuditPanel from "./AppointmentAuditPanel";
import AppointmentNotificationPanel from "./AppointmentNotificationPanel";
import { useEffect, useState } from "react";
import {
    useQuery,
    useMutation,
    useQueryClient,
} from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { CalendarDays, Clock, CheckCircle2 } from "lucide-react";
import { useAuthStore } from "../../stores/authStore";
import {
    agriculturalAppointmentService as api,
} from "../../services/agriculturalAppointmentService";
import {
    consentState,
    consentLabel,
} from "../../utils/appointmentConsent";
import {
    validateAppointment,
} from "../../utils/appointmentRules";
import {
    RecordList,
    PageControls,
    MutationError,
} from "./ServiceWorkspace";

function statusLabel(status, ar) {
    const labels = {
        proposed: ["Proposed", "موعد مقترح"],
        confirmed: ["Confirmed", "موعد مؤكد"],
        declined: ["Declined", "مرفوض"],
        cancelled: ["Cancelled", "ملغى"],
        completed: ["Completed", "مكتمل"],
    };

    return labels[status]?.[ar ? 1 : 0] ?? status;
}

function formatDate(value, ar) {
    const date = new Date(value);

    if (!value || !Number.isFinite(date.getTime())) {
        return "—";
    }

    return new Intl.DateTimeFormat(
        ar ? "ar-JO" : "en-GB",
        {
            dateStyle: "medium",
            timeStyle: "short",
            timeZone: "Asia/Amman",
        }
    ).format(date);
}

function ProposalForm({ onSubmit, pending, t, requestId }) {
    const [form, setForm] = useState({
        expert_public_id: "",
        consultation_mode: "online",
        starts_at: "",
        ends_at: "",
    });

    const [invalid, setInvalid] = useState(false);

    function change(key, value) {
        setInvalid(false);

        setForm(previous => ({
            ...previous,
            [key]: value,
        }));
    }

    function submit(event) {
        event.preventDefault();

        const start = new Date(form.starts_at);
        const end = new Date(form.ends_at);

        if (
            !Number.isFinite(start.getTime()) ||
            !Number.isFinite(end.getTime())
        ) {
            setInvalid(true);
            return;
        }

        const result = validateAppointment({
            ...form,
            expert_public_id:
                form.expert_public_id.trim().toUpperCase(),
            starts_at: start.toISOString(),
            ends_at: end.toISOString(),
        });

        if (!result.valid) {
            setInvalid(true);
            return;
        }

        onSubmit(result.payload);
    }

    return (
        <form
            className="account-panel account-stack"
            onSubmit={submit}
        >
            <h3 className="font-bold">
                {t("Propose an appointment", "اقتراح موعد")}
            </h3>

            <fieldset
                disabled={pending}
                className="grid gap-4 md:grid-cols-2"
            >
                <AppointmentExpertSelector
                    key={`${requestId}-${form.consultation_mode}`}
                    requestId={requestId}
                    mode={form.consultation_mode}
                    value={form.expert_public_id}
                    onChange={value =>
                        change("expert_public_id", value)
                    }
                    t={t}
                />

                <label className="account-field">
                    <span>{t("Consultation mode", "نوع الاستشارة")}</span>

                    <select
                        value={form.consultation_mode}
                        onChange={event => {
                            setInvalid(false);

                            setForm(previous => ({
                                ...previous,
                                consultation_mode: event.target.value,
                                expert_public_id: "",
                            }));
                        }}
                    >
                        <option value="online">
                            {t("Online", "عن بعد")}
                        </option>

                        <option value="field">
                            {t("Field visit", "زيارة ميدانية")}
                        </option>
                    </select>
                </label>

                {["starts_at", "ends_at"].map(key => (
                    <label key={key} className="account-field">
                        <span>
                            {key === "starts_at"
                                ? t("Starts at", "بداية الموعد")
                                : t("Ends at", "نهاية الموعد")}
                        </span>

                        <input
                            required
                            type="datetime-local"
                            value={form[key]}
                            onChange={event =>
                                change(key, event.target.value)
                            }
                        />
                    </label>
                ))}
            </fieldset>

            <p className="text-sm opacity-70">
                {t(
                    "Enter dates using your device timezone. Duration: 15 minutes to 8 hours.",
                    "أدخل التاريخ حسب توقيت جهازك. المدة من 15 دقيقة إلى 8 ساعات."
                )}
            </p>

            {invalid && (
                <p role="alert" className="text-red-700">
                    {t(
                        "Check the expert ID, future start time and duration.",
                        "تحقق من معرف الخبير وتاريخ البداية المستقبلي ومدة الموعد."
                    )}
                </p>
            )}

            <button
                type="submit"
                className="account-primary"
                disabled={pending}
            >
                {pending
                    ? t("Submitting...", "جاري الإرسال...")
                    : t("Send proposal", "إرسال الموعد المقترح")}
            </button>
        </form>
    );
}

export default function AppointmentWorkspace(props) {
    const user = useAuthStore(state => state.user);

    if (!user) return null;

    return (
        <AppointmentPanel
            key={`${user.id || user.public_id}-${props.scope}-${props.requestId || ""}`}
            {...props}
            userId={user.id || user.public_id}
        />
    );
}

function AppointmentPanel({
    scope,
    requestId,
    requestStatus,
    userId,
}) {
    const { i18n } = useTranslation();

    const ar = i18n.language?.startsWith("ar");
    const t = (en, arabic) => ar ? arabic : en;

    const client = useQueryClient();
    const [page, setPage] = useState(1);

    const [currentTime, setCurrentTime] = useState(
        () => Date.now()
    );

    useEffect(() => {
        const refreshClock = () => {
            setCurrentTime(Date.now());
        };

        const timer = window.setInterval(
            refreshClock,
            1000
        );

        window.addEventListener("focus", refreshClock);

        return () => {
            window.clearInterval(timer);
            window.removeEventListener("focus", refreshClock);
        };
    }, []);

    const query = useQuery({
        queryKey: [
            "agricultural-appointments",
            userId,
            scope,
            requestId || null,
            page,
        ],

        queryFn: () => {
            if (scope === "admin") {
                return api.adminList(requestId, page);
            }

            if (scope === "customer") {
                return api.customerList(requestId, page);
            }

            return api.expertList(page);
        },

        enabled: scope === "expert" || Boolean(requestId),
        gcTime: 0,
        retry: false,
        refetchInterval: 30000,
        refetchIntervalInBackground: false,
    });

    const mutation = useMutation({
        mutationFn: ({ action, id, decision, payload }) => {
            if (action === "respond") {
                return api.respond(id, decision, scope);
            }

            if (action === "cancel") {
                return api.cancel(id, scope);
            }

            if (action === "propose" && scope === "admin") {
                return api.propose(requestId, payload);
            }

            throw new Error("Invalid appointment action.");
        },

        onSuccess: async () => {
            await Promise.all([
                client.invalidateQueries({
                    queryKey: ["agricultural-appointments", userId],
                }),

                client.invalidateQueries({
                    queryKey: ["appointment-audit", userId],
                }),

                client.invalidateQueries({
                    queryKey: ["appointment-notifications", userId],
                }),

                client.invalidateQueries({
                    queryKey: ["my-agricultural-requests", userId],
                }),

                client.invalidateQueries({
                    queryKey: ["my-agricultural-details", userId],
                }),

                client.invalidateQueries({
                    queryKey: ["admin-agricultural-operations", userId],
                }),
            ]);
        },
    });

    function respond(id, decision) {
        const message = decision === "confirmed"
            ? t("Accept this appointment?", "هل توافق على هذا الموعد؟")
            : t("Decline this appointment?", "هل تريد رفض هذا الموعد؟");

        if (window.confirm(message)) {
            mutation.mutate({
                action: "respond",
                id,
                decision,
            });
        }
    }

    function cancel(id) {
        if (window.confirm(
            t("Cancel this appointment?", "هل تريد إلغاء هذا الموعد؟")
        )) {
            mutation.mutate({
                action: "cancel",
                id,
            });
        }
    }

    return (
        <section
            dir={ar ? "rtl" : "ltr"}
            className="account-panel account-stack"
        >
            <header className="flex items-center gap-3">
                <CalendarDays className="text-green-700" size={28} />

                <div>
                    <h2 className="text-xl font-bold">
                        {t("Appointments", "المواعيد")}
                    </h2>

                    <p className="text-sm opacity-70">
                        {t(
                            "Appointments require customer and expert approval.",
                            "يتطلب تأكيد الموعد موافقة العميل والخبير."
                        )}
                    </p>
                </div>
            </header>

            {scope === "expert" && (
                <AppointmentNotificationPanel />
            )}

            <MutationError mutation={mutation} t={t} />

            {mutation.isSuccess && (
                <p role="status" className="text-green-700">
                    {t("Appointment updated.", "تم تحديث الموعد.")}
                </p>
            )}

            <button
                type="button"
                className="account-secondary"
                disabled={query.isFetching}
                onClick={() => query.refetch()}
            >
                {t("Refresh appointments", "تحديث المواعيد")}
            </button>

            {scope === "admin" &&
                requestStatus === "accepted" && (
                    <ProposalForm
                        key={requestId}
                        requestId={requestId}
                        t={t}
                        pending={mutation.isPending}
                        onSubmit={payload =>
                            mutation.mutate({
                                action: "propose",
                                payload,
                            })
                        }
                    />
                )}

            <RecordList
                query={query}
                t={t}
                render={appointment => {
                    const consent = consentState(
                        appointment,
                        scope
                    );

                    const expired =
                        appointment.status === "proposed" &&
                        Date.parse(appointment.starts_at) <= currentTime;

                    const canCancel =
                        ["proposed", "confirmed"].includes(
                            appointment.status
                        ) &&
                        ["accepted", "scheduled"].includes(
                            appointment.request_status
                        );

                    return (
                        <>
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="font-bold">
                                    {appointment.consultation_mode === "online"
                                        ? t("Online consultation", "استشارة عن بعد")
                                        : t("Field visit", "زيارة ميدانية")}
                                </span>

                                <span className="rounded-full bg-green-50 px-3 py-1 text-sm text-green-800">
                                    {expired
                                        ? t("Proposal expired", "انتهت صلاحية المقترح")
                                        : statusLabel(appointment.status, ar)}
                                </span>
                            </div>

                            <p className="flex items-center gap-2 text-sm">
                                <Clock size={16} />
                                {formatDate(appointment.starts_at, ar)}
                            </p>

                            <p className="text-sm">
                                {t("Ends", "النهاية")}:{" "}
                                {formatDate(appointment.ends_at, ar)}
                            </p>

                            <p className="text-xs opacity-70">
                                {t("Timezone", "التوقيت")}: Asia/Amman
                            </p>

                            <p className="break-all text-xs opacity-70">
                                {t("Request", "الطلب")}:{" "}
                                {appointment.request_public_id}
                            </p>

                            <div className="rounded-xl border p-3 space-y-2">
                                {["customer", "expert"].map(role => (
                                    <div
                                        key={role}
                                        className="flex items-center justify-between gap-2 text-sm"
                                    >
                                        <span>
                                            {role === "customer"
                                                ? t("Customer", "العميل")
                                                : t("Expert", "الخبير")}
                                        </span>

                                        <span className="flex items-center gap-1">
                                            {appointment.responses?.[role] === "confirmed" && (
                                                <CheckCircle2
                                                    size={16}
                                                    className="text-green-700"
                                                />
                                            )}

                                            {appointment.status !== "proposed" &&
                                                !appointment.responses?.[role]
                                                ? t("Not recorded", "غير مسجلة")
                                                : consentLabel(
                                                    appointment.responses?.[role],
                                                    ar ? "ar" : "en"
                                                )}
                                        </span>
                                    </div>
                                ))}
                            </div>

                            {scope === "admin" && (
                                <AppointmentAuditPanel
                                    key={appointment.public_id}
                                    appointmentId={appointment.public_id}
                                />
                            )}

                            <div className="flex flex-wrap gap-2">
                                {consent.canRespond &&
                                    appointment.request_status === "accepted" && (
                                        <>
                                            <button
                                                type="button"
                                                className="account-primary"
                                                disabled={mutation.isPending}
                                                onClick={() =>
                                                    respond(
                                                        appointment.public_id,
                                                        "confirmed"
                                                    )
                                                }
                                            >
                                                {t("Accept", "موافقة")}
                                            </button>

                                            <button
                                                type="button"
                                                className="account-secondary"
                                                disabled={mutation.isPending}
                                                onClick={() =>
                                                    respond(
                                                        appointment.public_id,
                                                        "declined"
                                                    )
                                                }
                                            >
                                                {t("Decline", "رفض")}
                                            </button>
                                        </>
                                    )}

                                {canCancel && (
                                    <button
                                        type="button"
                                        className="account-secondary"
                                        disabled={mutation.isPending}
                                        onClick={() =>
                                            cancel(appointment.public_id)
                                        }
                                    >
                                        {t("Cancel appointment", "إلغاء الموعد")}
                                    </button>
                                )}
                            </div>
                        </>
                    );
                }}
            />

            <PageControls
                data={query.data}
                page={page}
                setPage={setPage}
                t={t}
            />
        </section>
    );
}