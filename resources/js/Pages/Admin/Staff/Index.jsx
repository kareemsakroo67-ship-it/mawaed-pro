import { Head, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useState } from 'react';
import { useLang } from '@/admin-i18n';

const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

function HoursEditor({ member }) {
    const existing = Object.fromEntries(member.working_hours.map((h) => [h.weekday, h]));
    const [rows, setRows] = useState(
        WEEKDAYS.map((name, i) =>
            existing[i]
                ? { weekday: i, on: true, start_time: existing[i].start_time.slice(0, 5), end_time: existing[i].end_time.slice(0, 5) }
                : { weekday: i, on: false, start_time: '10:00', end_time: '18:00' },
        ),
    );
    const [saving, setSaving] = useState(false);

    const save = () => {
        setSaving(true);
        const days = rows.filter((r) => r.on).map(({ weekday, start_time, end_time }) => ({ weekday, start_time, end_time }));
        fetch(route('admin.staff.hours', member.id), {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] || ''),
            },
            body: JSON.stringify({ days }),
        }).finally(() => setSaving(false));
    };

    return (
        <div className="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2">
            {rows.map((r) => (
                <div key={r.weekday} className="flex items-center gap-2 text-sm">
                    <label className="flex w-28 items-center gap-2">
                        <input
                            type="checkbox"
                            checked={r.on}
                            onChange={(e) => setRows(rows.map((x) => (x.weekday === r.weekday ? { ...x, on: e.target.checked } : x)))}
                            className="rounded border-gray-300"
                        />
                        {WEEKDAYS[r.weekday].slice(0, 3)}
                    </label>
                    <input type="time" disabled={!r.on} value={r.start_time}
                        onChange={(e) => setRows(rows.map((x) => (x.weekday === r.weekday ? { ...x, start_time: e.target.value } : x)))}
                        className="rounded-lg border-gray-300 text-sm disabled:opacity-40" />
                    <span>-</span>
                    <input type="time" disabled={!r.on} value={r.end_time}
                        onChange={(e) => setRows(rows.map((x) => (x.weekday === r.weekday ? { ...x, end_time: e.target.value } : x)))}
                        className="rounded-lg border-gray-300 text-sm disabled:opacity-40" />
                </div>
            ))}
            <div className="sm:col-span-2">
                <button onClick={save} disabled={saving} className="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-semibold text-white disabled:opacity-40">
                    {saving ? 'Saving...' : 'Save hours'}
                </button>
                <p className="mt-1 text-xs text-gray-400">Saving rebuilds this doctor's future open slots.</p>
            </div>
        </div>
    );
}

export default function Index({ staff }) {
    const { t } = useLang();
    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.staff')}</h2>}>
            <Head title="Staff" />
            <div className="mx-auto max-w-4xl space-y-4 px-4 py-8">
                {staff.map((m) => (
                    <div key={m.id} className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div className="flex flex-wrap items-center justify-between">
                            <div>
                                <div className="font-semibold text-gray-900">{m.name}</div>
                                <div className="text-sm text-gray-500">{m.email} &middot; {m.staff_appointments_count} upcoming</div>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                {m.services.map((s) => (
                                    <span key={s.id} className="rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-600">{s.name}</span>
                                ))}
                            </div>
                        </div>
                        <HoursEditor member={m} />
                    </div>
                ))}
            </div>
        </AuthenticatedLayout>
    );
}
