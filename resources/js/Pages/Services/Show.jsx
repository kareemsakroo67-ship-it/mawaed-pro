import { Head, Link } from '@inertiajs/react';

export default function Show({ service, staff, reviews }) {
    return (
        <div className="min-h-screen bg-gray-50">
            <Head title={service.name} />
            <div className="mx-auto max-w-3xl px-6 py-10">
                <Link href={route('services.index')} className="text-sm text-indigo-600">&larr; All services</Link>
                <div className="mt-4 rounded-xl border border-gray-200 bg-white p-8 shadow-sm">
                    <h1 className="text-3xl font-bold text-gray-900">{service.name}</h1>
                    <p className="mt-3 text-gray-600">{service.description}</p>
                    <div className="mt-4 flex gap-6 text-sm text-gray-700">
                        <span>{service.duration_minutes} minutes</span>
                        <span className="font-bold text-indigo-700">{service.price_egp} EGP</span>
                    </div>
                    <div className="mt-6">
                        <h2 className="text-sm font-semibold uppercase tracking-wide text-gray-500">Provided by</h2>
                        <div className="mt-2 flex flex-wrap gap-2">
                            {staff.map((d) => (
                                <span key={d.id} className="rounded-full bg-gray-100 px-3 py-1 text-sm text-gray-700">{d.name}</span>
                            ))}
                        </div>
                    </div>
                    <Link
                        href={route('booking.create', service.slug)}
                        className="mt-8 inline-block rounded-lg bg-indigo-600 px-6 py-3 font-semibold text-white hover:bg-indigo-700"
                    >
                        Book this service
                    </Link>
                </div>

                {reviews.length > 0 && (
                    <div className="mt-8">
                        <h2 className="text-lg font-semibold text-gray-900">Recent reviews</h2>
                        <div className="mt-3 space-y-3">
                            {reviews.map((r, i) => (
                                <div key={i} className="rounded-lg border border-gray-200 bg-white p-4">
                                    <div className="flex items-center justify-between text-sm">
                                        <span className="font-medium text-gray-800">{r.client}</span>
                                        <span className="text-amber-500">{'★'.repeat(r.rating)}{'☆'.repeat(5 - r.rating)}</span>
                                    </div>
                                    {r.comment && <p className="mt-1 text-sm text-gray-600">{r.comment}</p>}
                                </div>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
