import GrowingJourneyNavigation from "../../components/common/GrowingJourneyNavigation";
import AppointmentNotificationPanel from "../../components/agriculture/AppointmentNotificationPanel";
import AppointmentWorkspace from "../../components/agriculture/AppointmentWorkspace";
import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Sprout } from 'lucide-react';
import { useAuthStore } from '../../stores/authStore';
import { agriculturalServicesService as api } from '../../services/agriculturalServicesService';
import {
    ServiceForm,
    RecordList,
    PageControls,
    MutationError,
} from '../../components/agriculture/ServiceWorkspace';
import { requestActions } from '../../components/agriculture/serviceWorkflow';
import ServiceExecutionPanel from '../../components/agriculture/ServiceExecutionPanel';

export default function AgriculturalServicesPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const user = useAuthStore(state => state.user);

    return <CustomerWorkspace key={user?.id || 'guest'} user={user} t={t} ar={ar} />;
}

function CustomerWorkspace({ user, t, ar }) {
    const client = useQueryClient();

    const [tab, setTab] = useState('catalog');
    const [page, setPage] = useState(1);
    const [selected, setSelected] = useState(null);
    const [detail, setDetail] = useState(null);

    const catalog = useQuery({
        queryKey: ['agricultural-catalog', page],
        queryFn: () => api.catalog(page),
        enabled: tab === 'catalog',
    });

    const requests = useQuery({
        queryKey: ['my-agricultural-requests', user?.id, page],
        queryFn: () => api.myRequests(page),
        enabled: Boolean(user && tab === 'requests'),
        gcTime: 0,
        retry: false,
    });

    const details = useQuery({
        queryKey: ['my-agricultural-details', user?.id, detail],
        queryFn: () => api.myDetails(detail),
        enabled: Boolean(user && detail),
        gcTime: 0,
        retry: false,
    });

    const mutation = useMutation({
        mutationFn: ({ method, args }) => api[method](...args),

        onSuccess: async () => {
            setSelected(null);

            await client.invalidateQueries({
                queryKey: ['my-agricultural-requests', user?.id],
            });

            await client.invalidateQueries({
                queryKey: ['my-agricultural-details', user?.id],
            });
        },
    });

    function changeTab(value) {
        setTab(value);
        setPage(1);
        setSelected(null);
        setDetail(null);
        mutation.reset();
    }

    const query = tab === 'catalog' ? catalog : requests;

    const fields = [
        {
            key: 'description',
            label: t('Describe your request', 'وصف الخدمة المطلوبة'),
            type: 'textarea',
            required: true,
            maxLength: 5000,
        },
        {
            key: 'country_code',
            label: t('Country code (JO)', 'رمز الدولة (JO)'),
            default: 'JO',
            required: true,
            pattern: '[A-Z]{2}',
        },
        {
            key: 'region',
            label: t('Region', 'المنطقة'),
            required: true,
            maxLength: 150,
        },
        {
            key: 'preferred_date',
            label: t('Preferred date', 'التاريخ المفضل'),
            type: 'date',
        },
    ];

    return (
        <main dir={ar ? 'rtl' : 'ltr'} className="mx-auto max-w-7xl space-y-6 px-6 py-10">
<GrowingJourneyNavigation />

            <header className="rounded-3xl bg-green-950 p-8 text-white">
                <Sprout size={40} />

                <h1 className="mt-4 text-3xl font-bold">
                    {t('Agricultural services', 'الخدمات الزراعية')}
                </h1>

                <p className="mt-3 text-green-100">
                    {t('Explore services and request a quotation.', 'استكشف الخدمات واطلب عرض سعر.')}
                </p>
            </header>

            <div className="flex flex-wrap gap-3">
                <button className="account-secondary" onClick={() => changeTab('catalog')}>
                    {t('Service catalog', 'دليل الخدمات')}
                </button>

                {user && (
                    <button className="account-secondary" onClick={() => changeTab('requests')}>
                        {t('My requests', 'طلباتي')}
                    </button>
                )}
            </div>

            <MutationError mutation={mutation} t={t} />

            {mutation.isSuccess && (
                <p className="text-green-700">
                    {t('Operation completed.', 'تم تنفيذ العملية.')}
                </p>
            )}

            <RecordList query={query} t={t} render={record => (
                <>
                    <h2 className="text-xl font-bold">
                        {tab === 'catalog'
                            ? ar ? record.name_ar : record.name_en
                            : record.public_id}
                    </h2>

                    <p>{tab === 'catalog'
                        ? ar ? record.description_ar : record.description_en
                        : record.description}</p>

                    <p className="text-sm text-green-700">
                        {record.status || record.service_type}
                    </p>

                    {tab === 'catalog' ? (
                        <button
                            className="account-primary"
                            disabled={!user || mutation.isPending}
                            onClick={() => {
                                mutation.reset();
                                setSelected(record);
                            }}
                        >
                            {user
                                ? t('Request quotation', 'اطلب عرض سعر')
                                : t('Login required', 'يجب تسجيل الدخول')}
                        </button>
                    ) : (
                        <button className="account-secondary" onClick={() => setDetail(record.public_id)}>
                            {t('View details', 'عرض التفاصيل')}
                        </button>
                    )}
                </>
            )} />

            <PageControls data={query.data} page={page} setPage={setPage} t={t} />

            {selected && user && (
                <section className="account-stack">
                    <h2 className="text-xl font-bold">
                        {ar ? selected.name_ar : selected.name_en}
                    </h2>

                    <ServiceForm
                        key={selected.public_id}
                        fields={fields}
                        pending={mutation.isPending}
                        label={t('Submit request', 'إرسال الطلب')}
                        onSubmit={payload => mutation.mutate({
                            method: 'request',
                            args: [selected.public_id, payload],
                        })}
                    />
                </section>
            )}

            {detail && details.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}

            {details.isError && (
                <p role="alert">{t('Unable to load details.', 'تعذر تحميل التفاصيل.')}</p>
            )}

            {detail && details.data && (
                <section className="account-panel account-stack">
                    <h2 className="text-xl font-bold">
                        {ar ? details.data.service.name_ar : details.data.service.name_en}
                    </h2>

                    <p>{details.data.request.description}</p>
                    <p>{details.data.request.status}</p>

                    <AppointmentNotificationPanel />

                    <AppointmentWorkspace
                        scope="customer"
                        requestId={detail}
                        requestStatus={details.data.request.status}
                    />

                    <ServiceExecutionPanel
                        key={detail}
                        data={details.data}
                        ar={ar}
                        user={user}
                    />

                    {(details.data.quotes || []).map(quote => (
                        <article key={quote.public_id} className="rounded-xl border p-4 space-y-3">
                            <p className="text-xl font-bold">
                                {quote.amount} {quote.currency_code}
                            </p>

                            <p>{quote.scope}</p>
                            <p>{t('Valid until', 'صالح حتى')}: {quote.valid_until}</p>
                            <p>{quote.status}</p>

                            {quote.status === 'offered' &&
                                requestActions(details.data.request.status).includes('accept') && (
                                <button
                                    className="account-primary"
                                    disabled={mutation.isPending}
                                    onClick={() => {
                                        if (window.confirm(t('Accept this quotation?', 'قبول عرض السعر؟'))) {
                                            mutation.mutate({
                                                method: 'accept',
                                                args: [detail, quote.public_id],
                                            });
                                        }
                                    }}
                                >
                                    {t('Accept quotation', 'قبول العرض')}
                                </button>
                            )}
                        </article>
                    ))}

                    {requestActions(details.data.request.status).includes('cancel') && (
                        <button
                            className="account-secondary"
                            disabled={mutation.isPending}
                            onClick={() => {
                                if (window.confirm(t('Cancel this request?', 'إلغاء الطلب؟'))) {
                                    mutation.mutate({
                                        method: 'cancel',
                                        args: [detail],
                                    });
                                }
                            }}
                        >
                            {t('Cancel request', 'إلغاء الطلب')}
                        </button>
                    )}

                    <p className="text-sm opacity-70">
                        {t('Accepting a quotation does not process payment.', 'قبول عرض السعر لا ينفذ عملية دفع.')}
                    </p>
                </section>
            )}
        </main>
    );
}