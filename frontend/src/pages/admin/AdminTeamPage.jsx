import { useState } from "react";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { Navigate } from "react-router-dom";
import { useAuthStore } from "../../stores/authStore";
import { adminTeamService } from "../../services/adminTeamService";
import adminBusinessService from "../../services/adminBusinessService";
import "../../styles/account.css";
import "../../styles/onboarding.css";

const initialForm = {
    department_public_id: "",
    code: "",
    name_ar: "",
    name_en: "",
    team_type: "field",
    description: "",
};

export default function AdminTeamPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;
    const user = useAuthStore((state) => state.user);
    const client = useQueryClient();

    const canView = ["organizations.view", "employees.view"].every(
        (permission) => user?.permissions?.includes(permission)
    );

    const [organization, setOrganization] = useState("");
    const [team, setTeam] = useState("");
    const [page, setPage] = useState(1);
    const [form, setForm] = useState(initialForm);
    const [error, setError] = useState("");
    const [notice, setNotice] = useState("");

    const organizations = useQuery({
        queryKey: ["admin", "team-organizations"],
        queryFn: () => adminBusinessService.organizations({ page: 1 }),
        enabled: canView,
    });

    const departments = useQuery({
        queryKey: ["admin", "team-departments", organization],
        queryFn: () => adminTeamService.departments(organization),
        enabled: canView && Boolean(organization),
    });

    const teams = useQuery({
        queryKey: ["admin", "teams", organization, page],
        queryFn: () => adminTeamService.teams(organization, { page }),
        enabled: canView && Boolean(organization),
    });

    const members = useQuery({
        queryKey: ["admin", "team-members", organization, team],
        queryFn: () => adminTeamService.members(organization, team),
        enabled: canView && Boolean(organization && team),
    });

    const create = useMutation({
        mutationFn: () => adminTeamService.create(organization, form),
        onSuccess: async () => {
            setForm(initialForm);
            setError("");
            setNotice(t("تم إنشاء الفريق", "Team created"));
            await client.invalidateQueries({
                queryKey: ["admin", "teams", organization],
            });
        },
        onError: (err) => {
            setNotice("");
            setError(err.response?.data?.message || err.message);
        },
    });

    if (!canView) return <Navigate to="/forbidden" replace />;

    function change(event) {
        setForm((previous) => ({
            ...previous,
            [event.target.name]: event.target.value,
        }));
    }

    return (
        <section className="space-y-6 p-6">
            <h1 className="text-2xl font-bold">
                {t("إدارة الفرق", "Teams Management")}
            </h1>

            <select
                className="w-full rounded-lg border p-3"
                value={organization}
                onChange={(event) => {
                    setOrganization(event.target.value);
                    setTeam("");
                    setPage(1);
                    setForm(initialForm);
                    setNotice("");
                    setError("");
                }}
            >
                <option value="">
                    {t("اختر المؤسسة", "Select organization")}
                </option>
                {organizations.data?.items?.map((item) => (
                    <option key={item.public_id} value={item.public_id}>
                        {(ar ? item.name_ar : item.name_en) || item.public_id}
                    </option>
                ))}
            </select>

            {organizations.isError && (
                <p role="alert">{organizations.error.message}</p>
            )}

            {organization && (
                <>
                    <form
                        className="space-y-3 rounded-xl border p-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            create.mutate();
                        }}
                    >
                        <h2 className="font-semibold">
                            {t("إنشاء فريق", "Create team")}
                        </h2>

                        <select
                            required
                            name="department_public_id"
                            value={form.department_public_id}
                            onChange={change}
                            className="w-full rounded border p-2"
                        >
                            <option value="">
                                {t("اختر القسم", "Select department")}
                            </option>
                            {departments.data?.items?.map((item) => (
                                <option key={item.public_id} value={item.public_id}>
                                    {ar ? item.name_ar : item.name_en}
                                </option>
                            ))}
                        </select>

                        {[
                            ["code", t("الرمز", "Code")],
                            ["name_ar", t("الاسم العربي", "Arabic name")],
                            ["name_en", t("الاسم الإنجليزي", "English name")],
                        ].map(([name, label]) => (
                            <input
                                key={name}
                                name={name}
                                aria-label={label}
                                placeholder={label}
                                required
                                value={form[name]}
                                onChange={change}
                                className="w-full rounded border p-2"
                            />
                        ))}

                        <select
                            name="team_type"
                            value={form.team_type}
                            onChange={change}
                            className="w-full rounded border p-2"
                        >
                            <option value="field">
                                {t("ميداني", "Field")}
                            </option>
                            <option value="operational">
                                {t("تشغيلي", "Operational")}
                            </option>
                        </select>

                        <textarea
                            name="description"
                            value={form.description}
                            onChange={change}
                            placeholder={t("الوصف", "Description")}
                            className="w-full rounded border p-2"
                        />

                        <button
                            disabled={create.isPending}
                            className="rounded-lg bg-green-700 px-5 py-2 text-white"
                        >
                            {t("إنشاء الفريق", "Create team")}
                        </button>

                        {error && <p role="alert" className="text-red-600">{error}</p>}
                        {notice && <p role="status" className="text-green-700">{notice}</p>}
                    </form>

                    {teams.isPending && <p>{t("جاري التحميل", "Loading")}</p>}
                    {teams.isError && <p role="alert">{teams.error.message}</p>}

                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-start">
                            <thead>
                                <tr>
                                    <th className="p-3">{t("الرمز", "Code")}</th>
                                    <th>{t("الفريق", "Team")}</th>
                                    <th>{t("الحالة", "Status")}</th>
                                    <th>{t("الأعضاء", "Members")}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {teams.data?.items?.map((item) => (
                                    <tr key={item.public_id} className="border-t">
                                        <td className="p-3">{item.code}</td>
                                        <td>{ar ? item.name_ar : item.name_en}</td>
                                        <td>{item.status}</td>
                                        <td>
                                            <button
                                                type="button"
                                                className="text-green-700 underline"
                                                onClick={() => setTeam(item.public_id)}
                                            >
                                                {t("عرض", "View")}
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex gap-4">
                        <button
                            disabled={page === 1}
                            onClick={() => setPage(page - 1)}
                        >
                            {t("السابق", "Previous")}
                        </button>
                        <span>{page}</span>
                        <button
                            disabled={page >= (teams.data?.meta?.last_page || 1)}
                            onClick={() => setPage(page + 1)}
                        >
                            {t("التالي", "Next")}
                        </button>
                    </div>

                    {team && (
                        <div className="rounded-xl border p-4">
                            <h2 className="font-semibold">
                                {t("أعضاء الفريق", "Team members")}
                            </h2>
                            {members.isError && <p role="alert">{members.error.message}</p>}
                            {members.data?.items?.map((member) => (
                                <div key={member.id} className="border-b py-3">
                                    {member.employee?.employee_number}
                                    {" - "}
                                    {member.team_role}
                                </div>
                            ))}
                        </div>
                    )}
                </>
            )}
        </section>
    );
}
