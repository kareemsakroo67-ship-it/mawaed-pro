import { Head, Link, usePage } from '@inertiajs/react';

export default function Index({ services }) {
    const business = usePage().props.business;
    return (
        <div className="min-h-screen bg-gray-50">
            <Head title="الخدمات" />
            <div className="mx-auto max-w-5xl px-6 py-10">
                <Link href={route('home')} className="text-sm text-indigo-600">→ {business.name}</Link>
                <h1 className="mt-2 text-3xl font-bold text-gray-900">خدماتنا</h1>
                <div className="mt-8 grid gap-4 sm:grid-cols-2">
                    {services.map((s) => (
                        <div key={s.id} className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                            <div className="flex items-start justify-between">
                                <div>
                                    <h2 className="text-lg font-semibold text-gray-900">{s.name}</h2>
                                    <p className="mt-1 text-sm text-gray-500">{s.duration_minutes} دقيقة</p>
                                </div>
                                <span className="rounded-full bg-indigo-50 px-3 py-1 text-sm font-semibold text-indigo-700">
                                    {s.price_egp} جنيه
                                </span>
                            </div>
                            <p className="mt-3 text-sm text-gray-600">{s.description}</p>
                            <div className="mt-5 flex gap-3">
                                <Link href={route('services.show', s.slug)} className="text-sm font-medium text-indigo-600 hover:underline">
                                    Details
                                </Link>
                                <Link
                                    href={route('booking.create', s.slug)}
                                    className="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-semibold text-white hover:bg-indigo-700"
                                >
                                    احجز دلوقتي
                                </Link>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}
