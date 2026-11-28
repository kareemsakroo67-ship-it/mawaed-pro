import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { router } from '@inertiajs/react';
import { useLang } from '@/admin-i18n';

export default function Reports({ revenue14, revenue14_total, by_service, staff }) {
    const { t } = useLang();
    const max = Math.max(...revenue14.map((d) => d.total), 1);
    const savePercent = (id, value) => {
        router.post(route('admin.reports.commission', id), { commission_percent: value }, { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.reports')}</h2>}>
            <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="rounded-xl bg-white p-6 shadow-sm lg:col-span-2">
                        <div className="flex items-baseline justify-between">
                            <h3 className="font-semibold text-gray-900">Revenue, last 14 days</h3>
                            <div className="text-lg font-bold text-indigo-700">{revenue14_total.toLocaleString()} EGP</div>
                        </div>
                        <div className="mt-4 flex h-40 items-end gap-1" dir="ltr">
                            {revenue14.map((d) => (
                                <div key={d.day} className="group flex flex-1 flex-col items-center justify-end" title={`${d.day}: ${d.total} EGP`}>
                                    <div className="w-full rounded-t bg-indigo-500/80 group-hover:bg-indigo-600"
                                         style={{ height: `${Math.max((d.total / max) * 150, d.total > 0 ? 6 : 2)}px` }} />
                                </div>
                            ))}
                        </div>
                        <div className="mt-1 flex justify-between text-[10px] text-gray-400" dir="ltr">
                            <span>{revenue14[0]?.day.slice(5)}</span><span>{revenue14[13]?.day.slice(5)}</span>
                        </div>
                    </div>

                    <div className="rounded-xl bg-white p-6 shadow-sm">
                        <h3 className="font-semibold text-gray-900">By service (completed)</h3>
                        <ul className="mt-4 space-y-3 text-sm">
                            {by_service.map((s) => (
                                <li key={s.name} className="flex items-center justify-between">
                                    <span className="text-gray-700">{s.name} <span className="text-xs text-gray-400">×{s.visits}</span></span>
                                    <span className="font-semibold text-gray-900">{Number(s.total).toLocaleString()} EGP</span>
                                </li>
                            ))}
                            {by_service.length === 0 && <li className="text-gray-400">No completed visits yet</li>}
                        </ul>
                    </div>
                </div>

                <div className="mt-6 rounded-xl bg-white p-6 shadow-sm">
                    <h3 className="font-semibold text-gray-900">Staff: occupancy (next 7 days) + commissions (this month)</h3>
                    <table className="mt-4 w-full text-sm">
                        <thead>
                            <tr className="text-left text-gray-500">
                                <th className="pb-2">Staff</th>
                                <th className="pb-2">Occupancy</th>
                                <th className="pb-2">Slots (booked/open)</th>
                                <th className="pb-2">Month revenue</th>
                                <th className="pb-2">Commission %</th>
                                <th className="pb-2">Commission EGP</th>
                            </tr>
                        </thead>
                        <tbody>
                            {staff.map((s) => (
                                <tr key={s.id} className="border-t border-gray-100">
                                    <td className="py-2 font-medium">{s.name}</td>
                                    <td className="py-2">
                                        <div className="flex items-center gap-2">
                                            <div className="h-2 w-24 rounded bg-gray-200">
                                                <div className="h-2 rounded bg-green-500" style={{ width: `${s.occupancy}%` }} />
                                            </div>
                                            <span className="text-xs text-gray-600">{s.occupancy}%</span>
                                        </div>
                                    </td>
                                    <td className="py-2 text-gray-600">{s.booked_slots}/{s.open_slots}</td>
                                    <td className="py-2">{s.month_revenue.toLocaleString()} EGP <span className="text-xs text-gray-400">({s.month_visits} visits)</span></td>
                                    <td className="py-2">
                                        <input type="number" min="0" max="100" defaultValue={s.commission_percent}
                                               onBlur={(e) => Number(e.target.value) !== s.commission_percent && savePercent(s.id, e.target.value)}
                                               className="w-16 rounded border-gray-300 text-sm" />
                                    </td>
                                    <td className="py-2 font-semibold text-indigo-700">{s.commission_amount.toLocaleString()} EGP</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
