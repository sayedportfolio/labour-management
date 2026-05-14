import { useEffect, useState } from 'react';
import Card from '../../components/ui/Card';
import Table from '../../components/ui/Table';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import Pagination from '../../components/ui/Pagination';
import { companySalaryAPI } from '../../services/api';
import { useToast } from '../../context/ToastContext';

const CompanySalaries = () => {
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [processing, setProcessing] = useState(false);
    const [month, setMonth] = useState(new Date().toISOString().slice(0, 7));
    const [salaries, setSalaries] = useState([]);
    const [pagination, setPagination] = useState({ current_page: 1, per_page: 15, total: 0, last_page: 1 });

    const loadSalaries = async () => {
        setLoading(true);
        try {
            const response = await companySalaryAPI.list({
                page: pagination.current_page,
                per_page: pagination.per_page,
                month: `${month}-01`,
            });
            setSalaries(response.data?.data || []);
            setPagination((prev) => ({ ...prev, ...(response.data?.meta || {}) }));
        } catch (error) {
            console.error('Failed to load salaries', error);
            setSalaries([]);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        loadSalaries();
    }, [pagination.current_page, month]);

    const processBulk = async () => {
        setProcessing(true);
        try {
            await companySalaryAPI.processBulk({ year_month: month });
            success('Bulk salary processed successfully.');
            loadSalaries();
        } catch (error) {
            console.error('Failed to process bulk salary', error);
        } finally {
            setProcessing(false);
        }
    };

    const downloadSlip = async (salaryId) => {
        try {
            const response = await companySalaryAPI.downloadSlip(salaryId);
            const blob = new Blob([response.data], { type: 'application/pdf' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `salary-slip-${salaryId}.pdf`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (error) {
            console.error('Failed to download slip', error);
        }
    };

    const columns = [
        {
            header: 'Labour',
            render: (row) => row.labour?.full_name || row.labour_name || row.labour_id,
        },
        {
            header: 'Month',
            render: (row) => row.salary_month || '-',
        },
        {
            header: 'Net Salary',
            render: (row) => `INR ${row.net_salary || 0}`,
        },
        {
            header: 'Status',
            accessor: 'payment_status',
        },
        {
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <button className="px-2 py-1 rounded-md bg-primary-50 text-primary-700 text-xs" onClick={() => downloadSlip(row.id)}>
                    Download Slip
                </button>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-2xl font-bold text-slate-900">Salaries</h1>
                <p className="text-slate-500 mt-1">Process monthly payroll and download salary slips.</p>
            </div>

            <Card>
                <div className="flex flex-col sm:flex-row gap-3 sm:items-end">
                    <Input label="Salary Month" type="month" value={month} onChange={(e) => setMonth(e.target.value)} />
                    <Button onClick={loadSalaries} variant="secondary">Load</Button>
                    <Button onClick={processBulk} loading={processing}>Process Bulk Salary</Button>
                </div>
            </Card>

            <Card>
                <Table columns={columns} data={salaries} loading={loading} emptyMessage="No salary records found" />
                <Pagination pagination={pagination} onPageChange={(page) => setPagination((prev) => ({ ...prev, current_page: page }))} />
            </Card>
        </div>
    );
};

export default CompanySalaries;
