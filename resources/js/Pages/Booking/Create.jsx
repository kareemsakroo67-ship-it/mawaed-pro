import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export default function Create({ auth, service, staff }) {
    const { data, setData, post, processing, errors } = useForm({
        service_id: service.id,
        staff_id: '',
        date: '',
        time: '',
        notes: '',
        guest_name: '',
        guest_phone: '',
    });
    const [times, setTimes] = useState([]);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        if (!data.staff_id || !data.date) {
            setTimes([]);
            return;
        }
        setLoading(true);
        fetch(route('booking.availability', service.slug) + `?staff_id=${data.staff_id}&date=${data.date}`, {
            headers: { Accept: 'application/json' },
        })
            .then((r) => r.json())
            .then((j) => setTimes(j.times))
            .finally(() => setLoading(false));
    }, [data.staff_id, data.date]);

    const submit = (e) => {
        e.preventDefault();
        post(route('appointments.store'));
    };

    const today = new Date().toISOString().slice(0, 10);

    return (
        <div className="min-h-screen bg-gray-50">
            <Head title={`حجز: ${service.name}`} />
            <div className="mx-auto max-w-xl px-6 py-10">
                <Link href={route('services.show', service.slug)} className="text-sm text-indigo-600">→ {service.name}</Link>
                <h1 className="mt-2 text-2xl font-bold text-gray-900">حجز: {service.name}</h1>
                <p className="mt-1 text-sm text-gray-500">{service.duration_minutes} دقيقة &middot; {service.price_egp} جنيه</p>

                <form onSubmit={submit} className="mt-6 space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    {!auth.user && (
                        <>
                            <div>
                                <label className="block text-sm font-medium text-gray-700">الاسم</label>
                                <input
                                    value={data.guest_name}
                                    onChange={(e) => setData('guest_name', e.target.value)}
                                    className="mt-1 w-full rounded-lg border-gray-300"
                                    required
                                />
                                {errors.guest_name && <p className="mt-1 text-sm text-red-600">{errors.guest_name}</p>}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700">رقم الموبايل</label>
                                <input
                                    dir="ltr"
                                    value={data.guest_phone}
                                    onChange={(e) => setData('guest_phone', e.target.value)}
                                    className="mt-1 w-full rounded-lg border-gray-300"
                                    placeholder="01xxxxxxxxx"
                                    required
                                />
                                {errors.guest_phone && <p className="mt-1 text-sm text-red-600">{errors.guest_phone}</p>}
                            </div>
                        </>
                    )}

                    <div>
                        <label className="block text-sm font-medium text-gray-700">مقدم الخدمة</label>
                        <select
                            value={data.staff_id}
                            onChange={(e) => { setData('staff_id', e.target.value); setData('time', ''); }}
                            className="mt-1 w-full rounded-lg border-gray-300"
                            required
                        >
                            <option value="">اختار</option>
                            {staff.map((d) => (
                                <option key={d.id} value={d.id}>{d.name}</option>
                            ))}
                        </select>
                        {errors.staff_id && <p className="mt-1 text-sm text-red-600">{errors.staff_id}</p>}
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700">اليوم</label>
                        <input
                            type="date"
                            min={today}
                            value={data.date}
                            onChange={(e) => { setData('date', e.target.value); setData('time', ''); }}
                            className="mt-1 w-full rounded-lg border-gray-300"
                            required
                        />
                        {errors.date && <p className="mt-1 text-sm text-red-600">{errors.date}</p>}
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700">الساعة</label>
                        {loading && <p className="mt-2 text-sm text-gray-500">بنجيب المواعيد الفاضية...</p>}
                        {!loading && data.staff_id && data.date && times.length === 0 && (
                            <p className="mt-2 text-sm text-gray-500">مفيش مواعيد فاضية في اليوم ده.</p>
                        )}
                        <div className="mt-2 grid grid-cols-4 gap-2" dir="ltr">
                            {times.map((t) => {
                                const hhmm = t.slice(11, 16);
                                return (
                                    <button
                                        type="button"
                                        key={t}
                                        onClick={() => setData('time', hhmm)}
                                        className={`rounded-lg border px-2 py-2 text-sm ${data.time === hhmm ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 hover:border-indigo-400'}`}
                                    >
                                        {hhmm}
                                    </button>
                                );
                            })}
                        </div>
                        {errors.time && <p className="mt-1 text-sm text-red-600">{errors.time}</p>}
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700">ملاحظات (اختياري)</label>
                        <textarea
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                            rows={2}
                            className="mt-1 w-full rounded-lg border-gray-300"
                        />
                    </div>

                    <button
                        disabled={processing || !data.time}
                        className="w-full rounded-lg bg-indigo-600 py-3 font-semibold text-white hover:bg-indigo-700 disabled:opacity-40"
                    >
                        تأكيد الحجز
                    </button>
                    {!auth.user && (
                        <p className="text-center text-xs text-gray-500">
                            هيوصلك كود الحجز، تحتفظ بيه مع رقمك عشان تقدر تعدل أو تلغي من صفحة "إدارة الحجز".
                        </p>
                    )}
                </form>
            </div>
        </div>
    );
}
