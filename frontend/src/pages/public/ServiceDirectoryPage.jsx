import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import {
    Sprout,
    Leaf,
    ArrowUpRight,
    Tractor,
    BookOpen,
} from 'lucide-react';

import { publicServices } from '../../components/integration/publicServices';

const groups = [
    ['Agriculture', 'الزراعة والمعرفة', Leaf],
    ['Services', 'الخدمات الزراعية', Tractor],
    ['Community', 'المعرفة والمجتمع', BookOpen],
];

export default function ServiceDirectoryPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');

    return (
        <main
            dir={ar ? 'rtl' : 'ltr'}
            className="mx-auto max-w-7xl space-y-10 px-6 py-10"
        >
            <header className="rounded-3xl bg-green-950 p-10 text-white">
                <Sprout size={48} />

                <h1 className="mt-5 text-4xl font-bold">
                    {ar
                        ? 'اكتشف عالم خضراء'
                        : 'Discover Khadra'}
                </h1>

                <p className="mt-4 max-w-2xl text-green-100">
                    {ar
                        ? 'خدمات زراعية ومعرفة وأدوات رقمية في منصة واحدة.'
                        : 'Agricultural services, knowledge and digital tools in one platform.'}
                </p>
            </header>

            {groups.map(([group, arabic, Icon]) => {
                const services = publicServices.filter(
                    service => service.group === group
                );

                if (!services.length) return null;

                return (
                    <section key={group} className="space-y-5">
                        <div className="flex items-center gap-3">
                            <Icon className="text-green-700" />

                            <h2 className="text-2xl font-bold">
                                {ar ? arabic : group}
                            </h2>
                        </div>

                        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {services.map(service => (
                                <Link
                                    key={service.path}
                                    to={service.path}
                                    className="account-panel flex items-center justify-between gap-4 rounded-2xl border p-6 transition hover:border-green-600 hover:shadow-md"
                                >
                                    <span className="font-semibold">
                                        {ar ? service.ar : service.en}
                                    </span>

                                    <ArrowUpRight
                                        size={20}
                                        className="text-green-700"
                                    />
                                </Link>
                            ))}
                        </div>
                    </section>
                );
            })}
        </main>
    );
}