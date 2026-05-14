import { useEffect, useState } from 'react';
import Card from '../../components/ui/Card';
import Table from '../../components/ui/Table';
import Button from '../../components/ui/Button';
import { companyNotificationsAPI } from '../../services/api';
import { useToast } from '../../context/ToastContext';

const CompanyNotifications = () => {
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [rows, setRows] = useState([]);
    const [unread, setUnread] = useState(0);

    const load = async () => {
        setLoading(true);
        try {
            const [listRes, unreadRes] = await Promise.all([
                companyNotificationsAPI.list({ per_page: 50 }),
                companyNotificationsAPI.unreadCount(),
            ]);
            setRows(listRes.data?.data || []);
            const unreadCount = unreadRes.data?.data?.count ?? unreadRes.data?.count ?? 0;
            setUnread(unreadCount);
        } catch (error) {
            console.error('Failed to load notifications', error);
            setRows([]);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, []);

    const markRead = async (id) => {
        try {
            await companyNotificationsAPI.markAsRead(id);
            success('Notification marked as read.');
            load();
        } catch (error) {
            console.error('Failed to mark read', error);
        }
    };

    const markAll = async () => {
        try {
            await companyNotificationsAPI.markAllAsRead();
            success('All notifications marked as read.');
            load();
        } catch (error) {
            console.error('Failed to mark all', error);
        }
    };

    const columns = [
        { header: 'Title', render: (row) => row.title || row.subject || row.event || 'Notification' },
        { header: 'Message', render: (row) => row.message || row.description || '-' },
        { header: 'Status', render: (row) => row.status || (row.read_at ? 'read' : 'unread') },
        { header: 'Time', render: (row) => row.created_at ? new Date(row.created_at).toLocaleString('en-IN') : '-' },
        {
            header: 'Action',
            className: 'text-right',
            render: (row) => (
                <button className="px-2 py-1 rounded-md text-xs bg-primary-50 text-primary-700" onClick={() => markRead(row.id)}>
                    Mark Read
                </button>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Notifications</h1>
                    <p className="text-slate-500 mt-1">Unread notifications: {unread}</p>
                </div>
                <div className="flex gap-2">
                    <Button variant="secondary" onClick={load}>Refresh</Button>
                    <Button onClick={markAll}>Mark All Read</Button>
                </div>
            </div>

            <Card>
                <Table columns={columns} data={rows} loading={loading} emptyMessage="No notifications found" />
            </Card>
        </div>
    );
};

export default CompanyNotifications;
