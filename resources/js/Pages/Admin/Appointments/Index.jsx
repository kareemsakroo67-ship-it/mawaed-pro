import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const badge = {
    confirmed: 'bg-green-100 text-green-800',
    cancelled: 'bg-red-100 text-red-700',
    completed: 'bg-blue-100 text-blue-800',
    no_show: 'bg-gray-200 text-gray-700',
};

export default function Index({ appointments, filters }) {
    const apply = (patch) => router.get(route('admin.appointments.index'), { ...filters, ...patch }, { preserveState: true });

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Appointments</h2>}>
            <Head title="Appointments" />
            <div className="mx-auto max-w-6xl px-4 py-8">
                <div className="mb-4 flex flex-wrap gap-3">
                    <input
                        defaultValue={filters.q || ''}
                        onKeyDown={(e) => e.key === 'Enter' && apply({ q: e.target.value })}
                        placeholder="Search reference or client"
                        className="rounded-lg border-gray-300 text-sm"
                    />
                    <input type="date" value={filters.date || ''} onChange={(e) => apply({ date: e.target.value || null })} className="rounded-lg border-gray-300 text-sm" />
                    <select value={filters.status || ''} onChange={(e) => apply({ status: e.target.value || null })} className="rounded-lg border-gray-300 text-sm">
                        <option value="">All statuses</option>
                        {['confirmed', 'cancelled', 'completed', 'no_show'].map((s) => <option key={s} value={s}>{s.replace('_', ' ')}</option>)}
                    </select>
                </div>
                <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th className="px-4 py-3">Ref</th><th className="px-4 py-3">When</th><th className="px-4 py-3">Client</th>
                                <th className="px-4 py-3">Doctor</th><th className="px-4 py-3">Service</th><th className="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {appointments.data.map((a) => (
                                <tr key={a.id} className="border-t border-gray-100">
                                    <td className="px-4 py-3 font-mono text-xs">{a.reference}</td>
                                    <td className="px-4 py-3">{a.starts_at.slice(0, 16).replace('T', ' ')}</td>
                                    <td className="px-4 py-3">{a.client.name}</td>
                                    <td className="px-4 py-3">{a.staff.name}</td>
                                    <td className="px-4 py-3">{a.service.name}</td>
                                    <td className="px-4 py-3">
                                        <span className={`rounded-full px-2 py-0.5 text-xs font-semibold ${badge[a.status]}`}>{a.status.replace('_', ' ')}</span>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="mt-4 flex gap-2">
                    {appointments.links.map((l, i) => (
                        <Link key={i} href={l.url || '#'} dangerouslySetInnerHTML={{ __html: l.label }}
                            className={`rounded-lg border px-3 py-1 text-sm ${l.active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300'}`} />
                    ))}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
