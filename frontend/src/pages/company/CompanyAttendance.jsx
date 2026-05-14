import { useEffect, useState } from 'react';
import Card from '../../components/ui/Card';
import Table from '../../components/ui/Table';
import Button from '../../components/ui/Button';
import { companyAttendanceAPI } from '../../services/api';
import { useToast } from '../../context/ToastContext';

const CompanyAttendance = () => {
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [date, setDate] = useState(new Date().toISOString().split('T')[0]);
    const [rows, setRows] = useState([]);

    const loadAttendance = async () => {
        setLoading(true);
        try {
            const response = await companyAttendanceAPI.list({ date });
            setRows(response.data?.data || []);
        } catch (error) {
            console.error('Failed to load attendance', error);
            setRows([]);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        loadAttendance();
    }, [date]);

    const markStatus = async (row, status) => {
        try {
            await companyAttendanceAPI.mark(row.labour_id || row.labour?.id, {
                attendance_date: date,
                status,
            });
            success(`Marked ${status} for ${row.labour_name || row.labour?.full_name || row.labour?.name || 'labour'}.`);
            loadAttendance();
        } catch (error) {
            console.error('Failed to mark attendance', error);
        }
    };

    const columns = [
        {
            header: 'Labour',
            render: (row) => row.labour_name || row.labour?.full_name || row.labour?.name || '-',
        },
        {
            header: 'Status',
            render: (row) => row.status || 'not_marked',
        },
        {
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <div className="flex justify-end gap-2">
                    <button type="button" onClick={() => markStatus(row, 'present')} className="px-2 py-1 rounded-md text-xs bg-green-100 text-green-700">Present</button>
                    <button type="button" onClick={() => markStatus(row, 'half_day')} className="px-2 py-1 rounded-md text-xs bg-amber-100 text-amber-700">Half Day</button>
                    <button type="button" onClick={() => markStatus(row, 'absent')} className="px-2 py-1 rounded-md text-xs bg-rose-100 text-rose-700">Absent</button>
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-2xl font-bold text-slate-900">Attendance</h1>
                <p className="text-slate-500 mt-1">Mark and monitor daily attendance for your labours.</p>
            </div>

            <Card>
                <div className="flex items-end gap-3">
                    <div>
                        <label className="text-sm font-medium text-slate-700">Date</label>
                        <input type="date" className="input mt-1" value={date} onChange={(e) => setDate(e.target.value)} />
                    </div>
                    <Button onClick={loadAttendance}>Refresh</Button>
                </div>
            </Card>

            <Card>
                <Table columns={columns} data={rows} loading={loading} emptyMessage="No labours found for attendance" />
            </Card>
        </div>
    );
};

export default CompanyAttendance;
