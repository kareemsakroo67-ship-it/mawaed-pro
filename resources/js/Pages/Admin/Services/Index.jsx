import { Head, Link } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useLang } from '@/admin-i18n';

export default function Index({ services }) {
    const { t } = useLang();
    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.services')}</h2>}>
            <Head title="Services" />
            <div className="mx-auto max-w-5xl px-4 py-8">
                <div className="mb-4 flex justify-end">
                    <Link href={route('admin.services.create')} className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">
                        New service
                    </Link>
                </div>
                <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th className="px-4 py-3">Name</th><th className="px-4 py-3">Duration</th>
                                <th className="px-4 py-3">Price</th><th className="px-4 py-3">Doctors</th>
                                <th className="px-4 py-3">Bookings</th><th className="px-4 py-3">Status</th><th className="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            {services.map((s) => (
                                <tr key={s.id} className="border-t border-gray-100">
                                    <td className="px-4 py-3 font-medium text-gray-900">{s.name}</td>
                                    <td className="px-4 py-3">{s.duration_minutes} min</td>
                                    <td className="px-4 py-3">{s.price_egp} EGP</td>
                                    <td className="px-4 py-3">{s.staff.map((d) => d.name).join(', ') || '-'}</td>
                                    <td className="px-4 py-3">{s.appointments_count}</td>
                                    <td className="px-4 py-3">
                                        <span className={`rounded-full px-2 py-0.5 text-xs font-semibold ${s.active ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600'}`}>
                                            {s.active ? 'active' : 'hidden'}
                                        </span>
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <Link href={route('admin.services.edit', s.id)} className="text-indigo-600 hover:underline">Edit</Link>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
