import { useState, useEffect } from 'react';
import { Filter } from 'lucide-react';
import { auditLogsAPI } from '../services/api';
import Card from '../components/ui/Card';
import Button from '../components/ui/Button';
import Input from '../components/ui/Input';
import Table from '../components/ui/Table';
import Badge from '../components/ui/Badge';
import Pagination from '../components/ui/Pagination';

const AuditLogs = () => {
    const [logs, setLogs] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pagination, setPagination] = useState({ current_page: 1, per_page: 15, total: 0, last_page: 1 });
    const [filters, setFilters] = useState({
        search: '',
        action: '',
        date_from: '',
        date_to: '',
    });
    const [appliedFilters, setAppliedFilters] = useState({
        search: '',
        action: '',
        date_from: '',
        date_to: '',
    });

    useEffect(() => {
        fetchLogs();
    }, [pagination.current_page, appliedFilters]);

    useEffect(() => {
        const timeoutId = setTimeout(() => {
            const debouncedSearch = filters.search.trim();
            setAppliedFilters((prev) => ({ ...prev, search: debouncedSearch }));
            setPagination((prev) =>
                prev.current_page === 1 ? prev : { ...prev, current_page: 1 }
            );
        }, 400);

        return () => clearTimeout(timeoutId);
    }, [filters.search]);

    const fetchLogs = async () => {
        try {
            setLoading(true);
            const params = {
                page: pagination.current_page,
                per_page: pagination.per_page,
                ...(appliedFilters.search && { search: appliedFilters.search }),
                ...(appliedFilters.action && { action: appliedFilters.action }),
                ...(appliedFilters.date_from && { date_from: appliedFilters.date_from }),
                ...(appliedFilters.date_to && { date_to: appliedFilters.date_to }),
            };
            const response = await auditLogsAPI.list(params);
            setLogs(response.data.data || []);
            if (response.data.meta) {
                setPagination(response.data.meta);
            }
        } catch (error) {
            console.error('Error fetching logs:', error);
            setLogs([]);
        } finally {
            setLoading(false);
        }
    };

    const handleSearch = (e) => {
        e.preventDefault();
        const nextFilters = {
            ...filters,
            search: filters.search.trim(),
        };
        setFilters(nextFilters);
        setAppliedFilters(nextFilters);
        setPagination((prev) => ({ ...prev, current_page: 1 }));
    };

    const handleClearFilters = () => {
        const clearedFilters = {
            search: '',
            action: '',
            date_from: '',
            date_to: '',
        };
        setFilters(clearedFilters);
        setAppliedFilters(clearedFilters);
        setPagination((prev) => ({ ...prev, current_page: 1 }));
    };

    const handlePageChange = (page) => {
        setPagination({ ...pagination, current_page: page });
    };

    const getActionBadge = (action) => {
        const actionMap = {
            user_login: { variant: 'info', label: 'Login' },
            user_logout: { variant: 'default', label: 'Logout' },
            user_created: { variant: 'success', label: 'Created' },
            user_updated: { variant: 'warning', label: 'Updated' },
            user_deleted: { variant: 'danger', label: 'Deleted' },
            company_created: { variant: 'success', label: 'Company Created' },
            company_updated: { variant: 'warning', label: 'Company Updated' },
            subscription_created: { variant: 'success', label: 'Subscription' },
            payment_received: { variant: 'success', label: 'Payment' },
        };
        return actionMap[action] || { variant: 'default', label: action };
    };

    const columns = [
        {
            header: 'User',
            render: (row) => (
                <div>
                    <p className="font-medium text-gray-900">User ID: {row.user_id || '-'}</p>
                </div>
            ),
        },
        {
            header: 'Action',
            accessor: 'action',
            render: (row) => {
                const { variant, label } = getActionBadge(row.action);
                return <Badge variant={variant}>{label || row.action}</Badge>;
            },
        },
        {
            header: 'Description',
            accessor: 'description',
            render: (row) => row.description || '-',
        },
        {
            header: 'IP Address',
            accessor: 'ip_address',
            render: (row) => row.ip_address || '-',
        },
        {
            header: 'Date',
            accessor: 'created_at',
            render: (row) => (
                <div>
                    <p className="text-gray-900">{new Date(row.created_at).toLocaleDateString()}</p>
                    <p className="text-xs text-gray-500">{new Date(row.created_at).toLocaleTimeString()}</p>
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900">Audit Logs</h1>
                    <p className="text-gray-500 mt-1">Track system activities and user actions</p>
                </div>
            </div>

            <Card>
                <form
                    onSubmit={handleSearch}
                    className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[minmax(220px,1fr)_220px_160px_160px_auto] items-end gap-3"
                >
                    <Input
                        placeholder="Search..."
                        value={filters.search}
                        onChange={(e) => setFilters({ ...filters, search: e.target.value })}
                        className="w-full"
                    />
                    <select
                        value={filters.action}
                        onChange={(e) => setFilters({ ...filters, action: e.target.value })}
                        className="input w-full pr-9 leading-normal"
                    >
                        <option value="">All Actions</option>
                        <option value="user_login">Login</option>
                        <option value="user_logout">Logout</option>
                        <option value="user_created">User Created</option>
                        <option value="user_updated">User Updated</option>
                        <option value="company_created">Company Created</option>
                        <option value="subscription_created">Subscription</option>
                    </select>
                    <Input
                        type="date"
                        value={filters.date_from}
                        onChange={(e) => setFilters({ ...filters, date_from: e.target.value })}
                        className="w-full"
                    />
                    <Input
                        type="date"
                        value={filters.date_to}
                        onChange={(e) => setFilters({ ...filters, date_to: e.target.value })}
                        className="w-full"
                    />
                    <div className="flex w-full sm:w-auto gap-2">
                        <Button type="submit" size="md" className="w-full sm:w-auto">
                            <Filter className="h-4 w-4" />
                            Filter
                        </Button>
                        <Button
                            type="button"
                            variant="secondary"
                            size="md"
                            className="w-full sm:w-auto"
                            onClick={handleClearFilters}
                        >
                            Clear
                        </Button>
                    </div>
                </form>
            </Card>

            <Card>
                <Table
                    columns={columns}
                    data={logs}
                    loading={loading}
                    emptyMessage="No audit logs found"
                />
                <Pagination
                    pagination={pagination}
                    onPageChange={handlePageChange}
                />
            </Card>
        </div>
    );
};

export default AuditLogs;
