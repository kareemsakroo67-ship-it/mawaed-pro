import { Head, Link, useForm } from '@inertiajs/react';

const badge = {
    confirmed: 'bg-green-100 text-green-800',
    cancelled: 'bg-red-100 text-red-700',
    completed: 'bg-blue-100 text-blue-800',
    no_show: 'bg-gray-200 text-gray-700',
};

const statusAr = {
    confirmed: 'مؤكد',
    cancelled: 'ملغي',
    completed: 'تمت الزيارة',
    no_show: 'لم يحضر',
};

export default function Manage({ appointment, flash, confirmUrl }) {
    const find = useForm({ phone: '', reference: '' });
    const cancel = useForm({ phone: find.data.phone, reference: find.data.reference });

    return (
        <div className="min-h-screen bg-gray-50">
            <Head title="إدارة الحجز" />
            <div className="mx-auto max-w-xl px-6 py-10">
                <Link href={route('home')} className="text-sm text-indigo-600">→ الرئيسية</Link>
                <h1 className="mt-2 text-2xl font-bold text-gray-900">إدارة الحجز</h1>
                <p className="mt-1 text-sm text-gray-500">دخل رقم موبايلك وكود الحجز اللي وصلك.</p>

                {flash?.success && (
                    <div className="mt-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{flash.success}</div>
                )}

                <form
                    onSubmit={(e) => { e.preventDefault(); find.post(route('booking.manage.find')); }}
                    className="mt-6 space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                >
                    <div>
                        <label className="block text-sm font-medium text-gray-700">رقم الموبايل</label>
                        <input
                            dir="ltr"
                            value={find.data.phone}
                            onChange={(e) => find.setData('phone', e.target.value)}
                            className="mt-1 w-full rounded-lg border-gray-300"
                            placeholder="01xxxxxxxxx"
                            required
                        />
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700">كود الحجز</label>
                        <input
                            dir="ltr"
                            value={find.data.reference}
                            onChange={(e) => find.setData('reference', e.target.value.toUpperCase())}
                            className="mt-1 w-full rounded-lg border-gray-300"
                            placeholder="ABC123XY"
                            required
                        />
                        {find.errors.reference && <p className="mt-1 text-sm text-red-600">{find.errors.reference}</p>}
                    </div>
                    <button
                        disabled={find.processing}
                        className="w-full rounded-lg bg-indigo-600 py-3 font-semibold text-white hover:bg-indigo-700 disabled:opacity-40"
                    >
                        عرض الحجز
                    </button>
                </form>

                {appointment && (
                    <div className="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div className="flex items-center justify-between">
                            <div className="font-semibold text-gray-900">{appointment.service.name}</div>
                            <span className={`rounded-full px-3 py-1 text-xs font-semibold ${badge[appointment.status]}`}>
                                {statusAr[appointment.status]}
                            </span>
                        </div>
                        <div className="mt-2 text-sm text-gray-600">
                            مع {appointment.staff.name}
                        </div>
                        <div className="mt-1 text-sm text-gray-600" dir="ltr">
                            {appointment.starts_at.slice(0, 10)} · {appointment.starts_at.slice(11, 16)}
                        </div>
                        <div className="mt-1 text-sm text-gray-500">كود: <span dir="ltr">{appointment.reference}</span></div>
                        {confirmUrl && appointment.status === 'confirmed' && (
                            <a
                                href={confirmUrl}
                                target="_blank"
                                rel="noopener"
                                className="mt-4 block rounded-lg bg-green-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-green-700"
                            >
                                ابعت تأكيد الحجز على واتساب
                            </a>
                        )}
                        {appointment.status === 'confirmed' && (
                            <button
                                onClick={() => {
                                    if (confirm('متأكد إنك عايز تلغي الحجز؟')) {
                                        cancel.transform(() => ({ phone: find.data.phone, reference: find.data.reference }));
                                        cancel.post(route('booking.manage.cancel'));
                                    }
                                }}
                                className="mt-4 rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50"
                            >
                                إلغاء الحجز
                            </button>
                        )}
                    </div>
                )}
            </div>
        </div>
    );
}
