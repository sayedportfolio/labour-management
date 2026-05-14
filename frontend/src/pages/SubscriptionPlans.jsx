import { useState, useEffect } from 'react';
import { Plus, Search, Edit, Trash2, Check } from 'lucide-react';
import { subscriptionPlansAPI } from '../services/api';
import Card from '../components/ui/Card';
import Button from '../components/ui/Button';
import Input from '../components/ui/Input';
import Table from '../components/ui/Table';
import Badge from '../components/ui/Badge';
import Pagination from '../components/ui/Pagination';
import Modal from '../components/ui/Modal';
import { useToast } from '../context/ToastContext';

const SubscriptionPlans = () => {
    const { success } = useToast();
    const [plans, setPlans] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pagination, setPagination] = useState({ current_page: 1, per_page: 15, total: 0, last_page: 1 });
    const [search, setSearch] = useState('');
    const [showModal, setShowModal] = useState(false);
    const [editingPlan, setEditingPlan] = useState(null);
    const [formData, setFormData] = useState({
        name: '',
        description: '',
        price: 0,
        billing_cycle: 'monthly',
        max_labours: 25,
        features: [],
        is_active: true,
    });
    const [featureInput, setFeatureInput] = useState('');

    useEffect(() => {
        fetchPlans();
    }, [pagination.current_page]);

    const fetchPlans = async (searchTerm = '') => {
        try {
            setLoading(true);
            const params = {
                page: pagination.current_page,
                per_page: pagination.per_page,
                ...(searchTerm && { search: searchTerm }),
            };
            const response = await subscriptionPlansAPI.list(params);
            setPlans(response.data.data || []);
            if (response.data.meta) {
                setPagination(response.data.meta);
            }
        } catch (error) {
            console.error('Error fetching plans:', error);
            setPlans([]);
        } finally {
            setLoading(false);
        }
    };

    const handleSearch = (e) => {
        e.preventDefault();
        setPagination({ ...pagination, current_page: 1 });
        fetchPlans(search);
    };

    const handlePageChange = (page) => {
        setPagination({ ...pagination, current_page: page });
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        try {
            const payload = {
                ...formData,
                features: formData.features,
            };
            if (editingPlan) {
                await subscriptionPlansAPI.update(editingPlan.id, payload);
            } else {
                await subscriptionPlansAPI.create(payload);
            }
            setShowModal(false);
            setEditingPlan(null);
            resetForm();
            fetchPlans();
            success('Plan saved successfully!');
        } catch (error) {
            console.error('Error saving plan:', error);
        }
    };

    const handleEdit = (plan) => {
        setEditingPlan(plan);
        setFormData({
            name: plan.name || '',
            description: plan.description || '',
            price: plan.price || 0,
            billing_cycle: plan.billing_cycle || 'monthly',
            max_labours: plan.max_labours || 25,
            features: plan.features || [],
            is_active: plan.is_active ?? true,
        });
        setShowModal(true);
    };

    const handleDelete = async (plan) => {
        if (window.confirm(`Are you sure you want to delete plan "${plan.name}"?`)) {
            try {
                await subscriptionPlansAPI.delete(plan.id);
                fetchPlans();
                success('Plan deleted successfully!');
            } catch (error) {
                console.error('Error deleting plan:', error);
            }
        }
    };

    const resetForm = () => {
        setFormData({
            name: '',
            description: '',
            price: 0,
            billing_cycle: 'monthly',
            max_labours: 25,
            features: [],
            is_active: true,
        });
        setFeatureInput('');
    };

    const addFeature = () => {
        if (featureInput.trim()) {
            setFormData({
                ...formData,
                features: [...formData.features, featureInput.trim()],
            });
            setFeatureInput('');
        }
    };

    const removeFeature = (index) => {
        const newFeatures = [...formData.features];
        newFeatures.splice(index, 1);
        setFormData({ ...formData, features: newFeatures });
    };

    const formatCurrency = (amount) => {
        return new Intl.NumberFormat('en-IN', {
            style: 'currency',
            currency: 'INR',
            maximumFractionDigits: 0,
        }).format(amount || 0);
    };

    const columns = [
        {
            header: 'Plan Name',
            accessor: 'name',
            render: (row) => <span className="font-medium text-gray-900">{row.name}</span>,
        },
        {
            header: 'Max Labours',
            accessor: 'max_labours',
            render: (row) => row.max_labours || '-',
        },
        {
            header: 'Price',
            accessor: 'price',
            render: (row) => (
                <div>
                    <span className="font-medium">{formatCurrency(row.price)}</span>
                    <span className="text-gray-500 text-sm"> /{row.billing_cycle_label || row.billing_cycle}</span>
                </div>
            ),
        },
        {
            header: 'Features',
            render: (row) => (
                <div className="flex flex-wrap gap-1">
                    {(row.features || []).slice(0, 2).map((feature, idx) => (
                        <Badge key={idx} variant="info">{feature}</Badge>
                    ))}
                    {(row.features || []).length > 2 && (
                        <Badge>+{row.features.length - 2}</Badge>
                    )}
                </div>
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
                    <h1 className="text-2xl font-bold text-gray-900">Subscription Plans</h1>
                    <p className="text-gray-500 mt-1">Manage subscription plans for companies</p>
                </div>
                <Button onClick={() => { resetForm(); setEditingPlan(null); setShowModal(true); }}>
                    <Plus className="w-4 h-4" />
                    Add Plan
                </Button>
            </div>

            <Card>
                <form onSubmit={handleSearch} className="flex gap-4">
                    <div className="flex-1">
                        <Input
                            placeholder="Search by plan name..."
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
                    data={plans}
                    loading={loading}
                    emptyMessage="No plans found"
                />
                <Pagination
                    pagination={pagination}
                    onPageChange={handlePageChange}
                />
            </Card>

            <Modal
                isOpen={showModal}
                onClose={() => { setShowModal(false); setEditingPlan(null); }}
                title={editingPlan ? 'Edit Plan' : 'Add Plan'}
                size="lg"
                footer={
                    <>
                        <Button type="button" variant="secondary" onClick={() => { setShowModal(false); setEditingPlan(null); }}>
                            Cancel
                        </Button>
                        <Button type="submit" form="plan-form">
                            {editingPlan ? 'Update' : 'Create'}
                        </Button>
                    </>
                }
            >
                <form id="plan-form" onSubmit={handleSubmit} className="space-y-4">
                    <Input
                        label="Plan Name"
                        value={formData.name}
                        onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                        required
                    />
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea
                            value={formData.description}
                            onChange={(e) => setFormData({ ...formData, description: e.target.value })}
                            rows={2}
                            className="input"
                        />
                    </div>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <Input
                            label="Price (₹)"
                            type="number"
                            value={formData.price}
                            onChange={(e) => setFormData({ ...formData, price: parseFloat(e.target.value) })}
                            required
                        />
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Billing Cycle</label>
                            <select
                                value={formData.billing_cycle}
                                onChange={(e) => setFormData({ ...formData, billing_cycle: e.target.value })}
                                className="input"
                            >
                                <option value="monthly">Monthly</option>
                                <option value="quarterly">Quarterly</option>
                                <option value="yearly">Yearly</option>
                            </select>
                        </div>
                        <Input
                            label="Max Labours"
                            type="number"
                            value={formData.max_labours}
                            onChange={(e) => setFormData({ ...formData, max_labours: parseInt(e.target.value) })}
                            required
                        />
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Features</label>
                        <div className="flex gap-2">
                            <Input
                                placeholder="Add a feature..."
                                value={featureInput}
                                onChange={(e) => setFeatureInput(e.target.value)}
                                onKeyPress={(e) => e.key === 'Enter' && (e.preventDefault(), addFeature())}
                                className="flex-1"
                            />
                            <Button type="button" variant="secondary" onClick={addFeature}>Add</Button>
                        </div>
                        <div className="flex flex-wrap gap-2 mt-2">
                            {formData.features.map((feature, idx) => (
                                <Badge key={idx} variant="success" className="flex items-center gap-1">
                                    {feature}
                                    <button type="button" onClick={() => removeFeature(idx)} className="ml-1 hover:text-red-600">
                                        ×
                                    </button>
                                </Badge>
                            ))}
                        </div>
                    </div>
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
                </form>
            </Modal>
        </div>
    );
};

export default SubscriptionPlans;
