import { useState, useEffect } from 'react';
import { Plus, Search, Edit, Trash2 } from 'lucide-react';
import { rolesAPI } from '../services/api';
import Card from '../components/ui/Card';
import Button from '../components/ui/Button';
import Input from '../components/ui/Input';
import Table from '../components/ui/Table';
import Badge from '../components/ui/Badge';
import Pagination from '../components/ui/Pagination';
import Modal from '../components/ui/Modal';
import { useToast } from '../context/ToastContext';

const Roles = () => {
    const { success } = useToast();
    const [roles, setRoles] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pagination, setPagination] = useState({ current_page: 1, per_page: 15, total: 0, last_page: 1 });
    const [search, setSearch] = useState('');
    const [showModal, setShowModal] = useState(false);
    const [editingRole, setEditingRole] = useState(null);
    const [formData, setFormData] = useState({
        name: '',
        display_name: '',
        description: '',
    });

    useEffect(() => {
        fetchRoles();
    }, [pagination.current_page]);

    const fetchRoles = async (searchTerm = '') => {
        try {
            setLoading(true);
            const params = {
                page: pagination.current_page,
                per_page: pagination.per_page,
                ...(searchTerm && { search: searchTerm }),
            };
            const response = await rolesAPI.list(params);
            setRoles(response.data.data || []);
            if (response.data.meta) {
                setPagination(response.data.meta);
            }
        } catch (error) {
            console.error('Error fetching roles:', error);
            setRoles([]);
        } finally {
            setLoading(false);
        }
    };

    const handleSearch = (e) => {
        e.preventDefault();
        setPagination({ ...pagination, current_page: 1 });
        fetchRoles(search);
    };

    const handlePageChange = (page) => {
        setPagination({ ...pagination, current_page: page });
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        try {
            if (editingRole) {
                await rolesAPI.update(editingRole.id, formData);
            } else {
                await rolesAPI.create(formData);
            }
            setShowModal(false);
            setEditingRole(null);
            resetForm();
            fetchRoles();
            success('Role saved successfully!');
        } catch (error) {
            console.error('Error saving role:', error);
        }
    };

    const handleEdit = (role) => {
        setEditingRole(role);
        setFormData({
            name: role.name || '',
            display_name: role.display_name || '',
            description: role.description || '',
        });
        setShowModal(true);
    };

    const handleDelete = async (role) => {
        if (window.confirm(`Are you sure you want to delete role "${role.display_name}"?`)) {
            try {
                await rolesAPI.delete(role.id);
                fetchRoles();
                success('Role deleted successfully!');
            } catch (error) {
                console.error('Error deleting role:', error);
            }
        }
    };

    const resetForm = () => {
        setFormData({
            name: '',
            display_name: '',
            description: '',
        });
    };

    const columns = [
        {
            header: 'Name',
            accessor: 'name',
            render: (row) => <span className="font-medium text-gray-900">{row.name}</span>,
        },
        {
            header: 'Display Name',
            accessor: 'display_name',
            render: (row) => row.display_name || '-',
        },
        {
            header: 'Description',
            accessor: 'description',
            render: (row) => row.description || '-',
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
                        onClick={() => handleDelete(row)}
                        className="p-1.5 rounded-lg hover:bg-red-50 text-red-600"
                    >
                        <Trash2 className="w-4 h-4" />
                    </button>
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900">Roles</h1>
                    <p className="text-gray-500 mt-1">Manage user roles and permissions</p>
                </div>
                <Button onClick={() => { resetForm(); setEditingRole(null); setShowModal(true); }}>
                    <Plus className="w-4 h-4" />
                    Add Role
                </Button>
            </div>

            <Card>
                <form onSubmit={handleSearch} className="flex gap-4">
                    <div className="flex-1">
                        <Input
                            placeholder="Search by name..."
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

            <Card>
                <Table
                    columns={columns}
                    data={roles}
                    loading={loading}
                    emptyMessage="No roles found"
                />
                <Pagination
                    pagination={pagination}
                    onPageChange={handlePageChange}
                />
            </Card>

            <Modal
                isOpen={showModal}
                onClose={() => { setShowModal(false); setEditingRole(null); }}
                title={editingRole ? 'Edit Role' : 'Add Role'}
                size="md"
                footer={
                    <>
                        <Button type="button" variant="secondary" onClick={() => { setShowModal(false); setEditingRole(null); }}>
                            Cancel
                        </Button>
                        <Button type="submit" form="role-form">
                            {editingRole ? 'Update' : 'Create'}
                        </Button>
                    </>
                }
            >
                <form id="role-form" onSubmit={handleSubmit} className="space-y-4">
                    <Input
                        label="Name"
                        value={formData.name}
                        onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                        required
                        disabled={editingRole}
                    />
                    <Input
                        label="Display Name"
                        value={formData.display_name}
                        onChange={(e) => setFormData({ ...formData, display_name: e.target.value })}
                        required
                    />
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea
                            value={formData.description}
                            onChange={(e) => setFormData({ ...formData, description: e.target.value })}
                            rows={3}
                            className="input"
                        />
                    </div>
                </form>
            </Modal>
        </div>
    );
};

export default Roles;
