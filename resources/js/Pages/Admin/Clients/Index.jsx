import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Link, router } from '@inertiajs/react';
import { useLang } from '@/admin-i18n';

const phoneKey = (p) => {
    const d = (p || '').replace(/\D+/g, '');
    return d.length >= 10 ? d.slice(-10) : d;
};

export default function Index({ clients, filters, no_show_counts = {} }) {
    const { t } = useLang();
    const search = (e) => {
        e.preventDefault();
        router.get(route('admin.clients.index'), { q: new FormData(e.target).get('q') || undefined }, { preserveState: true });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.clients')}</h2>}>
            <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <form onSubmit={search} className="mb-4 flex gap-2">
                    <input name="q" defaultValue={filters.q || ''} placeholder="Search name or phone"
                           className="w-64 rounded-lg border-gray-300 text-sm" />
                    <button className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Search</button>
                </form>

                <div className="overflow-hidden rounded-xl bg-white shadow-sm">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
                            <tr>
                                <th className="px-4 py-3">Client</th>
                                <th className="px-4 py-3">Phone</th>
                                <th className="px-4 py-3">Visits</th>
                                <th className="px-4 py-3">Upcoming</th>
                                <th className="px-4 py-3">Last visit</th>
                                <th className="px-4 py-3">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            {clients.data.map((c) => (
                                <tr key={c.id} className="border-t border-gray-100">
                                    <td className="px-4 py-3">
                                        <Link href={route('admin.clients.show', c.id)} className="font-medium text-indigo-700 hover:underline">
                                            {c.name}
                                        </Link>
                                    </td>
                                    <td className="px-4 py-3" dir="ltr">
                                        {c.phone}
                                        {(no_show_counts[phoneKey(c.phone)] || 0) > 0 && (
                                            <span className="ml-1 rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800" dir="rtl">
                                                ⚠️ غاب {no_show_counts[phoneKey(c.phone)]}×
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3">{c.visits}</td>
                                    <td className="px-4 py-3">{c.upcoming}</td>
                                    <td className="px-4 py-3 text-gray-500">{c.last_visit ? c.last_visit.slice(0, 10) : '—'}</td>
                                    <td className="px-4 py-3">{c.notes_count}</td>
                                </tr>
                            ))}
                            {clients.data.length === 0 && (
                                <tr><td colSpan="6" className="px-4 py-8 text-center text-gray-400">No clients yet</td></tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="mt-4 flex gap-1">
                    {clients.links.map((l, i) => (
                        <Link key={i} href={l.url || '#'} preserveState
                              className={`rounded px-3 py-1 text-sm ${l.active ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600'} ${!l.url ? 'opacity-40' : ''}`}
                              dangerouslySetInnerHTML={{ __html: l.label }} />
                    ))}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
