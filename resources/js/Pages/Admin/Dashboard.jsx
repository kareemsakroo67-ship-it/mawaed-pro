import { Head, Link } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useLang } from '@/admin-i18n';

function Stat({ label, value }) {
    return (
        <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div className="text-sm text-gray-500">{label}</div>
            <div className="mt-1 text-2xl font-bold text-gray-900">{value}</div>
        </div>
    );
}

export default function Dashboard({ stats, upcoming, popular, repeat_no_shows = [], empty_slots = [] }) {
    const { t } = useLang();
    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.dashboard')}</h2>}>
            <Head title="Admin" />
            <div className="mx-auto max-w-6xl px-4 py-8">
                <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                    <Stat label="Today" value={stats.today} />
                    <Stat label="This week" value={stats.week} />
                    <Stat label="Revenue (week)" value={`${stats.revenue_week} EGP`} />
                    <Stat label="Clients" value={stats.clients} />
                    <Stat label="Staff" value={stats.staff} />
                    <Stat label="Services" value={stats.services} />
                </div>

                <div className="mt-8 grid gap-6 lg:grid-cols-3">
                    <div className="lg:col-span-2 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h3 className="font-semibold text-gray-900">Upcoming appointments</h3>
                        <table className="mt-4 w-full text-sm">
                            <thead>
                                <tr className="text-left text-gray-500">
                                    <th className="pb-2">When</th><th className="pb-2">Client</th><th className="pb-2">Doctor</th><th className="pb-2">Service</th>
                                </tr>
                            </thead>
                            <tbody>
                                {upcoming.map((a) => (
                                    <tr key={a.id} className="border-t border-gray-100">
                                        <td className="py-2">{a.starts_at.slice(0, 16).replace('T', ' ')}</td>
                                        <td className="py-2">{a.client.name}</td>
                                        <td className="py-2">{a.staff.name}</td>
                                        <td className="py-2">{a.service.name}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        <Link href={route('admin.appointments.index')} className="mt-4 inline-block text-sm font-medium text-indigo-600">
                            All appointments &rarr;
                        </Link>
                    </div>
                    <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h3 className="font-semibold text-gray-900">Most booked services</h3>
                        <ul className="mt-4 space-y-3">
                            {popular.map((s) => (
                                <li key={s.id} className="flex items-center justify-between text-sm">
                                    <span className="text-gray-700">{s.name}</span>
                                    <span className="rounded-full bg-indigo-50 px-2 py-0.5 font-semibold text-indigo-700">{s.appointments_count}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>

                <div className="mt-6 grid gap-6 lg:grid-cols-2">
                    <div className="rounded-xl border border-amber-200 bg-amber-50 p-6 shadow-sm" dir="rtl">
                        <h3 className="font-semibold text-amber-900">⚠️ متكرري الغياب (no-show memory)</h3>
                        {repeat_no_shows.length === 0 ? (
                            <p className="mt-3 text-sm text-amber-800">مفيش حد فوّت ميعاده أكتر من مرة لسه.</p>
                        ) : (
                            <ul className="mt-3 space-y-2">
                                {repeat_no_shows.map((r) => (
                                    <li key={r.phone} className="flex items-center justify-between text-sm">
                                        <span className="text-amber-900" dir="ltr">{r.phone}</span>
                                        <span className="rounded-full bg-amber-200 px-2 py-0.5 font-semibold text-amber-900">غاب {r.count} مرة</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                    <div className="rounded-xl border border-green-200 bg-green-50 p-6 shadow-sm" dir="rtl">
                        <h3 className="font-semibold text-green-900">فترات فاضية — ابعت عرض واتساب</h3>
                        {empty_slots.length === 0 ? (
                            <p className="mt-3 text-sm text-green-800">مفيش أماكن فاضية النهاردة أو بكرة.</p>
                        ) : (
                            <ul className="mt-3 space-y-2">
                                {empty_slots.map((s, i) => (
                                    <li key={i} className="flex items-center justify-between text-sm">
                                        <span className="text-green-900">{s.when} · {s.staff}</span>
                                        <a href={s.share_url} target="_blank" rel="noreferrer"
                                           className="rounded-lg bg-green-600 px-3 py-1 text-xs font-semibold text-white hover:bg-green-700">
                                            ابعت في واتساب
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
