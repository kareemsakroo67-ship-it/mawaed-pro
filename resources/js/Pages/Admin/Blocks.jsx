import { Head, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useLang } from '@/admin-i18n';

export default function Blocks({ staff, flash }) {
    const { t } = useLang();
    const block = useForm({ staff_id: '', date: '', start_time: '', end_time: '' });
    const unblock = useForm({ staff_id: '', date: '', start_time: '', end_time: '' });

    const field = (form, key, label, type) => (
        <div>
            <label className="block text-sm font-medium text-gray-700">{label}</label>
            <input
                type={type}
                value={form.data[key]}
                onChange={(e) => form.setData(key, e.target.value)}
                className="mt-1 w-full rounded-lg border-gray-300 text-sm"
                required
            />
        </div>
    );

    const staffSelect = (form) => (
        <div>
            <label className="block text-sm font-medium text-gray-700">Provider</label>
            <select
                value={form.data.staff_id}
                onChange={(e) => form.setData('staff_id', e.target.value)}
                className="mt-1 w-full rounded-lg border-gray-300 text-sm"
                required
            >
                <option value="">Choose</option>
                {staff.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
            </select>
        </div>
    );

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{t('page.blocks')}</h2>}>
            <Head title="Block time" />
            <div className="mx-auto max-w-xl px-4 py-8">
                <p className="text-sm text-gray-500">
                    Close a range or a whole day (00:00 to 23:59) for a provider: lunch, errands, holidays. Already-booked times are never touched.
                </p>
                {flash?.success && (
                    <div className="mt-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{flash.success}</div>
                )}
                <form
                    onSubmit={(e) => { e.preventDefault(); block.post(route('admin.slots.block'), { onSuccess: () => block.reset('start_time', 'end_time') }); }}
                    className="mt-4 space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                >
                    <h3 className="font-semibold text-gray-900">Block</h3>
                    {staffSelect(block)}
                    {field(block, 'date', 'Date', 'date')}
                    <div className="grid grid-cols-2 gap-4">
                        {field(block, 'start_time', 'From', 'time')}
                        {field(block, 'end_time', 'To', 'time')}
                    </div>
                    {block.errors.end_time && <p className="text-sm text-red-600">{block.errors.end_time}</p>}
                    <button disabled={block.processing} className="w-full rounded-lg bg-red-600 py-2.5 font-semibold text-white hover:bg-red-700 disabled:opacity-40">
                        Block this time
                    </button>
                </form>

                <form
                    onSubmit={(e) => { e.preventDefault(); unblock.post(route('admin.slots.unblock'), { onSuccess: () => unblock.reset('start_time', 'end_time') }); }}
                    className="mt-6 space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                >
                    <h3 className="font-semibold text-gray-900">Unblock</h3>
                    {staffSelect(unblock)}
                    {field(unblock, 'date', 'Date', 'date')}
                    <div className="grid grid-cols-2 gap-4">
                        {field(unblock, 'start_time', 'From', 'time')}
                        {field(unblock, 'end_time', 'To', 'time')}
                    </div>
                    <button disabled={unblock.processing} className="w-full rounded-lg bg-indigo-600 py-2.5 font-semibold text-white hover:bg-indigo-700 disabled:opacity-40">
                        Re-open this time
                    </button>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
