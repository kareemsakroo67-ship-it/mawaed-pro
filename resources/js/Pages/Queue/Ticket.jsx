import { Head, Link, useForm, router } from '@inertiajs/react';
import { useEffect } from 'react';

const statusAr = {
    waiting: 'مستني',
    called: 'اتنادى عليك — اتفضل',
    done: 'تمت الزيارة',
    no_show: 'فاتك الدور',
    cancelled: 'ملغي',
};

export default function Ticket({ ticket, board, flash }) {
    const cancel = useForm({});

    useEffect(() => {
        if (!['waiting', 'called'].includes(ticket.status)) return;
        const t = setInterval(() => router.reload({ only: ['ticket', 'board'] }), 10000);
        return () => clearInterval(t);
    }, [ticket.status]);

    return (
        <div className="min-h-screen bg-gray-50">
            <Head title={`رقمك ${ticket.number}`} />
            <div className="mx-auto max-w-xl px-6 py-10">
                <Link href={route('home')} className="text-sm text-indigo-600">→ الرئيسية</Link>
                {flash?.success && <div className="mt-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{flash.success}</div>}

                <div className="mt-6 rounded-xl bg-white p-8 text-center shadow-sm">
                    <div className="text-sm text-gray-500">رقمك في الدور</div>
                    <div className="mt-1 text-7xl font-extrabold text-indigo-700">{ticket.number}</div>
                    <div className="mt-3 text-sm font-medium text-gray-700">{ticket.guest_name}{ticket.service ? ` — ${ticket.service}` : ''}</div>
                    <span className={`mt-4 inline-block rounded-full px-4 py-1 text-sm font-semibold ${ticket.status === 'called' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700'}`}>
                        {statusAr[ticket.status]}
                    </span>

                    {ticket.status === 'waiting' && (
                        <div className="mt-6 grid grid-cols-3 gap-3 text-center text-sm">
                            <div className="rounded-lg bg-gray-50 p-3">
                                <div className="text-gray-500">بيتكشف</div>
                                <div className="text-xl font-bold text-gray-800">{board.now_serving ?? '—'}</div>
                            </div>
                            <div className="rounded-lg bg-gray-50 p-3">
                                <div className="text-gray-500">قدامك</div>
                                <div className="text-xl font-bold text-gray-800">{board.ahead}</div>
                            </div>
                            <div className="rounded-lg bg-gray-50 p-3">
                                <div className="text-gray-500">تقريباً</div>
                                <div className="text-xl font-bold text-gray-800">{board.estimated_minutes} د</div>
                            </div>
                        </div>
                    )}
                    {ticket.status === 'waiting' && <p className="mt-4 text-xs text-gray-400">الصفحة بتتحدث لوحدها كل 10 ثواني.</p>}
                </div>

                {ticket.status === 'waiting' && (
                    <button onClick={() => cancel.post(route('queue.cancel', ticket.reference))} disabled={cancel.processing}
                        className="mt-6 w-full rounded-lg border border-red-300 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                        إلغاء الرقم
                    </button>
                )}
            </div>
        </div>
    );
}
