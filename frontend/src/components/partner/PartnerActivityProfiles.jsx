import { useState } from "react";
import { useTranslation } from "react-i18next";
import { useQuery, useQueryClient } from "@tanstack/react-query";

import {
    Sprout,
    ChevronDown,
    ChevronUp,
    LoaderCircle,
} from "lucide-react";

import partnerService from "../../services/partnerService";
import ActivityProfileForm from "./ActivityProfileForm";

import { activityProfileFields } from "./activityProfileFields";
import { normalizeApiError } from "../../utils/apiErrors";

import "../../styles/account.css";
import "../../styles/partner.css";

function ActivityProfileCard({
    partnerId,
    activity,
    canManage,
}) {
    const { i18n } = useTranslation();
    const queryClient = useQueryClient();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [expanded, setExpanded] = useState(false);

    const queryKey = [
        "partner",
        partnerId,
        "activity-profile",
        activity.public_id,
        activity.code,
    ];

    const query = useQuery({
        queryKey,

        queryFn: () =>
            partnerService.getActivityProfile(
                partnerId,
                activity.public_id,
                activity.code
            ),

        enabled: expanded,
    });

    const name = ar
        ? activity.name_ar ||
            activity.name_en ||
            activity.code
        : activity.name_en ||
            activity.name_ar ||
            activity.code;

    const editable =
        canManage &&
        activity.status !== "suspended" &&
        query.data?.status !== "suspended";

    return (
        <article className="activity-profile-card">
            <button
                type="button"
                className="activity-profile-header"
                aria-expanded={expanded}
                onClick={() =>
                    setExpanded((previous) => !previous)
                }
            >
                <div className="activity-profile-icon">
                    <Sprout size={24} />
                </div>

                <div className="activity-profile-title">
                    <strong>{name}</strong>

                    <small>
                        {t(
                            "إدارة الملف المتخصص",
                            "Manage specialized profile"
                        )}
                    </small>
                </div>

                {expanded
                    ? <ChevronUp size={20} />
                    : <ChevronDown size={20} />}
            </button>

            {expanded && (
                <div className="activity-profile-body">
                    {query.isPending && (
                        <div
                            className="activity-profile-loading"
                            role="status"
                        >
                            <LoaderCircle
                                size={24}
                                className="animate-spin"
                            />

                            {t(
                                "جاري تحميل البيانات...",
                                "Loading profile..."
                            )}
                        </div>
                    )}

                    {query.isError && (
                        <div
                            className="account-error"
                            role="alert"
                        >
                            <p>
                                {
                                    normalizeApiError(
                                        query.error
                                    ).message
                                }
                            </p>

                            <button
                                type="button"
                                className="account-secondary"
                                onClick={() => query.refetch()}
                            >
                                {t(
                                    "إعادة المحاولة",
                                    "Retry"
                                )}
                            </button>
                        </div>
                    )}

                    {query.isSuccess && (
                        <ActivityProfileForm
                            partnerId={partnerId}
                            activity={activity}
                            profile={query.data.profile}
                            canManage={editable}
                            onSaved={(result) =>
                                queryClient.setQueryData(
                                    queryKey,
                                    result
                                )
                            }
                        />
                    )}
                </div>
            )}
        </article>
    );
}

export default function PartnerActivityProfiles({
    partnerId,
    activities = [],
    canManage = false,
}) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const supported = activities.filter(
        (activity) =>
            Object.hasOwn(
                activityProfileFields,
                activity.code
            )
    );

    if (!partnerId || supported.length === 0) {
        return null;
    }

    return (
        <section className="account-panel">
            <div className="account-panel-heading">
                <Sprout size={28} />

                <div>
                    <h2>
                        {t(
                            "الملفات المتخصصة للأنشطة",
                            "Specialized activity profiles"
                        )}
                    </h2>

                    <p>
                        {t(
                            "إدارة البيانات التشغيلية والخدمات الخاصة بكل نشاط.",
                            "Manage operational information and services for each activity."
                        )}
                    </p>
                </div>
            </div>

            <div className="activity-profiles-stack">
                {supported.map((activity) => (
                    <ActivityProfileCard
                        key={
                            `${partnerId}:${activity.public_id}`
                        }
                        partnerId={partnerId}
                        activity={activity}
                        canManage={canManage}
                    />
                ))}
            </div>
        </section>
    );
}