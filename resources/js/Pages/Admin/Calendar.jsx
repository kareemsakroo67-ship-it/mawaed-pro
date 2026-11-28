import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Link } from '@inertiajs/react';
import { useLang } from '@/admin-i18n';

const chip = {
    confirmed: 'bg-indigo-100 text-indigo-800',
    completed: 'bg-green-100 text-green-800',
    no_show: 'bg-gray-200 text-gray-600 line-through',
};

export default function Calendar({ week_start, days, prev_week, next_week }) {
    const { t } = useLang();
    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.calendar')}</h2>}>
            <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <div className="mb-4 flex items-center justify-between">
                    <Link href={route('admin.calendar.index', { week: prev_week })}
                          className="rounded-lg bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm">&larr; السابق</Link>
                    <div className="text-sm font-semibold text-gray-700" dir="ltr">week of {week_start}</div>
                    <Link href={route('admin.calendar.index', { week: next_week })}
                          className="rounded-lg bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm">التالي &rarr;</Link>
                </div>

                <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-7">
                    {days.map((d) => (
                        <div key={d.date} className={`min-h-40 rounded-xl border p-2 ${d.is_today ? 'border-indigo-400 bg-indigo-50/50' : 'border-gray-200 bg-white'}`}>
                            <div className={`text-xs font-semibold ${d.is_today ? 'text-indigo-700' : 'text-gray-600'}`}>{d.label}</div>
                            <div className="mt-2 space-y-1.5">
                                {d.appointments.map((a) => (
                                    <div key={a.id} className={`rounded-lg px-2 py-1.5 text-xs ${chip[a.status] || 'bg-gray-100'}`}>
                                        <div className="font-bold" dir="ltr">{a.time}</div>
                                        <div className="font-medium">{a.client}</div>
                                        <div className="opacity-75">{a.service} · {a.staff}</div>
                                    </div>
                                ))}
                                {d.appointments.length === 0 && <div className="text-xs text-gray-300">—</div>}
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
