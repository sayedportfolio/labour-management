import { useEffect, useState } from 'react';
import Card from '../../components/ui/Card';
import Table from '../../components/ui/Table';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import { companyAdvanceAPI, companyLaboursAPI } from '../../services/api';
import { useToast } from '../../context/ToastContext';

const CompanyLabourAdvances = () => {
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [submitting, setSubmitting] = useState(false);
    const [rows, setRows] = useState([]);
    const [labours, setLabours] = useState([]);
    const [form, setForm] = useState({ labour_id: '', advance_amount: '', total_installments: 1, advance_date: '', purpose: '' });

    const load = async () => {
        setLoading(true);
        try {
            const [advRes, labRes] = await Promise.all([
                companyAdvanceAPI.list({ per_page: 50 }),
                companyLaboursAPI.list({ per_page: 100 }),
            ]);
            setRows(advRes.data?.data || []);
            setLabours(labRes.data?.data || []);
        } catch (error) {
            console.error('Failed to load advances', error);
            setRows([]);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, []);

    const onCreate = async (e) => {
        e.preventDefault();
        setSubmitting(true);
        try {
            await companyAdvanceAPI.create({
                ...form,
                advance_amount: Number(form.advance_amount),
                total_installments: Number(form.total_installments || 1),
            });
            success('Advance request created successfully.');
            setForm({ labour_id: '', advance_amount: '', total_installments: 1, advance_date: '', purpose: '' });
            load();
        } catch (error) {
            console.error('Failed to create advance', error);
        } finally {
            setSubmitting(false);
        }
    };

    const approve = async (id) => {
        try {
            await companyAdvanceAPI.approve(id, {});
            success('Advance approved successfully.');
            load();
        } catch (error) {
            console.error('Failed to approve advance', error);
        }
    };

    const reject = async (id) => {
        const reason = window.prompt('Enter rejection reason');
        if (!reason) return;
        try {
            await companyAdvanceAPI.reject(id, { reason });
            success('Advance rejected successfully.');
            load();
        } catch (error) {
            console.error('Failed to reject advance', error);
        }
    };

    const columns = [
        { header: 'Labour', render: (row) => row.labour?.full_name || row.labour_id },
        { header: 'Amount', render: (row) => `INR ${row.advance_amount || 0}` },
        { header: 'Installments', render: (row) => `${row.remaining_installments || 0}/${row.total_installments || 0}` },
        { header: 'Status', accessor: 'status' },
        {
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <div className="flex justify-end gap-2">
                    <button disabled={row.status !== 'pending'} onClick={() => approve(row.id)} className="px-2 py-1 rounded-md text-xs bg-green-100 text-green-700 disabled:opacity-40">Approve</button>
                    <button disabled={row.status !== 'pending'} onClick={() => reject(row.id)} className="px-2 py-1 rounded-md text-xs bg-rose-100 text-rose-700 disabled:opacity-40">Reject</button>
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-2xl font-bold text-slate-900">Labour Advances</h1>
                <p className="text-slate-500 mt-1">Create and approve advance requests for labours.</p>
            </div>

            <Card title="Create Advance Request">
                <form onSubmit={onCreate} className="grid grid-cols-1 md:grid-cols-5 gap-3">
                    <div className="space-y-1">
                        <label className="text-sm font-medium text-slate-700">Labour</label>
                        <select className="input" value={form.labour_id} onChange={(e) => setForm({ ...form, labour_id: e.target.value })} required>
                            <option value="">Select Labour</option>
                            {labours.map((labour) => (
                                <option key={labour.id} value={labour.id}>{labour.full_name}</option>
                            ))}
                        </select>
                    </div>
                    <Input type="number" label="Amount" value={form.advance_amount} onChange={(e) => setForm({ ...form, advance_amount: e.target.value })} required />
                    <Input type="number" label="Installments" value={form.total_installments} onChange={(e) => setForm({ ...form, total_installments: e.target.value })} />
                    <Input type="date" label="Advance Date" value={form.advance_date} onChange={(e) => setForm({ ...form, advance_date: e.target.value })} required />
                    <Input label="Purpose" value={form.purpose} onChange={(e) => setForm({ ...form, purpose: e.target.value })} />
                    <div className="md:col-span-5 flex justify-end">
                        <Button type="submit" loading={submitting}>Submit Request</Button>
                    </div>
                </form>
            </Card>

            <Card>
                <Table columns={columns} data={rows} loading={loading} emptyMessage="No advance records found" />
            </Card>
        </div>
    );
};

export default CompanyLabourAdvances;
