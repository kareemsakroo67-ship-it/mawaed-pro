import { Head, useForm, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useEffect } from 'react';
import { useLang } from '@/admin-i18n';

export default function Queue({ enabled, serving, waiting, done_count, no_show_count, flash }) {
    const { t } = useLang();
    const action = useForm({});

    useEffect(() => {
        const t = setInterval(() => router.reload({ only: ['serving', 'waiting', 'done_count', 'no_show_count'] }), 15000);
        return () => clearInterval(t);
    }, []);

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.queue')}</h2>}>
            <Head title="Queue" />
            <div className="mx-auto max-w-3xl px-4 py-8">
                {flash?.success && <div className="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{flash.success}</div>}

                {!enabled && (
                    <p className="mb-4 rounded-lg bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
                        Queue is disabled in Settings. The public /queue page shows it as closed.
                    </p>
                )}

                <div className="rounded-xl bg-white p-6 shadow-sm">
                    <div className="flex items-center justify-between">
                        <div>
                            <div className="text-sm text-gray-500">At the counter now</div>
                            {serving ? (
                                <div className="mt-1">
                                    <span className="text-4xl font-extrabold text-indigo-700">#{serving.number}</span>
                                    <span className="ml-3 text-gray-800">{serving.guest_name}</span>
                                    <span className="ml-2 text-sm text-gray-500">{serving.guest_phone}{serving.service ? ` · ${serving.service}` : ''} · called {serving.called_at}</span>
                                    {serving.past_no_shows > 0 && (
                                        <span className="ml-2 rounded-full bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800" dir="rtl">⚠️ غاب {serving.past_no_shows}× قبل كده</span>
                                    )}
                                </div>
                            ) : (
                                <div className="mt-1 text-lg text-gray-400">Nobody called yet</div>
                            )}
                        </div>
                        <div className="flex gap-2">
                            {serving && (
                                <>
                                    <button onClick={() => action.post(route('admin.queue.done', serving.id))}
                                        className="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">Done</button>
                                    <button onClick={() => action.post(route('admin.queue.no-show', serving.id))}
                                        className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">No-show</button>
                                </>
                            )}
                            <button onClick={() => action.post(route('admin.queue.call-next'))}
                                className="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                Call next — نادِ التالي
                            </button>
                        </div>
                    </div>
                </div>

                <div className="mt-4 flex gap-4 text-sm text-gray-500">
                    <span>Waiting: {waiting.length}</span>
                    <span>Done today: {done_count}</span>
                    <span>No-shows: {no_show_count}</span>
                </div>

                <div className="mt-4 overflow-hidden rounded-xl bg-white shadow-sm">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
                            <tr><th className="px-4 py-2">#</th><th className="px-4 py-2">Name</th><th className="px-4 py-2">Phone</th><th className="px-4 py-2">Service</th><th className="px-4 py-2">Actions</th></tr>
                        </thead>
                        <tbody>
                            {waiting.map((t) => (
                                <tr key={t.id} className="border-t">
                                    <td className="px-4 py-2 font-bold text-indigo-700">{t.number}</td>
                                    <td className="px-4 py-2">{t.guest_name}</td>
                                    <td className="px-4 py-2 text-gray-500">
                                        {t.guest_phone}
                                        {t.past_no_shows > 0 && (
                                            <span className="ml-1 rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800" dir="rtl">⚠️ غاب {t.past_no_shows}×</span>
                                        )}
                                    </td>
                                    <td className="px-4 py-2 text-gray-500">{t.service || '—'}</td>
                                    <td className="px-4 py-2">
                                        <div className="flex gap-3">
                                            {t.nudge_url && (
                                                <a href={t.nudge_url} target="_blank" rel="noreferrer" className="text-green-700 hover:underline">ناديه واتساب</a>
                                            )}
                                            <button onClick={() => action.post(route('admin.queue.remove', t.id))} className="text-red-600 hover:underline">Remove</button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {waiting.length === 0 && (
                                <tr><td colSpan="5" className="px-4 py-6 text-center text-gray-400">Queue is empty</td></tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
