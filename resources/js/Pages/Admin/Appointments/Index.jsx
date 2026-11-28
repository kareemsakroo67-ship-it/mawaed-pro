import { Head, Link, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useState } from 'react';
import { useLang } from '@/admin-i18n';

const badge = {
    confirmed: 'bg-green-100 text-green-800',
    cancelled: 'bg-red-100 text-red-700',
    completed: 'bg-blue-100 text-blue-800',
    no_show: 'bg-gray-200 text-gray-700',
};

function RescheduleForm({ appointment, onDone }) {
    const { data, setData, post, processing, errors } = useForm({ date: '', time: '' });
    return (
        <form
            onSubmit={(e) => { e.preventDefault(); post(route('admin.appointments.reschedule', appointment.id), { onSuccess: onDone }); }}
            className="mt-2 flex flex-wrap items-center gap-2"
        >
            <input type="date" value={data.date} onChange={(e) => setData('date', e.target.value)} className="rounded-lg border-gray-300 text-xs" required />
            <input type="time" value={data.time} onChange={(e) => setData('time', e.target.value)} className="rounded-lg border-gray-300 text-xs" required />
            <button disabled={processing} className="rounded-lg bg-indigo-600 px-3 py-1 text-xs font-semibold text-white">Move</button>
            {errors.time && <span className="text-xs text-red-600">{errors.time}</span>}
        </form>
    );
}

export default function Index({ appointments, filters, no_show_counts = {} }) {
    const { t } = useLang();
    const phoneKey = (p) => { const d = (p || '').replace(/\D+/g, ''); return d.length >= 10 ? d.slice(-10) : d; };
    const apply = (patch) => router.get(route('admin.appointments.index'), { ...filters, ...patch }, { preserveState: true });
    const [moving, setMoving] = useState(null);

    const cancel = (a) => {
        if (confirm(`Cancel ${a.reference}? The time becomes bookable again.`)) {
            router.post(route('admin.appointments.cancel', a.id));
        }
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.appointments')}</h2>}>
            <Head title="Appointments" />
            <div className="mx-auto max-w-6xl px-4 py-8">
                <div className="mb-4 flex flex-wrap items-center gap-3">
                    <input
                        defaultValue={filters.q || ''}
                        onKeyDown={(e) => e.key === 'Enter' && apply({ q: e.target.value })}
                        placeholder="Search reference, client or phone"
                        className="rounded-lg border-gray-300 text-sm"
                    />
                    <input type="date" value={filters.date || ''} onChange={(e) => apply({ date: e.target.value || null })} className="rounded-lg border-gray-300 text-sm" />
                    <select value={filters.status || ''} onChange={(e) => apply({ status: e.target.value || null })} className="rounded-lg border-gray-300 text-sm">
                        <option value="">All statuses</option>
                        {['confirmed', 'cancelled', 'completed', 'no_show'].map((s) => <option key={s} value={s}>{s.replace('_', ' ')}</option>)}
                    </select>
                    <a
                            href={route('admin.appointments.export', { ...filters })}
                            className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Export CSV
                        </a>
                        <Link
                        href={route('admin.appointments.create')}
                        className="ms-auto rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        + Add booking
                    </Link>
                </div>
                <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th className="px-4 py-3">Ref</th><th className="px-4 py-3">When</th><th className="px-4 py-3">Client</th>
                                <th className="px-4 py-3">Doctor</th><th className="px-4 py-3">Service</th><th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {appointments.data.map((a) => (
                                <tr key={a.id} className="border-t border-gray-100 align-top">
                                    <td className="px-4 py-3 font-mono text-xs">{a.reference}</td>
                                    <td className="px-4 py-3" dir="ltr">{a.starts_at.slice(0, 16).replace('T', ' ')}</td>
                                    <td className="px-4 py-3">
                                        {a.client ? a.client.name : a.guest_name}
                                        <div className="text-xs text-gray-400" dir="ltr">
                                            {a.client ? a.client.phone : a.guest_phone}
                                            {(no_show_counts[phoneKey(a.client ? a.client.phone : a.guest_phone)] || 0) > 0 && (
                                                <span className="ml-1 rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800" dir="rtl">
                                                    ⚠️ غاب {no_show_counts[phoneKey(a.client ? a.client.phone : a.guest_phone)]}×
                                                </span>
                                            )}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3">{a.staff.name}</td>
                                    <td className="px-4 py-3">{a.service.name}</td>
                                    <td className="px-4 py-3">
                                        <span className={`rounded-full px-2 py-0.5 text-xs font-semibold ${badge[a.status]}`}>{a.status.replace('_', ' ')}</span>
                                    </td>
                                    <td className="px-4 py-3">
                                        {a.status === 'confirmed' && (
                                            <div className="flex flex-col gap-1">
                                                <button onClick={() => setMoving(moving === a.id ? null : a.id)} className="text-left text-xs font-medium text-indigo-600 hover:underline">
                                                    {moving === a.id ? 'Close' : 'Reschedule'}
                                                </button>
                                                {a.remind_url && (
                                                    <a href={a.remind_url} target="_blank" rel="noopener" className="text-xs font-medium text-green-700 hover:underline">Remind (WhatsApp)</a>
                                                )}
                                                <button onClick={() => cancel(a)} className="text-left text-xs font-medium text-red-600 hover:underline">Cancel</button>
                                                {moving === a.id && <RescheduleForm appointment={a} onDone={() => setMoving(null)} />}
                                            </div>
                                        )}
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
