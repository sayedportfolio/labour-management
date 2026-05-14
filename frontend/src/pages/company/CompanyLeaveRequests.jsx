import { useEffect, useState } from 'react';
import Card from '../../components/ui/Card';
import Table from '../../components/ui/Table';
import Button from '../../components/ui/Button';
import { companyLeaveAPI } from '../../services/api';
import { useToast } from '../../context/ToastContext';

const CompanyLeaveRequests = () => {
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [requests, setRequests] = useState([]);

    const load = async () => {
        setLoading(true);
        try {
            const response = await companyLeaveAPI.list({ per_page: 50 });
            setRequests(response.data?.data || []);
        } catch (error) {
            console.error('Failed to load leave requests', error);
            setRequests([]);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, []);

    const approve = async (id) => {
        try {
            await companyLeaveAPI.approve(id, {});
            success('Leave request approved.');
            load();
        } catch (error) {
            console.error('Failed to approve leave', error);
        }
    };

    const reject = async (id) => {
        const reason = window.prompt('Enter rejection reason');
        if (!reason) return;
        try {
            await companyLeaveAPI.reject(id, { reason });
            success('Leave request rejected.');
            load();
        } catch (error) {
            console.error('Failed to reject leave', error);
        }
    };

    const columns = [
        { header: 'Labour', render: (row) => row.labour?.full_name || row.labour?.user?.name || row.labour_id },
        { header: 'Type', accessor: 'leave_type' },
        { header: 'Duration', render: (row) => `${row.start_date || '-'} to ${row.end_date || '-'}` },
        { header: 'Days', accessor: 'total_days' },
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
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Leave Requests</h1>
                    <p className="text-slate-500 mt-1">Approve or reject leave applications from labours.</p>
                </div>
                <Button onClick={load} variant="secondary">Refresh</Button>
            </div>

            <Card>
                <Table columns={columns} data={requests} loading={loading} emptyMessage="No leave requests found" />
            </Card>
        </div>
    );
};

export default CompanyLeaveRequests;
