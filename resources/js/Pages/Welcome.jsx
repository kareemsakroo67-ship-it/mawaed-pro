import { Head, Link } from '@inertiajs/react';

export default function Welcome({ auth, services }) {
    return (
        <div className="min-h-screen bg-gray-50">
            <Head title="Smile Clinic - Book your visit online" />
            <nav className="mx-auto flex max-w-5xl items-center justify-between px-6 py-5">
                <span className="text-xl font-bold text-indigo-700">Smile Clinic</span>
                <div className="flex gap-4 text-sm">
                    <Link href={route('services.index')} className="text-gray-600 hover:text-indigo-700">Services</Link>
                    {auth.user ? (
                        <Link href={route('dashboard')} className="font-semibold text-indigo-700">Dashboard</Link>
                    ) : (
                        <>
                            <Link href={route('login')} className="text-gray-600 hover:text-indigo-700">Log in</Link>
                            <Link href={route('register')} className="font-semibold text-indigo-700">Register</Link>
                        </>
                    )}
                </div>
            </nav>

            <header className="mx-auto max-w-5xl px-6 pb-10 pt-14">
                <h1 className="max-w-2xl text-4xl font-extrabold leading-tight text-gray-900">
                    Book your dental visit in under a minute.
                </h1>
                <p className="mt-4 max-w-xl text-lg text-gray-600">
                    Pick a service, pick a doctor, pick a time. Your slot is locked the moment
                    you confirm - no double bookings, ever.
                </p>
                <Link
                    href={route('services.index')}
                    className="mt-8 inline-block rounded-lg bg-indigo-600 px-6 py-3 font-semibold text-white hover:bg-indigo-700"
                >
                    See services &amp; book
                </Link>
            </header>

            <section className="mx-auto max-w-5xl px-6 pb-20">
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {services.map((s) => (
                        <Link
                            key={s.id}
                            href={route('services.show', s.slug)}
                            className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-indigo-300"
                        >
                            <div className="font-semibold text-gray-900">{s.name}</div>
                            <div className="mt-1 text-sm text-gray-500">{s.duration_minutes} min</div>
                            <div className="mt-3 font-bold text-indigo-700">{s.price_egp} EGP</div>
                        </Link>
                    ))}
                </div>
            </section>
        </div>
    );
}
