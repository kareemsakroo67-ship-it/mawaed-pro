import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Link, useForm } from '@inertiajs/react';

const statusAr = { confirmed: 'مؤكد', cancelled: 'ملغي', completed: 'تم', no_show: 'ما جهش' };

export default function Show({ client, appointments, notes, past_no_shows }) {
    const note = useForm({ body: '' });
    const submit = (e) => {
        e.preventDefault();
        note.post(route('admin.clients.notes.store', client.id), { onSuccess: () => note.reset() });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{client.name}</h2>}>
            <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <Link href={route('admin.clients.index')} className="text-sm text-indigo-600 hover:underline">&larr; All clients</Link>

                <div className="mt-4 grid gap-6 lg:grid-cols-3">
                    <div className="rounded-xl bg-white p-6 shadow-sm">
                        <h3 className="font-semibold text-gray-900">Contact</h3>
                        <div className="mt-3 space-y-1 text-sm text-gray-600">
                            <div dir="ltr">{client.phone || '—'}</div>
                            <div dir="ltr">{client.email || '—'}</div>
                            {past_no_shows > 0 && (
                                <div className="pt-2">
                                    <span className="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800" dir="rtl">
                                        ⚠️ غاب {past_no_shows}× قبل كده
                                    </span>
                                </div>
                            )}
                        </div>

                        <h3 className="mt-6 font-semibold text-gray-900">Notes — ملاحظات</h3>
                        <form onSubmit={submit} className="mt-3">
                            <textarea value={note.data.body} onChange={(e) => note.setData('body', e.target.value)}
                                      rows="3" placeholder="حساسية من دواء، يفضل دكتور معين…"
                                      className="w-full rounded-lg border-gray-300 text-sm" />
                            <button disabled={note.processing}
                                    className="mt-2 rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-semibold text-white disabled:opacity-50">
                                Add note
                            </button>
                        </form>
                        <ul className="mt-4 space-y-3">
                            {notes.map((n) => (
                                <li key={n.id} className="rounded-lg bg-gray-50 p-3 text-sm">
                                    <div className="text-gray-800" dir="auto">{n.body}</div>
                                    <div className="mt-1 text-xs text-gray-400">{n.author} · {n.created_at}</div>
                                </li>
                            ))}
                            {notes.length === 0 && <li className="text-sm text-gray-400">No notes yet</li>}
                        </ul>
                    </div>

                    <div className="rounded-xl bg-white p-6 shadow-sm lg:col-span-2">
                        <h3 className="font-semibold text-gray-900">Visit history — سجل الزيارات</h3>
                        <table className="mt-4 w-full text-sm">
                            <thead>
                                <tr className="text-left text-gray-500">
                                    <th className="pb-2">When</th><th className="pb-2">Service</th><th className="pb-2">Doctor</th><th className="pb-2">Status</th><th className="pb-2">Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                {appointments.map((a) => (
                                    <tr key={a.id} className="border-t border-gray-100">
                                        <td className="py-2" dir="ltr">{a.starts_at.slice(0, 16).replace('T', ' ')}</td>
                                        <td className="py-2">{a.service.name}</td>
                                        <td className="py-2">{a.staff.name}</td>
                                        <td className="py-2">{statusAr[a.status] || a.status}</td>
                                        <td className="py-2">{a.service.price_egp} EGP</td>
                                    </tr>
                                ))}
                                {appointments.length === 0 && (
                                    <tr><td colSpan="5" className="py-6 text-center text-gray-400">No visits yet</td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
