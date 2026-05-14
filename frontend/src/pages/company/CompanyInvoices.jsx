import { useEffect, useState } from 'react';
import { FilePlus2 } from 'lucide-react';
import Card from '../../components/ui/Card';
import Table from '../../components/ui/Table';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import Badge from '../../components/ui/Badge';
import Pagination from '../../components/ui/Pagination';
import { companyInvoicesAPI } from '../../services/api';
import { useToast } from '../../context/ToastContext';

const CompanyInvoices = () => {
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [creating, setCreating] = useState(false);
    const [rows, setRows] = useState([]);
    const [month, setMonth] = useState(new Date().toISOString().slice(0, 7));
    const [statusFilter, setStatusFilter] = useState('');
    const [pagination, setPagination] = useState({ current_page: 1, per_page: 15, total: 0, last_page: 1 });

    const load = async () => {
        setLoading(true);
        try {
            const response = await companyInvoicesAPI.list({
                page: pagination.current_page,
                per_page: pagination.per_page,
                ...(statusFilter ? { status: statusFilter } : {}),
            });
            setRows(response.data?.data || []);
            if (response.data?.meta) {
                setPagination((prev) => ({ ...prev, ...response.data.meta }));
            }
        } catch (error) {
            console.error('Failed to load invoices', error);
            setRows([]);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, [pagination.current_page, statusFilter]);

    const createSalaryInvoice = async () => {
        setCreating(true);
        try {
            await companyInvoicesAPI.createSalaryInvoice({ year_month: month });
            success('Salary invoice created successfully.');
            load();
        } catch (error) {
            console.error('Failed to create salary invoice', error);
        } finally {
            setCreating(false);
        }
    };

    const markSent = async (id) => {
        try {
            await companyInvoicesAPI.markSent(id);
            success('Invoice marked as sent.');
            load();
        } catch (error) {
            console.error('Failed to mark sent', error);
        }
    };

    const markPaid = async (id) => {
        try {
            await companyInvoicesAPI.markPaid(id);
            success('Invoice marked as paid.');
            load();
        } catch (error) {
            console.error('Failed to mark paid', error);
        }
    };

    const columns = [
        { header: 'Invoice No', render: (row) => row.invoice_number || `#${row.id}` },
        { header: 'Type', render: (row) => <Badge variant="info">{row.invoice_type || 'custom'}</Badge> },
        { header: 'Client', render: (row) => row.client_name || '-' },
        { header: 'Amount', render: (row) => `INR ${row.total_amount || row.grand_total || 0}` },
        { header: 'Status', render: (row) => <Badge variant={row.status === 'paid' ? 'success' : row.status === 'sent' ? 'info' : 'warning'}>{row.status || 'draft'}</Badge> },
        {
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <div className="flex justify-end gap-2">
                    <button disabled={(row.status || '').toLowerCase() !== 'draft'} onClick={() => markSent(row.id)} className="px-2 py-1 rounded-md bg-blue-50 text-blue-700 text-xs disabled:opacity-40">Mark Sent</button>
                    <button disabled={(row.status || '').toLowerCase() === 'paid'} onClick={() => markPaid(row.id)} className="px-2 py-1 rounded-md bg-green-50 text-green-700 text-xs disabled:opacity-40">Mark Paid</button>
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Invoices</h1>
                    <p className="text-slate-500 mt-1">Manage salary and custom invoices for your company.</p>
                </div>
                <Button onClick={createSalaryInvoice} loading={creating}>
                    <FilePlus2 className="w-4 h-4" />
                    Create Salary Invoice
                </Button>
            </div>

            <Card>
                <div className="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                    <Input label="Salary Month" type="month" value={month} onChange={(e) => setMonth(e.target.value)} />
                    <div className="space-y-1">
                        <label className="text-sm font-medium text-slate-700">Status</label>
                        <select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)} className="input">
                            <option value="">All Status</option>
                            <option value="draft">Draft</option>
                            <option value="sent">Sent</option>
                            <option value="paid">Paid</option>
                            <option value="overdue">Overdue</option>
                        </select>
                    </div>
                    <Button variant="secondary" onClick={load}>Refresh</Button>
                </div>
            </Card>

            <Card>
                <Table columns={columns} data={rows} loading={loading} emptyMessage="No invoices found" />
                <Pagination pagination={pagination} onPageChange={(page) => setPagination((prev) => ({ ...prev, current_page: page }))} />
            </Card>
        </div>
    );
};

export default CompanyInvoices;
