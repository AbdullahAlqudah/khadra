import { Link } from "react-router-dom";

import {
    ArrowUpRight,
    ShoppingBag,
    Sprout,
    BookOpen,
    GraduationCap,
    Tractor,
    CreditCard,
    LibraryBig,
    Headphones,
    Building2,
    Handshake,
    LockKeyhole,
} from "lucide-react";

const icons = {
    shopping: ShoppingBag,
    garden: Sprout,
    book: BookOpen,
    expert: GraduationCap,
    equipment: Tractor,
    membership: CreditCard,
    content: LibraryBig,
    support: Headphones,
    business: Building2,
    partner: Handshake,
};

export default function JourneyCard({
    record,
    ar,
    authenticated,
}) {
    const Icon = icons[record.icon] ?? Sprout;

    const needsLogin =
        record.authenticated && !authenticated;

    return (
        <article className="kx-journey-card">
            <div className="kx-card-icon">
                <Icon size={25} aria-hidden="true" />
            </div>

            <h2>{ar ? record.ar : record.en}</h2>

            <p>
                {ar
                    ? record.descriptionAr
                    : record.descriptionEn}
            </p>

            <Link
                className="kx-card-link"
                to={needsLogin ? "/auth/login" : record.path}
            >
                {needsLogin
                    ? (ar ? "سجل الدخول" : "Sign in")
                    : (ar ? "استكشف الخدمة" : "Explore service")}

                {needsLogin
                    ? <LockKeyhole size={16} aria-hidden="true" />
                    : <ArrowUpRight size={17} aria-hidden="true" />}
            </Link>
        </article>
    );
}