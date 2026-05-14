import { useEffect, useState } from 'react';
import { Plus, Search, Edit, Trash2 } from 'lucide-react';
import { companyPaymentCredentialsAPI } from '../../services/api';
import Card from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import Table from '../../components/ui/Table';
import Badge from '../../components/ui/Badge';
import Pagination from '../../components/ui/Pagination';
import Modal from '../../components/ui/Modal';
import { useToast } from '../../context/ToastContext';

const CompanyPaymentCredentials = () => {
    const { success } = useToast();
    const [credentials, setCredentials] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pagination, setPagination] = useState({ current_page: 1, per_page: 15, total: 0, last_page: 1 });
    const [search, setSearch] = useState('');
    const [showModal, setShowModal] = useState(false);
    const [editingCredential, setEditingCredential] = useState(null);
    const [formData, setFormData] = useState({
        gateway_name: '',
        gateway_type: 'payment_gateway',
        api_key: '',
        api_secret: '',
        webhook_secret: '',
        is_active: true,
        is_test_mode: false,
    });

    const fetchCredentials = async (searchTerm = '') => {
        try {
            setLoading(true);
            const response = await companyPaymentCredentialsAPI.list({
                page: pagination.current_page,
                per_page: pagination.per_page,
                ...(searchTerm ? { search: searchTerm } : {}),
            });
            setCredentials(response.data?.data || []);
            if (response.data?.meta) {
                setPagination((prev) => ({ ...prev, ...response.data.meta }));
            }
        } catch (error) {
            console.error('Error fetching credentials:', error);
            setCredentials([]);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchCredentials();
    }, [pagination.current_page]);

    const handleSearch = (e) => {
        e.preventDefault();
        setPagination((prev) => ({ ...prev, current_page: 1 }));
        fetchCredentials(search);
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

    const handleSubmit = async (e) => {
        e.preventDefault();
        try {
            const payload = {
                gateway_name: formData.gateway_name,
                gateway_type: formData.gateway_type,
                is_active: formData.is_active,
                is_test_mode: formData.is_test_mode,
                credentials: {
                    api_key: formData.api_key,
                    api_secret: formData.api_secret,
                    webhook_secret: formData.webhook_secret,
                },
            };

            if (editingCredential) {
                await companyPaymentCredentialsAPI.update(editingCredential.id, payload);
            } else {
                await companyPaymentCredentialsAPI.create(payload);
            }

            success('Payment credential saved successfully.');
            setShowModal(false);
            setEditingCredential(null);
            resetForm();
            fetchCredentials(search);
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

    const handleDelete = async (credential) => {
        if (!window.confirm(`Delete credential "${credential.gateway_name}"?`)) return;

        try {
            await companyPaymentCredentialsAPI.delete(credential.id);
            success('Payment credential deleted successfully.');
            fetchCredentials(search);
        } catch (error) {
            console.error('Error deleting credential:', error);
        }
    };

    const columns = [
        {
            header: 'Gateway',
            render: (row) => <span className="font-medium text-slate-900">{row.gateway_name}</span>,
        },
        {
            header: 'Type',
            render: (row) => <Badge variant="info">{row.gateway_type || 'payment_gateway'}</Badge>,
        },
        {
            header: 'Mode',
            render: (row) => <Badge variant={row.is_test_mode ? 'warning' : 'success'}>{row.is_test_mode ? 'Test' : 'Production'}</Badge>,
        },
        {
            header: 'Status',
            render: (row) => <Badge variant={row.is_active ? 'success' : 'danger'}>{row.is_active ? 'Active' : 'Inactive'}</Badge>,
        },
        {
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <div className="flex items-center justify-end gap-2">
                    <button onClick={() => handleEdit(row)} className="p-1.5 rounded-lg hover:bg-gray-100 text-gray-600">
                        <Edit className="w-4 h-4" />
                    </button>
                    <button onClick={() => handleDelete(row)} className="p-1.5 rounded-lg hover:bg-red-50 text-red-600">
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
                    <h1 className="text-2xl font-bold text-slate-900">Payment Credentials</h1>
                    <p className="text-slate-500 mt-1">Configure company-specific payment gateways.</p>
                </div>
                <Button onClick={() => { resetForm(); setEditingCredential(null); setShowModal(true); }}>
                    <Plus className="w-4 h-4" />
                    Add Credential
                </Button>
            </div>

            <Card>
                <form onSubmit={handleSearch} className="flex gap-3">
                    <Input placeholder="Search by gateway name" value={search} onChange={(e) => setSearch(e.target.value)} />
                    <Button type="submit" variant="secondary" size="sm">
                        <Search className="w-4 h-4" />
                        Search
                    </Button>
                </form>
            </Card>

            <Card>
                <Table columns={columns} data={credentials} loading={loading} emptyMessage="No payment credentials found" />
                <Pagination pagination={pagination} onPageChange={(page) => setPagination((prev) => ({ ...prev, current_page: page }))} />
            </Card>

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
                        <Button type="submit" form="company-credential-form">
                            {editingCredential ? 'Update' : 'Create'}
                        </Button>
                    </>
                }
            >
                <form id="company-credential-form" onSubmit={handleSubmit} className="space-y-4">
                    <Input label="Gateway Name" value={formData.gateway_name} onChange={(e) => setFormData({ ...formData, gateway_name: e.target.value })} required />
                    <Input label="API Key" value={formData.api_key} onChange={(e) => setFormData({ ...formData, api_key: e.target.value })} />
                    <Input label="API Secret" type="password" value={formData.api_secret} onChange={(e) => setFormData({ ...formData, api_secret: e.target.value })} />
                    <Input label="Webhook Secret" value={formData.webhook_secret} onChange={(e) => setFormData({ ...formData, webhook_secret: e.target.value })} />
                    <div className="flex items-center gap-6">
                        <label className="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" checked={formData.is_active} onChange={(e) => setFormData({ ...formData, is_active: e.target.checked })} />
                            Active
                        </label>
                        <label className="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" checked={formData.is_test_mode} onChange={(e) => setFormData({ ...formData, is_test_mode: e.target.checked })} />
                            Test Mode
                        </label>
                    </div>
                </form>
            </Modal>
        </div>
    );
};

export default CompanyPaymentCredentials;
