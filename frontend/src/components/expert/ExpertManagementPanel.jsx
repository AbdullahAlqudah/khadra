import AppointmentWorkspace from "../agriculture/AppointmentWorkspace";
import { useTranslation } from "react-i18next";
import { useQuery, useQueryClient } from "@tanstack/react-query";

import {
    GraduationCap,
    LoaderCircle,
} from "lucide-react";

import expertService from "../../services/expertService";

import ExpertProfileForm from "./ExpertProfileForm";
import ExpertPublicationPanel from "./ExpertPublicationPanel";
import QualificationsPanel from "./QualificationsPanel";

import { normalizeApiError } from "../../utils/apiErrors";

import "../../styles/account.css";
import "../../styles/expert.css";

export default function ExpertManagementPanel() {
    const { i18n } = useTranslation();
    const queryClient = useQueryClient();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const profileQuery = useQuery({
        queryKey: ["expert", "profile"],

        queryFn: async () => {
            try {
                return await expertService.getProfile();
            } catch (failure) {
                if (failure.response?.status === 404) {
                    return null;
                }

                throw failure;
            }
        },
    });

    const specializationsQuery = useQuery({
        queryKey: ["expert", "specializations"],

        queryFn: expertService.specializations,
    });

    if (
        profileQuery.isPending ||
        specializationsQuery.isPending
    ) {
        return (
            <div
                className="activity-profile-loading"
                role="status"
            >
                <LoaderCircle
                    size={26}
                    className="animate-spin"
                />

                {t(
                    "جاري تحميل بيانات الخبير...",
                    "Loading expert information..."
                )}
            </div>
        );
    }

    if (
        profileQuery.isError ||
        specializationsQuery.isError
    ) {
        return (
            <div className="account-error" role="alert">
                {
                    normalizeApiError(
                        profileQuery.error ||
                        specializationsQuery.error
                    ).message
                }

                <button
                    type="button"
                    className="account-secondary"
                    onClick={() => {
                        profileQuery.refetch();
                        specializationsQuery.refetch();
                    }}
                >
                    {t("إعادة المحاولة", "Retry")}
                </button>
            </div>
        );
    }

    const profile = profileQuery.data;

    const specializations =
        specializationsQuery.data || [];

    return (
        <div className="expert-management-stack">
            <section className="account-panel">
                <div className="account-panel-heading">
                    <GraduationCap size={30} />

                    <div>
                        <h2>
                            {t(
                                "إدارة الملف المهني للخبير",
                                "Expert professional management"
                            )}
                        </h2>

                        <p>
                            {t(
                                "الملف المهني والتخصصات والاستشارات الزراعية.",
                                "Professional profile, specializations and agricultural consultations."
                            )}
                        </p>
                    </div>
                </div>

                <ExpertProfileForm
                    profile={profile}
                    specializations={specializations}
                    onSaved={(result) =>
                        queryClient.setQueryData(
                            ["expert", "profile"],
                            result
                        )
                    }
                />
            </section>

            {profile && (
                <ExpertPublicationPanel
                    profile={profile}
                    onChanged={async (result) => {
                        queryClient.setQueryData(
                            ["expert", "profile"],
                            (previous) =>
                                previous
                                    ? {
                                        ...previous,
                                        is_public: result.is_public,
                                    }
                                    : previous
                        );

                        await queryClient.invalidateQueries({
                            queryKey: ["expert", "profile"],
                        });
                    }}
                />
            )}

            <QualificationsPanel
                specializations={specializations}
            />

            {profile && (
                <AppointmentWorkspace scope="expert" />
            )}
        </div>
    );
}