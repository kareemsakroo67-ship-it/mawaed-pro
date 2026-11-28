import { Head, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useEffect, useState } from 'react';
import { useLang } from '@/admin-i18n';

export default function Create({ services, staff }) {
    const { t } = useLang();
    const { data, setData, post, processing, errors } = useForm({
        service_id: '',
        staff_id: '',
        date: '',
        time: '',
        guest_name: '',
        guest_phone: '',
        notes: '',
    });
    const [times, setTimes] = useState([]);
    const [loading, setLoading] = useState(false);

    const service = services.find((s) => s.id === Number(data.service_id));

    // Fetch open times through the public availability endpoint.
    useEffect(() => {
        if (!service || !data.staff_id || !data.date) return;
        setLoading(true);
        fetch(route('booking.availability', { service: service.slug ?? service.id }) + `?staff_id=${data.staff_id}&date=${data.date}`, {
            headers: { Accept: 'application/json' },
        })
            .then((r) => r.json())
            .then((j) => setTimes(j.times || []))
            .catch(() => setTimes([]))
            .finally(() => setLoading(false));
    }, [data.service_id, data.staff_id, data.date]);

    const submit = (e) => {
        e.preventDefault();
        post(route('admin.appointments.store'));
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.add-booking')}</h2>}>
            <Head title="Add booking" />
            <div className="mx-auto max-w-xl px-4 py-8">
                <p className="text-sm text-gray-500">For phone and walk-in clients. Enter their name and number; no account needed.</p>
                <form onSubmit={submit} className="mt-4 space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Client name</label>
                            <input value={data.guest_name} onChange={(e) => setData('guest_name', e.target.value)} className="mt-1 w-full rounded-lg border-gray-300" required />
                            {errors.guest_name && <p className="mt-1 text-sm text-red-600">{errors.guest_name}</p>}
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Phone</label>
                            <input dir="ltr" value={data.guest_phone} onChange={(e) => setData('guest_phone', e.target.value)} className="mt-1 w-full rounded-lg border-gray-300" required />
                            {errors.guest_phone && <p className="mt-1 text-sm text-red-600">{errors.guest_phone}</p>}
                        </div>
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700">Service</label>
                        <select value={data.service_id} onChange={(e) => { setData('service_id', e.target.value); setData('time', ''); }} className="mt-1 w-full rounded-lg border-gray-300" required>
                            <option value="">Choose</option>
                            {services.map((s) => <option key={s.id} value={s.id}>{s.name} ({s.duration_minutes} min)</option>)}
                        </select>
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700">Provider</label>
                        <select value={data.staff_id} onChange={(e) => { setData('staff_id', e.target.value); setData('time', ''); }} className="mt-1 w-full rounded-lg border-gray-300" required>
                            <option value="">Choose</option>
                            {staff.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
                        </select>
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700">Date</label>
                        <input type="date" value={data.date} onChange={(e) => { setData('date', e.target.value); setData('time', ''); }} className="mt-1 w-full rounded-lg border-gray-300" required />
                        {errors.date && <p className="mt-1 text-sm text-red-600">{errors.date}</p>}
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700">Time</label>
                        {loading && <p className="mt-2 text-sm text-gray-500">Loading open times...</p>}
                        <div className="mt-2 grid grid-cols-4 gap-2" dir="ltr">
                            {times.map((t) => {
                                const hhmm = t.slice(11, 16);
                                return (
                                    <button type="button" key={t} onClick={() => setData('time', hhmm)}
                                        className={`rounded-lg border px-2 py-2 text-sm ${data.time === hhmm ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 hover:border-indigo-400'}`}>
                                        {hhmm}
                                    </button>
                                );
                            })}
                        </div>
                        {errors.time && <p className="mt-1 text-sm text-red-600">{errors.time}</p>}
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700">Notes (optional)</label>
                        <textarea value={data.notes} onChange={(e) => setData('notes', e.target.value)} rows={2} className="mt-1 w-full rounded-lg border-gray-300" />
                    </div>
                    <button disabled={processing || !data.time} className="w-full rounded-lg bg-indigo-600 py-3 font-semibold text-white hover:bg-indigo-700 disabled:opacity-40">
                        Add booking
                    </button>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
