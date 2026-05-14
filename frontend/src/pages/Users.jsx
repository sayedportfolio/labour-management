import { useState, useEffect } from 'react';
import { Search, Edit, Ban } from 'lucide-react';
import { usersAPI } from '../services/api';
import Card from '../components/ui/Card';
import Button from '../components/ui/Button';
import Input from '../components/ui/Input';
import Table from '../components/ui/Table';
import Badge from '../components/ui/Badge';
import Pagination from '../components/ui/Pagination';
import Modal from '../components/ui/Modal';
import { useToast } from '../context/ToastContext';

const Users = () => {
    const { success } = useToast();
    const [users, setUsers] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pagination, setPagination] = useState({ current_page: 1, per_page: 15, total: 0, last_page: 1 });
    const [search, setSearch] = useState('');
    const [showModal, setShowModal] = useState(false);
    const [editingUser, setEditingUser] = useState(null);
    const [formData, setFormData] = useState({
        name: '',
        email: '',
        phone: '',
        password: '',
        password_confirmation: '',
        role: 'company',
    });

    useEffect(() => {
        fetchUsers();
    }, [pagination.current_page]);

    const fetchUsers = async (searchTerm = '') => {
        try {
            setLoading(true);
            const params = {
                page: pagination.current_page,
                per_page: pagination.per_page,
                ...(searchTerm && { search: searchTerm }),
            };
            const response = await usersAPI.list(params);
            setUsers(response.data.data || []);
            if (response.data.meta) {
                setPagination(response.data.meta);
            }
        } catch (error) {
            console.error('Error fetching users:', error);
            setUsers([]);
        } finally {
            setLoading(false);
        }
    };

    const handleSearch = (e) => {
        e.preventDefault();
        setPagination({ ...pagination, current_page: 1 });
        fetchUsers(search);
    };

    const handlePageChange = (page) => {
        setPagination({ ...pagination, current_page: page });
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        if (!editingUser) return;
        try {
            const { password, ...data } = formData;
            await usersAPI.update(editingUser.id, password ? formData : data);
            setShowModal(false);
            setEditingUser(null);
            resetForm();
            fetchUsers();
            success('User saved successfully!');
        } catch (err) {
            console.error('Error saving user:', err);
        }
    };

    const handleEdit = (user) => {
        setEditingUser(user);
            setFormData({
                name: user.name || '',
                email: user.email || '',
                phone: user.phone || '',
                password: '',
                password_confirmation: '',
                role: user.role || 'company',
            });
        setShowModal(true);
    };

    const handleSuspend = async (user) => {
        if (window.confirm(`Suspend user "${user.name}"?`)) {
            try {
                await usersAPI.suspend(user.id);
                fetchUsers();
                success('User suspended successfully!');
            } catch (error) {
                console.error('Error suspending user:', error);
            }
        }
    };

    const resetForm = () => {
        setFormData({
            name: '',
            email: '',
            phone: '',
            password: '',
            password_confirmation: '',
            role: 'company',
        });
    };

    const columns = [
        {
            header: 'Name',
            accessor: 'name',
            render: (row) => (
                <div>
                    <p className="font-medium text-gray-900">{row.name}</p>
                    <p className="text-sm text-gray-500">{row.email}</p>
                </div>
            ),
        },
        {
            header: 'Phone',
            accessor: 'phone',
            render: (row) => row.phone || '-',
        },
        {
            header: 'Role',
            accessor: 'role',
            render: (row) => (
                <Badge variant={row.role === 'super_admin' ? 'danger' : row.role === 'company' ? 'info' : 'default'}>
                    {row.role || 'user'}
                </Badge>
            ),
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
            header: 'Created',
            accessor: 'created_at',
            render: (row) => new Date(row.created_at).toLocaleDateString(),
        },
        {
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <div className="flex items-center justify-end gap-2">
                    <button
                        onClick={() => handleEdit(row)}
                        className="p-1.5 rounded-lg hover:bg-gray-100 text-gray-600"
                    >
                        <Edit className="w-4 h-4" />
                    </button>
                    <button
                        onClick={() => handleSuspend(row)}
                        className="p-1.5 rounded-lg hover:bg-yellow-50 text-yellow-700"
                        title="Suspend User"
                    >
                        <Ban className="w-4 h-4" />
                    </button>
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            {/* Page Header */}
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900">Users</h1>
                    <p className="text-gray-500 mt-1">Manage system users and their roles</p>
                </div>
            </div>

            {/* Search */}
            <Card>
                <form onSubmit={handleSearch} className="flex gap-4">
                    <div className="flex-1">
                        <Input
                            placeholder="Search by name or email..."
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

            {/* Users Table */}
            <Card>
                <Table
                    columns={columns}
                    data={users}
                    loading={loading}
                    emptyMessage="No users found"
                />
                <Pagination
                    pagination={pagination}
                    onPageChange={handlePageChange}
                />
            </Card>

            {/* Add/Edit Modal */}
            <Modal
                isOpen={showModal}
                onClose={() => { setShowModal(false); setEditingUser(null); resetForm(); }}
                title="Edit User"
                size="md"
                footer={
                    <>
                        <Button type="button" variant="secondary" onClick={() => { setShowModal(false); setEditingUser(null); resetForm(); }}>
                            Cancel
                        </Button>
                        <Button type="submit" form="user-form">
                            Update
                        </Button>
                    </>
                }
            >
                <form id="user-form" onSubmit={handleSubmit} className="space-y-4">
                    <Input
                        label="Name"
                        value={formData.name}
                        onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                        required
                    />
                    <Input
                        label="Email"
                        type="email"
                        value={formData.email}
                        onChange={(e) => setFormData({ ...formData, email: e.target.value })}
                        required
                    />
                    <Input
                        label="Phone"
                        value={formData.phone}
                        onChange={(e) => setFormData({ ...formData, phone: e.target.value })}
                    />
                    <Input
                        label="New Password (leave blank to keep current)"
                        type="password"
                        value={formData.password}
                        onChange={(e) => setFormData({ ...formData, password: e.target.value })}
                    />
                    <Input
                        label="Confirm Password"
                        type="password"
                        value={formData.password_confirmation}
                        onChange={(e) => setFormData({ ...formData, password_confirmation: e.target.value })}
                    />
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Role</label>
                        <input value={formData.role} className="input bg-gray-50" disabled />
                    </div>
                </form>
            </Modal>
        </div>
    );
};

export default Users;
