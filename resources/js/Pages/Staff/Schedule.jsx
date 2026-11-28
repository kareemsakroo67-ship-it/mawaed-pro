import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const badge = {
    confirmed: 'bg-green-100 text-green-800',
    cancelled: 'bg-red-100 text-red-700',
    completed: 'bg-blue-100 text-blue-800',
    no_show: 'bg-gray-200 text-gray-700',
};

export default function Schedule({ auth, days }) {
    const act = (a, action) => router.post(route(`staff.appointments.${action}`, a.id));

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">My schedule</h2>}>
            <Head title="Schedule" />
            <div className="mx-auto max-w-4xl px-4 py-8">
                {Object.keys(days).length === 0 && (
                    <div className="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center text-gray-500">
                        Nothing on the schedule from today onwards.
                    </div>
                )}
                {Object.entries(days).map(([date, list]) => (
                    <div key={date} className="mb-8">
                        <h3 className="text-sm font-semibold uppercase tracking-wide text-gray-500">{date}</h3>
                        <div className="mt-2 space-y-3">
                            {list.map((a) => (
                                <div key={a.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                                    <div>
                                        <div className="font-semibold text-gray-900">
                                            {a.starts_at.slice(11, 16)} - {a.service.name}
                                        </div>
                                        <div className="text-sm text-gray-500">
                                            {a.client.name} {a.client.phone ? `· ${a.client.phone}` : ''} · {a.service.duration_minutes} min · Ref {a.reference}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <span className={`rounded-full px-3 py-1 text-xs font-semibold ${badge[a.status]}`}>{a.status.replace('_', ' ')}</span>
                                        {a.status === 'confirmed' && (
                                            <>
                                                <button onClick={() => act(a, 'complete')} className="rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white">Done</button>
                                                <button onClick={() => act(a, 'no-show')} className="rounded-lg bg-gray-200 px-3 py-1.5 text-sm font-semibold text-gray-700">No-show</button>
                                            </>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                ))}
            </div>
        </AuthenticatedLayout>
    );
}
