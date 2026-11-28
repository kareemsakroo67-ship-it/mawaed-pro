import { Head, Link, useForm, router } from '@inertiajs/react';
import { useEffect } from 'react';

export default function QueueIndex({ enabled, services, board, flash }) {
    const form = useForm({ guest_name: '', guest_phone: '', service_id: '' });

    useEffect(() => {
        const t = setInterval(() => router.reload({ only: ['board'] }), 15000);
        return () => clearInterval(t);
    }, []);

    const submit = (e) => {
        e.preventDefault();
        form.post(route('queue.store'));
    };

    return (
        <div className="min-h-screen bg-gray-50">
            <Head title="الدور" />
            <div className="mx-auto max-w-xl px-6 py-10">
                <Link href={route('home')} className="text-sm text-indigo-600">→ الرئيسية</Link>
                <h1 className="mt-2 text-2xl font-bold text-gray-900">الدور الذكي</h1>

                {!enabled ? (
                    <p className="mt-6 rounded-lg bg-yellow-50 px-4 py-3 text-sm text-yellow-800">الدور مقفول النهارده. احجز موعد من صفحة الخدمات.</p>
                ) : (
                    <>
                        <div className="mt-6 grid grid-cols-2 gap-4 text-center">
                            <div className="rounded-xl bg-white p-6 shadow-sm">
                                <div className="text-sm text-gray-500">بيتكشف دلوقتي</div>
                                <div className="mt-1 text-4xl font-extrabold text-indigo-700">{board.now_serving ?? '—'}</div>
                            </div>
                            <div className="rounded-xl bg-white p-6 shadow-sm">
                                <div className="text-sm text-gray-500">مستنيين</div>
                                <div className="mt-1 text-4xl font-extrabold text-gray-800">{board.waiting_count}</div>
                            </div>
                        </div>

                        <form onSubmit={submit} className="mt-8 space-y-4 rounded-xl bg-white p-6 shadow-sm">
                            <h2 className="font-semibold text-gray-900">خد رقمك</h2>
                            {flash?.success && <div className="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800">{flash.success}</div>}
                            <div>
                                <label className="block text-sm font-medium text-gray-700">الاسم</label>
                                <input value={form.data.guest_name} onChange={(e) => form.setData('guest_name', e.target.value)}
                                    className="mt-1 w-full rounded-lg border-gray-300 text-sm" required />
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700">رقم الموبايل</label>
                                <input value={form.data.guest_phone} onChange={(e) => form.setData('guest_phone', e.target.value)}
                                    placeholder="01xxxxxxxxx" className="mt-1 w-full rounded-lg border-gray-300 text-sm" required />
                                {form.errors.guest_phone && <p className="mt-1 text-xs text-red-600">{form.errors.guest_phone}</p>}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700">الخدمة (اختياري)</label>
                                <select value={form.data.service_id} onChange={(e) => form.setData('service_id', e.target.value)}
                                    className="mt-1 w-full rounded-lg border-gray-300 text-sm">
                                    <option value="">كشف عام / أي خدمة</option>
                                    {services.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
                                </select>
                            </div>
                            <button disabled={form.processing}
                                className="w-full rounded-lg bg-indigo-600 py-3 font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                                خد رقم في الدور
                            </button>
                        </form>
                    </>
                )}
            </div>
        </div>
    );
}
