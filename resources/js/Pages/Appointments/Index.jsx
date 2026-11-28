import { Head, Link, useForm, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const badge = {
    confirmed: 'bg-green-100 text-green-800',
    cancelled: 'bg-red-100 text-red-700',
    completed: 'bg-blue-100 text-blue-800',
    no_show: 'bg-gray-200 text-gray-700',
};

function ReviewForm({ appointment }) {
    const { data, setData, post, processing } = useForm({ rating: 5, comment: '' });
    return (
        <form
            onSubmit={(e) => { e.preventDefault(); post(route('appointments.review', appointment.id)); }}
            className="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3"
        >
            <select value={data.rating} onChange={(e) => setData('rating', e.target.value)} className="rounded-lg border-gray-300 text-sm">
                {[5, 4, 3, 2, 1].map((r) => <option key={r} value={r}>{r} نجوم</option>)}
            </select>
            <input
                value={data.comment}
                onChange={(e) => setData('comment', e.target.value)}
                placeholder="إيه رأيك؟ (اختياري)"
                className="flex-1 rounded-lg border-gray-300 text-sm"
            />
            <button disabled={processing} className="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white">إرسال</button>
        </form>
    );
}

export default function Index({ auth, appointments }) {
    const cancel = (a) => {
        if (confirm('إلغاء الميعاد ده؟')) {
            router.post(route('appointments.cancel', a.id));
        }
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">مواعيدي</h2>}>
            <Head title="مواعيدي" />
            <div className="mx-auto max-w-4xl px-4 py-8">
                {appointments.data.length === 0 && (
                    <div className="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center text-gray-500">
                        لسه مفيش مواعيد. <Link href={route('services.index')} className="text-indigo-600 underline">احجز معاد</Link>.
                    </div>
                )}
                <div className="space-y-4">
                    {appointments.data.map((a) => (
                        <div key={a.id} className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div className="font-semibold text-gray-900">{a.service.name} with {a.staff.name}</div>
                                    <div className="text-sm text-gray-500">
                                        {a.starts_at.slice(0, 10)} at {a.starts_at.slice(11, 16)} &middot; Ref {a.reference}
                                    </div>
                                </div>
                                <div className="flex items-center gap-3">
                                    <span className={`rounded-full px-3 py-1 text-xs font-semibold ${badge[a.status]}`}>{({confirmed:'مؤكد',cancelled:'ملغي',completed:'تمت الزيارة',no_show:'لم يحضر'})[a.status]}</span>
                                    {a.status === 'confirmed' && new Date(a.starts_at) - new Date() > 60 * 60 * 1000 && (
                                        <button onClick={() => cancel(a)} className="text-sm font-medium text-red-600 hover:underline">إلغاء</button>
                                    )}
                                </div>
                            </div>
                            {a.review && (
                                <p className="mt-2 text-sm text-amber-600">تقييمك: {'★'.repeat(a.review.rating)} {a.review.comment}</p>
                            )}
                            {a.status === 'completed' && !a.review && <ReviewForm appointment={a} />}
                        </div>
                    ))}
                </div>
                <div className="mt-6 flex gap-2">
                    {appointments.links.map((l, i) => (
                        <Link
                            key={i}
                            href={l.url || '#'}
                            dangerouslySetInnerHTML={{ __html: l.label }}
                            className={`rounded-lg border px-3 py-1 text-sm ${l.active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300'}`}
                        />
                    ))}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
