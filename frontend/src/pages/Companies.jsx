import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { Search, Eye } from 'lucide-react';
import { companiesAPI } from '../services/api';
import Card from '../components/ui/Card';
import Button from '../components/ui/Button';
import Input from '../components/ui/Input';
import Table from '../components/ui/Table';
import Badge from '../components/ui/Badge';
import Pagination from '../components/ui/Pagination';

const Companies = () => {
    const navigate = useNavigate();
    const [companies, setCompanies] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pagination, setPagination] = useState({ current_page: 1, per_page: 15, total: 0, last_page: 1 });
    const [search, setSearch] = useState('');
    const [searchTerm, setSearchTerm] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');

    useEffect(() => {
        fetchCompanies(searchTerm);
    }, [pagination.current_page, statusFilter, searchTerm]);

    const fetchCompanies = async (searchTerm = '') => {
        try {
            setLoading(true);
            const params = {
                page: pagination.current_page,
                per_page: pagination.per_page,
                ...(searchTerm && { search: searchTerm }),
                ...(statusFilter !== 'all' && { status: statusFilter }),
            };
            const response = await companiesAPI.list(params);
            setCompanies(response.data.data || []);
            if (response.data.meta) {
                setPagination(response.data.meta);
            }
        } catch (error) {
            console.error('Error fetching companies:', error);
            setCompanies([]);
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

    const handlePageChange = (page) => {
        setPagination({ ...pagination, current_page: page });
    };

    const columns = [
        {
            header: 'Company',
            accessor: 'name',
            render: (row) => (
                <div>
                    <p className="font-medium text-gray-900">{row.name}</p>
                    <p className="text-sm text-gray-500">{row.email}</p>
                </div>
            ),
        },
        {
            header: 'Industry',
            accessor: 'industry',
            render: (row) => row.industry || '-',
        },
        {
            header: 'Location',
            render: (row) => (
                <div>
                    <p className="text-gray-700">{row.city || '-'}</p>
                    <p className="text-sm text-gray-500">{row.state || ''}</p>
                </div>
            ),
        },
        {
            header: 'GST Number',
            accessor: 'gst_number',
            render: (row) => row.gst_number || '-',
        },
        {
            header: 'Status',
            accessor: 'is_active',
            render: (row) => (
                <Badge variant={row.is_active ? 'success' : 'danger'}>
                    {row.is_active ? 'Active' : 'Inactive'}
                </Badge>
            ),
        },
        {
            header: 'Action',
            className: 'text-right',
            render: (row) => (
                <button
                    type="button"
                    onClick={() => navigate(`/companies/${row.id}`)}
                    className="p-1.5 rounded-lg hover:bg-blue-50 text-blue-600"
                    title="View Company Details"
                >
                    <Eye className="w-4 h-4" />
                </button>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-2xl font-bold text-gray-900">Companies</h1>
                <p className="text-gray-500 mt-1">View all registered companies</p>
            </div>

            <Card>
                <form onSubmit={handleSearch} className="flex gap-4">
                    <div className="flex-1">
                        <Input
                            placeholder="Search by company name or email..."
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="max-w-md"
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
                    data={companies}
                    loading={loading}
                    emptyMessage="No companies found"
                />
                <Pagination
                    pagination={pagination}
                    onPageChange={handlePageChange}
                />
            </Card>
        </div>
    );
};

export default Companies;
