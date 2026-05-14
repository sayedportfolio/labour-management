import { useState, useEffect } from 'react';
import { Plus, Search, Edit, Trash2, Eye, EyeOff, Check, X } from 'lucide-react';
import { paymentCredentialsAPI } from '../services/api';
import Card from '../components/ui/Card';
import Button from '../components/ui/Button';
import Input from '../components/ui/Input';
import Table from '../components/ui/Table';
import Badge from '../components/ui/Badge';
import Pagination from '../components/ui/Pagination';
import Modal from '../components/ui/Modal';
import { useToast } from '../context/ToastContext';

const PaymentCredentials = () => {
    const { success } = useToast();
    const [credentials, setCredentials] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pagination, setPagination] = useState({ current_page: 1, per_page: 15, total: 0, last_page: 1 });
    const [search, setSearch] = useState('');
    const [showModal, setShowModal] = useState(false);
    const [showViewModal, setShowViewModal] = useState(false);
    const [editingCredential, setEditingCredential] = useState(null);
    const [viewingCredential, setViewingCredential] = useState(null);
    const [showSecrets, setShowSecrets] = useState({});
    const [formData, setFormData] = useState({
        gateway_name: '',
        gateway_type: 'payment_gateway',
        api_key: '',
        api_secret: '',
        webhook_secret: '',
        is_active: true,
        is_test_mode: false,
    });

    useEffect(() => {
        fetchCredentials();
    }, [pagination.current_page]);

    const fetchCredentials = async (searchTerm = '') => {
        try {
            setLoading(true);
            const params = {
                page: pagination.current_page,
                per_page: pagination.per_page,
                ...(searchTerm && { search: searchTerm }),
            };
            const response = await paymentCredentialsAPI.list(params);
            setCredentials(response.data.data || []);
            if (response.data.meta) {
                setPagination(response.data.meta);
            }
        } catch (error) {
            console.error('Error fetching credentials:', error);
            setCredentials([]);
        } finally {
            setLoading(false);
        }
    };

    const handleSearch = (e) => {
        e.preventDefault();
        setPagination({ ...pagination, current_page: 1 });
        fetchCredentials(search);
    };

    const handlePageChange = (page) => {
        setPagination({ ...pagination, current_page: page });
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        try {
            const payload = {
                ...formData,
                credentials: {
                    api_key: formData.api_key,
                    api_secret: formData.api_secret,
                    webhook_secret: formData.webhook_secret,
                },
            };
            if (editingCredential) {
                await paymentCredentialsAPI.update(editingCredential.id, payload);
            } else {
                await paymentCredentialsAPI.create(payload);
            }
            setShowModal(false);
            setEditingCredential(null);
            resetForm();
            fetchCredentials();
            success('Credential saved successfully!');
        } catch (error) {
            console.error('Error saving credential:', error);
        }
    };

    const handleEdit = (credential) => {
        setEditingCredential(credential);
        setFormData({
            gateway_name: credential.gateway_name || '',
            gateway_type: credential.gateway_type || 'payment_gateway',
            api_key: '',
            api_secret: '',
            webhook_secret: '',
            is_active: credential.is_active ?? true,
            is_test_mode: credential.is_test_mode ?? false,
        });
        setShowModal(true);
    };

    const handleView = (credential) => {
        setViewingCredential(credential);
        setShowViewModal(true);
    };

    const handleDelete = async (credential) => {
        if (window.confirm(`Are you sure you want to delete credential "${credential.gateway_name}"?`)) {
            try {
                await paymentCredentialsAPI.delete(credential.id);
                fetchCredentials();
                success('Credential deleted successfully!');
            } catch (error) {
                console.error('Error deleting credential:', error);
            }
        }
    };

    const resetForm = () => {
        setFormData({
            gateway_name: '',
            gateway_type: 'payment_gateway',
            api_key: '',
            api_secret: '',
            webhook_secret: '',
            is_active: true,
            is_test_mode: false,
        });
    };

    const toggleSecret = (id, field) => {
        setShowSecrets(prev => ({
            ...prev,
            [`${id}-${field}`]: !prev[`${id}-${field}`]
        }));
    };

    const maskSecret = (value) => {
        if (!value) return '-';
        return '••••••••' + value.slice(-4);
    };

    const columns = [
        {
            header: 'Gateway',
            accessor: 'gateway_name',
            render: (row) => <span className="font-medium text-gray-900">{row.gateway_name}</span>,
        },
        {
            header: 'Type',
            accessor: 'gateway_type',
            render: (row) => <Badge variant="info">{row.gateway_type || 'payment_gateway'}</Badge>,
        },
        {
            header: 'API Key',
            render: (row) => (
                <div className="flex items-center gap-2">
                    <span className="font-mono text-sm">
                        {row.credentials?.api_key ? maskSecret(row.credentials.api_key) : '-'}
                    </span>
                </div>
            ),
        },
        {
            header: 'Mode',
            render: (row) => (
                <Badge variant={row.is_test_mode ? 'warning' : 'success'}>
                    {row.is_test_mode ? 'Test' : 'Production'}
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
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <div className="flex items-center justify-end gap-2">
                    <button
                        onClick={() => handleView(row)}
                        className="p-1.5 rounded-lg hover:bg-gray-100 text-gray-600"
                    >
                        <Eye className="w-4 h-4" />
                    </button>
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
                    <h1 className="text-2xl font-bold text-gray-900">Payment Credentials</h1>
                    <p className="text-gray-500 mt-1">Manage payment gateway credentials</p>
                </div>
                <Button onClick={() => { resetForm(); setEditingCredential(null); setShowModal(true); }}>
                    <Plus className="w-4 h-4" />
                    Add Credential
                </Button>
            </div>

            <Card>
                <form onSubmit={handleSearch} className="flex gap-4">
                    <div className="flex-1">
                        <Input
                            placeholder="Search by gateway name..."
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
                    data={credentials}
                    loading={loading}
                    emptyMessage="No credentials found"
                />
                <Pagination
                    pagination={pagination}
                    onPageChange={handlePageChange}
                />
            </Card>

            {/* Add/Edit Modal */}
            <Modal
                isOpen={showModal}
                onClose={() => { setShowModal(false); setEditingCredential(null); }}
                title={editingCredential ? 'Edit Credential' : 'Add Credential'}
                size="lg"
                footer={
                    <>
                        <Button type="button" variant="secondary" onClick={() => { setShowModal(false); setEditingCredential(null); }}>
                            Cancel
                        </Button>
                        <Button type="submit" form="credential-form">
                            {editingCredential ? 'Update' : 'Create'}
                        </Button>
                    </>
                }
            >
                <form id="credential-form" onSubmit={handleSubmit} className="space-y-4">
                    <Input
                        label="Gateway Name"
                        value={formData.gateway_name}
                        onChange={(e) => setFormData({ ...formData, gateway_name: e.target.value })}
                        placeholder="e.g., Razorpay, Stripe"
                        required
                    />
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Gateway Type</label>
                        <select
                            value={formData.gateway_type}
                            onChange={(e) => setFormData({ ...formData, gateway_type: e.target.value })}
                            className="input"
                        >
                            <option value="payment_gateway">Payment Gateway</option>
                        </select>
                    </div>
                    <Input
                        label="API Key"
                        value={formData.api_key}
                        onChange={(e) => setFormData({ ...formData, api_key: e.target.value })}
                        placeholder={editingCredential ? "(Leave blank to keep current)" : "Enter API key"}
                    />
                    <Input
                        label="API Secret"
                        type="password"
                        value={formData.api_secret}
                        onChange={(e) => setFormData({ ...formData, api_secret: e.target.value })}
                        placeholder={editingCredential ? "(Leave blank to keep current)" : "Enter API secret"}
                    />
                    <Input
                        label="Webhook Secret"
                        value={formData.webhook_secret}
                        onChange={(e) => setFormData({ ...formData, webhook_secret: e.target.value })}
                        placeholder={editingCredential ? "(Leave blank to keep current)" : "Enter webhook secret"}
                    />
                    <div className="flex items-center gap-6">
                        <div className="flex items-center gap-2">
                            <input
                                type="checkbox"
                                id="is_active"
                                checked={formData.is_active}
                                onChange={(e) => setFormData({ ...formData, is_active: e.target.checked })}
                                className="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500"
                            />
                            <label htmlFor="is_active" className="text-sm text-gray-700">Active</label>
                        </div>
                        <div className="flex items-center gap-2">
                            <input
                                type="checkbox"
                                id="is_test_mode"
                                checked={formData.is_test_mode}
                                onChange={(e) => setFormData({ ...formData, is_test_mode: e.target.checked })}
                                className="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500"
                            />
                            <label htmlFor="is_test_mode" className="text-sm text-gray-700">Test Mode</label>
                        </div>
                    </div>
                </form>
            </Modal>

            {/* View Modal */}
            <Modal
                isOpen={showViewModal}
                onClose={() => { setShowViewModal(false); setViewingCredential(null); }}
                title="Credential Details"
                size="md"
                footer={
                    <Button variant="secondary" onClick={() => { setShowViewModal(false); setViewingCredential(null); }}>
                        Close
                    </Button>
                }
            >
                {viewingCredential && (
                    <div className="space-y-4">
                        <div className="grid grid-cols-2 gap-4">
                            <div>
                                <p className="text-sm text-gray-500">Gateway Name</p>
                                <p className="font-medium">{viewingCredential.gateway_name}</p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-500">Type</p>
                                <p className="font-medium">{viewingCredential.gateway_type}</p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-500">API Key</p>
                                <p className="font-mono text-sm">
                                    {viewingCredential.credentials?.api_key || '-'}
                                </p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-500">API Secret</p>
                                <p className="font-mono text-sm">
                                    {viewingCredential.credentials?.api_secret ? maskSecret(viewingCredential.credentials.api_secret) : '-'}
                                </p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-500">Webhook Secret</p>
                                <p className="font-mono text-sm">
                                    {viewingCredential.credentials?.webhook_secret ? maskSecret(viewingCredential.credentials.webhook_secret) : '-'}
                                </p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-500">Mode</p>
                                <Badge variant={viewingCredential.is_test_mode ? 'warning' : 'success'}>
                                    {viewingCredential.is_test_mode ? 'Test' : 'Production'}
                                </Badge>
                            </div>
                            <div>
                                <p className="text-sm text-gray-500">Status</p>
                                <Badge variant={viewingCredential.is_active ? 'success' : 'danger'}>
                                    {viewingCredential.is_active ? 'Active' : 'Inactive'}
                                </Badge>
                            </div>
                            <div>
                                <p className="text-sm text-gray-500">Last Used</p>
                                <p className="font-medium">{viewingCredential.last_used_at ? new Date(viewingCredential.last_used_at).toLocaleString() : 'Never'}</p>
                            </div>
                            <div className="col-span-2">
                                <p className="text-sm text-gray-500">Created At</p>
                                <p className="font-medium">{new Date(viewingCredential.created_at).toLocaleString()}</p>
                            </div>
                        </div>
                    </div>
                )}
            </Modal>
        </div>
    );
};

export default PaymentCredentials;
