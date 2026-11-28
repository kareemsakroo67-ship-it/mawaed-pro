import { Head, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useLang } from '@/admin-i18n';

export default function Settings({ settings, flash }) {
    const { t } = useLang();
    const { data, setData, put, processing, errors } = useForm({
        name: settings.name || '',
        tagline: settings.tagline || '',
        phone: settings.phone || '',
        whatsapp: settings.whatsapp || '',
        address: settings.address || '',
        city: settings.city || '',
        queue_enabled: !!settings.queue_enabled,
    });

    const field = (key, label, dir) => (
        <div>
            <label className="block text-sm font-medium text-gray-700">{label}</label>
            <input
                dir={dir || 'auto'}
                value={data[key]}
                onChange={(e) => setData(key, e.target.value)}
                className="mt-1 w-full rounded-lg border-gray-300"
            />
            {errors[key] && <p className="mt-1 text-sm text-red-600">{errors[key]}</p>}
        </div>
    );

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.settings')}</h2>}>
            <Head title="Business settings" />
            <div className="mx-auto max-w-xl px-4 py-8">
                <p className="text-sm text-gray-500">
                    Shown on the public pages your clients see: name, tagline, address and contact numbers.
                </p>
                {flash?.success && (
                    <div className="mt-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{flash.success}</div>
                )}
                <form
                    onSubmit={(e) => { e.preventDefault(); put(route('admin.settings.update')); }}
                    className="mt-4 space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                >
                    {field('name', 'Business name')}
                    {field('tagline', 'Tagline (the big sentence on the homepage)')}
                    {field('phone', 'Phone', 'ltr')}
                    {field('whatsapp', 'WhatsApp number', 'ltr')}
                    {field('address', 'Address')}
                    {field('city', 'City')}
                    <label className="flex items-center gap-3 rounded-lg border border-gray-200 px-4 py-3">
                        <input type="checkbox" checked={data.queue_enabled} onChange={(e) => setData('queue_enabled', e.target.checked)} className="rounded border-gray-300" />
                        <span className="text-sm font-medium text-gray-700">شغّل الدور الذكي (walk-in queue) — clients can take a number at /queue</span>
                    </label>
                    <button disabled={processing} className="w-full rounded-lg bg-indigo-600 py-3 font-semibold text-white hover:bg-indigo-700 disabled:opacity-40">
                        Save
                    </button>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
