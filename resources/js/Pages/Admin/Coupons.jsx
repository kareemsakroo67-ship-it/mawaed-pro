import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { router, useForm } from '@inertiajs/react';
import { useLang } from '@/admin-i18n';

export default function Coupons({ coupons }) {
    const { t } = useLang();
    const { data, setData, post, processing, errors, reset } = useForm({ code: '', percent: 10, max_uses: '' });

    const submit = (e) => {
        e.preventDefault();
        post(route('admin.coupons.store'), { onSuccess: () => reset('code') });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.coupons')}</h2>}>
            <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8">
                <form onSubmit={submit} className="flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm">
                    <div>
                        <label className="block text-xs text-gray-500">Code</label>
                        <input value={data.code} onChange={(e) => setData('code', e.target.value)}
                               className="rounded border-gray-300 text-sm uppercase" placeholder="WELCOME20" required />
                        {errors.code && <div className="text-xs text-red-600">{errors.code}</div>}
                    </div>
                    <div>
                        <label className="block text-xs text-gray-500">Discount %</label>
                        <input type="number" min="1" max="100" value={data.percent} onChange={(e) => setData('percent', e.target.value)}
                               className="w-20 rounded border-gray-300 text-sm" required />
                    </div>
                    <div>
                        <label className="block text-xs text-gray-500">Max uses (optional)</label>
                        <input type="number" min="1" value={data.max_uses} onChange={(e) => setData('max_uses', e.target.value)}
                               className="w-24 rounded border-gray-300 text-sm" placeholder="∞" />
                    </div>
                    <button disabled={processing} className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                        Add coupon
                    </button>
                </form>

                <div className="mt-6 rounded-xl bg-white p-4 shadow-sm">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="text-left text-gray-500">
                                <th className="pb-2">Code</th><th className="pb-2">Discount</th><th className="pb-2">Uses</th><th className="pb-2">Status</th><th className="pb-2" />
                            </tr>
                        </thead>
                        <tbody>
                            {coupons.map((c) => (
                                <tr key={c.id} className="border-t border-gray-100">
                                    <td className="py-2 font-mono font-semibold">{c.code}</td>
                                    <td className="py-2">{c.percent}%</td>
                                    <td className="py-2">{c.used_count}{c.max_uses ? ` / ${c.max_uses}` : ''}</td>
                                    <td className="py-2">{c.active ? <span className="text-green-600">Active</span> : <span className="text-gray-400">Disabled</span>}</td>
                                    <td className="py-2 text-right">
                                        <button onClick={() => router.post(route('admin.coupons.toggle', c.id))}
                                                className="text-xs text-indigo-600 hover:underline">
                                            {c.active ? 'Disable' : 'Enable'}
                                        </button>
                                    </td>
                                </tr>
                            ))}
                            {coupons.length === 0 && <tr><td colSpan="5" className="py-4 text-center text-gray-400">No coupons yet</td></tr>}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
