import { Head, Link, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useLang } from '@/admin-i18n';

export default function Form({ service, staff, assigned }) {
    const { t } = useLang();
    const { data, setData, post, put, processing, errors } = useForm({
        name: service?.name || '',
        slug: service?.slug || '',
        description: service?.description || '',
        duration_minutes: service?.duration_minutes || 30,
        price_egp: service?.price_egp || 0,
        active: service ? Boolean(service.active) : true,
        staff: assigned || [],
    });

    const submit = (e) => {
        e.preventDefault();
        service ? put(route('admin.services.update', service.id)) : post(route('admin.services.store'));
    };

    const toggleStaff = (id) => {
        setData('staff', data.staff.includes(id) ? data.staff.filter((s) => s !== id) : [...data.staff, id]);
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{service ? t('page.edit-service') : t('page.new-service')}</h2>}>
            <Head title={service ? t('page.edit-service') : t('page.new-service')} />
            <div className="mx-auto max-w-2xl px-4 py-8">
                <form onSubmit={submit} className="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div>
                        <label className="block text-sm font-medium text-gray-700">Name</label>
                        <input value={data.name} onChange={(e) => setData('name', e.target.value)} className="mt-1 w-full rounded-lg border-gray-300" />
                        {errors.name && <p className="mt-1 text-sm text-red-600">{errors.name}</p>}
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700">Slug (URL)</label>
                        <input value={data.slug} onChange={(e) => setData('slug', e.target.value)} className="mt-1 w-full rounded-lg border-gray-300" />
                        {errors.slug && <p className="mt-1 text-sm text-red-600">{errors.slug}</p>}
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700">Description</label>
                        <textarea value={data.description} onChange={(e) => setData('description', e.target.value)} rows={3} className="mt-1 w-full rounded-lg border-gray-300" />
                    </div>
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Duration (minutes)</label>
                            <input type="number" min="15" step="15" value={data.duration_minutes} onChange={(e) => setData('duration_minutes', e.target.value)} className="mt-1 w-full rounded-lg border-gray-300" />
                            {errors.duration_minutes && <p className="mt-1 text-sm text-red-600">{errors.duration_minutes}</p>}
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Price (EGP)</label>
                            <input type="number" min="0" value={data.price_egp} onChange={(e) => setData('price_egp', e.target.value)} className="mt-1 w-full rounded-lg border-gray-300" />
                            {errors.price_egp && <p className="mt-1 text-sm text-red-600">{errors.price_egp}</p>}
                        </div>
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700">Doctors who provide it</label>
                        <div className="mt-2 flex flex-wrap gap-3">
                            {staff.map((d) => (
                                <label key={d.id} className="flex items-center gap-2 text-sm">
                                    <input type="checkbox" checked={data.staff.includes(d.id)} onChange={() => toggleStaff(d.id)} className="rounded border-gray-300" />
                                    {d.name}
                                </label>
                            ))}
                        </div>
                    </div>
                    <label className="flex items-center gap-2 text-sm">
                        <input type="checkbox" checked={data.active} onChange={(e) => setData('active', e.target.checked)} className="rounded border-gray-300" />
                        Visible to clients
                    </label>
                    <div className="flex gap-3">
                        <button disabled={processing} className="rounded-lg bg-indigo-600 px-5 py-2 font-semibold text-white disabled:opacity-40">
                            {service ? 'Save changes' : 'Create service'}
                        </button>
                        <Link href={route('admin.services.index')} className="rounded-lg px-5 py-2 text-gray-600">Cancel</Link>
                    </div>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
