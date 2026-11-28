import { Head, Link, usePage } from '@inertiajs/react';

export default function Welcome({ auth, services }) {
    const business = usePage().props.business;

    return (
        <div className="min-h-screen bg-gray-50">
            <Head title={`${business.name} - احجز موعدك أونلاين`} />
            <nav className="mx-auto flex max-w-5xl items-center justify-between px-6 py-5">
                <span className="text-xl font-bold text-indigo-700">{business.name}</span>
                <div className="flex gap-4 text-sm">
                    <Link href={route('services.index')} className="text-gray-600 hover:text-indigo-700">الخدمات</Link>
                    <Link href={route('booking.manage')} className="text-gray-600 hover:text-indigo-700">إدارة حجزي</Link>
                    {auth.user ? (
                        <Link href={route('dashboard')} className="font-semibold text-indigo-700">لوحة التحكم</Link>
                    ) : (
                        <>
                            <Link href={route('login')} className="text-gray-600 hover:text-indigo-700">دخول</Link>
                            <Link href={route('register')} className="font-semibold text-indigo-700">حساب جديد</Link>
                        </>
                    )}
                </div>
            </nav>

            <header className="mx-auto max-w-5xl px-6 pb-10 pt-14">
                <h1 className="max-w-2xl text-4xl font-extrabold leading-tight text-gray-900">
                    {business.tagline || 'احجز موعدك في أقل من دقيقة.'}
                </h1>
                <p className="mt-4 max-w-xl text-lg text-gray-600">
                    اختار الخدمة، اختار المعاد، وأكّد. مكانك محجوز لحظة التأكيد، من غير حساب ومن غير مكالمات.
                </p>
                <Link
                    href={route('services.index')}
                    className="mt-8 inline-block rounded-lg bg-indigo-600 px-6 py-3 font-semibold text-white hover:bg-indigo-700"
                >
                    شوف الخدمات واحجز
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
                            <div className="mt-1 text-sm text-gray-500">{s.duration_minutes} دقيقة</div>
                            <div className="mt-3 font-bold text-indigo-700">{s.price_egp} جنيه</div>
                        </Link>
                    ))}
                </div>
            </section>

            {(business.address || business.phone) && (
                <footer className="border-t border-gray-200 bg-white">
                    <div className="mx-auto max-w-5xl px-6 py-8 text-sm text-gray-600">
                        {business.address && <div>{business.address}{business.city ? `، ${business.city}` : ''}</div>}
                        {business.phone && <div className="mt-1" dir="ltr">{business.phone}</div>}
                    </div>
                </footer>
            )}
        </div>
    );
}
