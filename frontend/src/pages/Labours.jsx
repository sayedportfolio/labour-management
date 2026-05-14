import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Eye, Search, Ban, CheckCircle2 } from 'lucide-react';
import { laboursAPI } from '../services/api';
import Card from '../components/ui/Card';
import Table from '../components/ui/Table';
import Input from '../components/ui/Input';
import Button from '../components/ui/Button';
import Badge from '../components/ui/Badge';
import Pagination from '../components/ui/Pagination';
import { useToast } from '../context/ToastContext';

const Labours = () => {
    const navigate = useNavigate();
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [labours, setLabours] = useState([]);
    const [search, setSearch] = useState('');
    const [searchTerm, setSearchTerm] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [pagination, setPagination] = useState({
        current_page: 1,
        per_page: 15,
        total: 0,
        last_page: 1,
    });

    useEffect(() => {
        fetchLabours();
    }, [pagination.current_page, searchTerm, statusFilter]);

    const fetchLabours = async () => {
        try {
            setLoading(true);
            const response = await laboursAPI.list({
                page: pagination.current_page,
                per_page: pagination.per_page,
                ...(searchTerm ? { search: searchTerm } : {}),
                ...(statusFilter !== 'all' ? { status: statusFilter } : {}),
            });
            setLabours(response.data.data || []);
            setPagination((prev) => ({
                ...prev,
                ...(response.data.meta || {}),
            }));
        } catch (error) {
            console.error('Error fetching labours:', error);
            setLabours([]);
        } finally {
            setLoading(false);
        }
    };

    const handleSearch = (e) => {
        e.preventDefault();
        setPagination((prev) => ({ ...prev, current_page: 1 }));
        setSearchTerm(search.trim());
    };

    const handleStatusFilter = (nextStatus) => {
        setStatusFilter(nextStatus);
        setPagination((prev) => ({ ...prev, current_page: 1 }));
    };

    const handleSuspend = async (row, event) => {
        event.stopPropagation();
        const confirmed = window.confirm(`Suspend labour "${row.full_name}"?`);
        if (!confirmed) return;

        try {
            await laboursAPI.suspend(row.id);
            success('Labour account suspended successfully.');
            fetchLabours();
        } catch (error) {
            console.error('Error suspending labour:', error);
        }
    };

    const handleActivate = async (row, event) => {
        event.stopPropagation();
        const confirmed = window.confirm(`Activate labour "${row.full_name}"?`);
        if (!confirmed) return;

        try {
            await laboursAPI.activate(row.id);
            success('Labour account activated successfully.');
            fetchLabours();
        } catch (error) {
            console.error('Error activating labour:', error);
        }
    };

    const columns = [
        {
            header: 'Labour',
            render: (row) => (
                <div>
                    <p className="font-medium text-gray-900">{row.full_name}</p>
                    <p className="text-xs text-gray-500">{row.employee_id}</p>
                </div>
            ),
        },
        {
            header: 'Contact',
            render: (row) => (
                <div>
                    <p className="text-sm text-gray-700">{row.phone || '-'}</p>
                    <p className="text-xs text-gray-500">{row.email || '-'}</p>
                </div>
            ),
        },
        {
            header: 'Company',
            render: (row) => row.company?.name || '-',
        },
        {
            header: 'Status',
            render: (row) => (
                <Badge variant={row.is_active ? 'success' : 'danger'}>
                    {row.is_active ? 'Active' : 'Inactive'}
                </Badge>
            ),
        },
        {
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <div className="flex items-center justify-end gap-2">
                    <button
                        type="button"
                        onClick={(e) => {
                            e.stopPropagation();
                            navigate(`/labours/${row.id}`);
                        }}
                        className="p-1.5 rounded-lg hover:bg-blue-50 text-blue-600"
                        title="View Details"
                    >
                        <Eye className="w-4 h-4" />
                    </button>
                    {row.is_active ? (
                        <button
                            type="button"
                            onClick={(e) => handleSuspend(row, e)}
                            className="p-1.5 rounded-lg hover:bg-yellow-50 text-yellow-700"
                            title="Suspend Labour"
                        >
                            <Ban className="w-4 h-4" />
                        </button>
                    ) : (
                        <button
                            type="button"
                            onClick={(e) => handleActivate(row, e)}
                            className="p-1.5 rounded-lg hover:bg-green-50 text-green-700"
                            title="Activate Labour"
                        >
                            <CheckCircle2 className="w-4 h-4" />
                        </button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-2xl font-bold text-gray-900">Labours</h1>
                <p className="text-gray-500 mt-1">View all labour profiles across companies</p>
            </div>

            <Card>
                <form onSubmit={handleSearch} className="flex gap-3">
                    <div className="flex-1">
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search by name, phone, email, employee ID"
                        />
                    </div>
                    <Button type="submit" size="sm">
                        <Search className="w-4 h-4" />
                        Search
                    </Button>
                </form>
            </Card>

            <div className="flex items-center gap-2">
                <button
                    type="button"
                    onClick={() => handleStatusFilter('all')}
                    className={`px-3 py-1.5 text-sm rounded-lg ${statusFilter === 'all' ? 'bg-primary-600 text-white' : 'bg-white text-gray-700 border border-gray-200'}`}
                >
                    All
                </button>
                <button
                    type="button"
                    onClick={() => handleStatusFilter('active')}
                    className={`px-3 py-1.5 text-sm rounded-lg ${statusFilter === 'active' ? 'bg-green-600 text-white' : 'bg-white text-gray-700 border border-gray-200'}`}
                >
                    Active
                </button>
                <button
                    type="button"
                    onClick={() => handleStatusFilter('inactive')}
                    className={`px-3 py-1.5 text-sm rounded-lg ${statusFilter === 'inactive' ? 'bg-yellow-600 text-white' : 'bg-white text-gray-700 border border-gray-200'}`}
                >
                    Suspended
                </button>
            </div>

            <Card>
                <Table
                    columns={columns}
                    data={labours}
                    loading={loading}
                    emptyMessage="No labours found"
                    onRowClick={(row) => navigate(`/labours/${row.id}`)}
                />
                <Pagination
                    pagination={pagination}
                    onPageChange={(page) => setPagination((prev) => ({ ...prev, current_page: page }))}
                />
            </Card>
        </div>
    );
};

export default Labours;
