import { useState } from "react";
import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { LayoutGrid, ArrowUpRight } from 'lucide-react';
import { useAuthStore } from '../../stores/authStore';
import { adminModules } from '../../components/integration/adminModules';

const groups = [
    ['Operations', 'العمليات'],
    ['Agriculture', 'الزراعة'],
    ['Finance', 'المالية'],
    ['Workforce', 'الموارد البشرية'],
    ['Platform', 'إدارة المنصة'],
];

export default function AdminModuleCenterPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const user = useAuthStore(state => state.user);

    const [search, setSearch] = useState("");

    const keyword = search.trim().toLowerCase();

    const visibleModules = adminModules.filter(module =>
        !keyword ||
        [module.ar, module.en, module.path, module.group]
            .some(value =>
                String(value || "").toLowerCase().includes(keyword)
            )
    );

    if (!user?.roles?.includes('super_admin')) {
        return <p>{ar ? 'غير مصرح بالوصول' : 'Access denied'}</p>;
    }

    return (
        <main className="account-stack" dir={ar ? 'rtl' : 'ltr'}>
            <header className="rounded-3xl bg-green-950 p-8 text-white">
                <LayoutGrid size={40} />

                <h1 className="mt-4 text-3xl font-bold">
                    {ar ? 'مركز إدارة خضراء' : 'Khadra Management Center'}
                </h1>

                <p className="mt-3 text-green-100">
                    {ar
                        ? 'جميع الأنظمة الإدارية في مكان واحد'
                        : 'All registered management modules in one place'}
                </p>
            </header>

            <section className="account-panel">
                <label className="account-field">
                    <span>
                        {ar ? "البحث عن نظام إداري" : "Find a management module"}
                    </span>

                    <input
                        type="search"
                        value={search}
                        onChange={event => setSearch(event.target.value)}
                        placeholder={ar ? "اسم النظام..." : "Module name..."}
                    />
                </label>

                <p className="mt-3 text-sm text-gray-500" role="status">
                    {ar ? "عدد النتائج: " : "Results: "}
                    {visibleModules.length}
                </p>
            </section>

            {groups
                .filter(([group]) =>
                    visibleModules.some(module => module.group === group)
                )
                .map(([group, arabic]) => (
                <section key={group} className="account-panel account-stack">
                    <h2 className="text-xl font-bold">
                        {ar ? arabic : group}
                    </h2>

                    <div className="grid gap-4 md:grid-cols-3">
                        {visibleModules
                            .filter(module => module.group === group)
                            .map(module => (
                                <Link
                                    key={module.path}
                                    to={module.path}
                                    className="flex items-center justify-between rounded-xl border p-5 hover:border-green-600"
                                >
                                    <span>{ar ? module.ar : module.en}</span>
                                    <ArrowUpRight size={18} />
                                </Link>
                            ))}
                    </div>
                </section>
            ))}
        </main>
    );
}