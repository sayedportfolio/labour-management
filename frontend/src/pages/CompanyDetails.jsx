import { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import { ArrowLeft, Download, FileText, Users, CreditCard, Ban, CheckCircle2 } from 'lucide-react';
import { companiesAPI } from '../services/api';
import Card from '../components/ui/Card';
import Button from '../components/ui/Button';
import Badge from '../components/ui/Badge';
import { useToast } from '../context/ToastContext';

const CompanyDetails = () => {
    const { id } = useParams();
    const navigate = useNavigate();
    const { success } = useToast();
    const [companyDetails, setCompanyDetails] = useState(null);
    const [loading, setLoading] = useState(true);
    const [activeTab, setActiveTab] = useState('details');

    useEffect(() => {
        fetchCompanyDetails();
    }, [id]);

    const fetchCompanyDetails = async () => {
        try {
            setLoading(true);
            const response = await companiesAPI.getDetails(id);
            setCompanyDetails(response.data.data);
        } catch (error) {
            console.error('Error fetching company details:', error);
        } finally {
            setLoading(false);
        }
    };

    const formatCurrency = (amount) => {
        return new Intl.NumberFormat('en-IN', {
            style: 'currency',
            currency: 'INR',
            maximumFractionDigits: 0,
        }).format(amount || 0);
    };

    const handleDownloadDocument = async (doc) => {
        try {
            const response = await companiesAPI.downloadDocument(doc.id);
            const blobUrl = window.URL.createObjectURL(new Blob([response.data]));
            const link = document.createElement('a');
            link.href = blobUrl;
            link.download = doc.file_name || `company-document-${doc.id}`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(blobUrl);
        } catch (error) {
            console.error('Error downloading document:', error);
        }
    };

    const handleSuspendCompany = async () => {
        if (!companyDetails?.company?.id) return;

        const confirmed = window.confirm(`Suspend company "${companyDetails.company.name}"?`);
        if (!confirmed) return;

        try {
            await companiesAPI.suspend(companyDetails.company.id);
            success('Company account suspended successfully.');
            fetchCompanyDetails();
        } catch (error) {
            console.error('Error suspending company:', error);
        }
    };

    const handleActivateCompany = async () => {
        if (!companyDetails?.company?.id) return;

        const confirmed = window.confirm(`Activate company "${companyDetails.company.name}"?`);
        if (!confirmed) return;

        try {
            await companiesAPI.activate(companyDetails.company.id);
            success('Company account activated successfully.');
            fetchCompanyDetails();
        } catch (error) {
            console.error('Error activating company:', error);
        }
    };

    if (loading) {
        return (
            <div className="flex items-center justify-center min-h-[400px]">
                <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600"></div>
            </div>
        );
    }

    if (!companyDetails) {
        return (
            <div className="text-center py-8">
                <p className="text-gray-500">Unable to load company details</p>
                <Button variant="secondary" onClick={() => navigate('/companies')} className="mt-4">
                    Back to Companies
                </Button>
            </div>
        );
    }

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex items-center gap-4">
                <button
                    onClick={() => navigate('/companies')}
                    className="p-2 rounded-lg hover:bg-gray-100"
                >
                    <ArrowLeft className="w-5 h-5" />
                </button>
                <div>
                    <h1 className="text-2xl font-bold text-gray-900">
                        {companyDetails.company?.name}
                    </h1>
                    <p className="text-gray-500">Company Details</p>
                </div>
                <div className="ml-auto">
                    {companyDetails.company?.is_active ? (
                        <Button variant="secondary" onClick={handleSuspendCompany}>
                            <Ban className="w-4 h-4" />
                            Suspend Company
                        </Button>
                    ) : (
                        <Button variant="secondary" onClick={handleActivateCompany}>
                            <CheckCircle2 className="w-4 h-4" />
                            Activate Company
                        </Button>
                    )}
                </div>
            </div>

            {/* Stats Cards */}
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                <Card>
                    <div className="flex items-center gap-3">
                        <div className="p-3 bg-blue-100 rounded-lg">
                            <Users className="w-6 h-6 text-blue-600" />
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Total Labours</p>
                            <p className="text-2xl font-bold">{companyDetails.statistics?.total_labours || 0}</p>
                        </div>
                    </div>
                </Card>
                <Card>
                    <div className="flex items-center gap-3">
                        <div className="p-3 bg-green-100 rounded-lg">
                            <Users className="w-6 h-6 text-green-600" />
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Active Labours</p>
                            <p className="text-2xl font-bold">{companyDetails.statistics?.active_labours || 0}</p>
                        </div>
                    </div>
                </Card>
                <Card>
                    <div className="flex items-center gap-3">
                        <div className="p-3 bg-purple-100 rounded-lg">
                            <FileText className="w-6 h-6 text-purple-600" />
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Documents</p>
                            <p className="text-2xl font-bold">{companyDetails.statistics?.total_documents || 0}</p>
                        </div>
                    </div>
                </Card>
            </div>

            {/* Tabs */}
            <div className="border-b border-gray-200">
                <nav className="flex gap-1">
                    <button
                        onClick={() => setActiveTab('details')}
                        className={`px-4 py-3 text-sm font-medium border-b-2 ${activeTab === 'details'
                                ? 'border-primary-600 text-primary-600'
                                : 'border-transparent text-gray-500 hover:text-gray-700'
                            }`}
                    >
                        <div className="flex items-center gap-2">
                            <FileText className="w-4 h-4" />
                            Details
                        </div>
                    </button>
                    <button
                        onClick={() => setActiveTab('labours')}
                        className={`px-4 py-3 text-sm font-medium border-b-2 ${activeTab === 'labours'
                                ? 'border-primary-600 text-primary-600'
                                : 'border-transparent text-gray-500 hover:text-gray-700'
                            }`}
                    >
                        <div className="flex items-center gap-2">
                            <Users className="w-4 h-4" />
                            Labours ({companyDetails.statistics?.total_labours || 0})
                        </div>
                    </button>
                    <button
                        onClick={() => setActiveTab('documents')}
                        className={`px-4 py-3 text-sm font-medium border-b-2 ${activeTab === 'documents'
                                ? 'border-primary-600 text-primary-600'
                                : 'border-transparent text-gray-500 hover:text-gray-700'
                            }`}
                    >
                        <div className="flex items-center gap-2">
                            <FileText className="w-4 h-4" />
                            Documents ({companyDetails.statistics?.total_documents || 0})
                        </div>
                    </button>
                    <button
                        onClick={() => setActiveTab('subscription')}
                        className={`px-4 py-3 text-sm font-medium border-b-2 ${activeTab === 'subscription'
                                ? 'border-primary-600 text-primary-600'
                                : 'border-transparent text-gray-500 hover:text-gray-700'
                            }`}
                    >
                        <div className="flex items-center gap-2">
                            <CreditCard className="w-4 h-4" />
                            Subscription
                        </div>
                    </button>
                </nav>
            </div>

            {/* Tab Content */}
            {activeTab === 'details' && (
                <Card>
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <p className="text-sm text-gray-500">Company Name</p>
                            <p className="font-medium text-lg">{companyDetails.company?.name}</p>
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Email</p>
                            <p className="font-medium">{companyDetails.company?.email}</p>
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Phone</p>
                            <p className="font-medium">{companyDetails.company?.phone || '-'}</p>
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Industry</p>
                            <p className="font-medium">{companyDetails.company?.industry || '-'}</p>
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">GST Number</p>
                            <p className="font-medium">{companyDetails.company?.gst_number || '-'}</p>
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">PAN Number</p>
                            <p className="font-medium">{companyDetails.company?.pan_number || '-'}</p>
                        </div>
                        <div className="md:col-span-2 lg:col-span-3">
                            <p className="text-sm text-gray-500">Address</p>
                            <p className="font-medium">
                                {companyDetails.company?.address && (
                                    <>
                                        {companyDetails.company.address}
                                        {companyDetails.company?.city && `, ${companyDetails.company.city}`}
                                        {companyDetails.company?.state && `, ${companyDetails.company.state}`}
                                        {companyDetails.company?.pincode && ` - ${companyDetails.company.pincode}`}
                                    </>
                                )}
                                {!companyDetails.company?.address && '-'}
                            </p>
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Status</p>
                            <Badge variant={companyDetails.company?.is_active ? 'success' : 'danger'}>
                                {companyDetails.company?.is_active ? 'Active' : 'Inactive'}
                            </Badge>
                        </div>
                        <div>
                            <p className="text-sm text-gray-500">Created At</p>
                            <p className="font-medium">
                                {companyDetails.company?.created_at &&
                                    new Date(companyDetails.company.created_at).toLocaleDateString('en-IN', {
                                        year: 'numeric',
                                        month: 'long',
                                        day: 'numeric'
                                    })
                                }
                            </p>
                        </div>
                    </div>
                </Card>
            )}

            {activeTab === 'labours' && (
                <Card>
                    {companyDetails.labours?.length > 0 ? (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                            <thead className="bg-gray-50">
                                                <tr>
                                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aadhaar</th>
                                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Joined</th>
                                                    <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-gray-200">
                                                {companyDetails.labours.map((labour) => (
                                                    <tr key={labour.id} className="hover:bg-gray-50">
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                <div className="text-sm font-medium text-gray-900">{labour.name}</div>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                <div className="text-sm text-gray-900">{labour.phone || '-'}</div>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                <div className="text-sm text-gray-900">
                                                    {labour.aadhaar_number
                                                        ? '****' + labour.aadhaar_number.slice(-4)
                                                        : '-'}
                                                </div>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                <Badge variant={labour.is_active ? 'success' : 'danger'}>
                                                    {labour.is_active ? 'Active' : 'Inactive'}
                                                </Badge>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                <div className="text-sm text-gray-500">
                                                    {labour.created_at &&
                                                        new Date(labour.created_at).toLocaleDateString('en-IN')
                                                    }
                                                </div>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-right">
                                                <button
                                                    type="button"
                                                    onClick={() => navigate(`/labours/${labour.id}`)}
                                                    className="px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 rounded-lg"
                                                >
                                                    View
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="text-center py-8">
                            <Users className="w-12 h-12 text-gray-300 mx-auto mb-3" />
                            <p className="text-gray-500">No labours found for this company</p>
                        </div>
                    )}
                </Card>
            )}

            {activeTab === 'documents' && (
                <Card>
                    {companyDetails.documents?.length > 0 ? (
                        <div className="space-y-3">
                            {companyDetails.documents.map((doc) => (
                                <div key={doc.id} className="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100">
                                    <div className="flex items-center gap-3">
                                        <div className="p-2 bg-blue-100 rounded-lg">
                                            <FileText className="w-5 h-5 text-blue-600" />
                                        </div>
                                        <div>
                                            <p className="font-medium text-gray-900">{doc.title}</p>
                                            <p className="text-sm text-gray-500">
                                                {doc.document_type} • {doc.file_name}
                                            </p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => handleDownloadDocument(doc)}
                                        className="p-2 text-blue-600 hover:bg-blue-50 rounded-lg"
                                    >
                                        <Download className="w-5 h-5" />
                                    </button>
                                </div>
                            ))}
                        </div>
                    ) : (
                        <div className="text-center py-8">
                            <FileText className="w-12 h-12 text-gray-300 mx-auto mb-3" />
                            <p className="text-gray-500">No documents found for this company</p>
                        </div>
                    )}
                </Card>
            )}

            {activeTab === 'subscription' && (
                <Card>
                    {companyDetails.subscription ? (
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <p className="text-sm text-gray-500">Plan Name</p>
                                <p className="font-medium text-lg">{companyDetails.subscription.plan_name}</p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-500">Price</p>
                                <p className="font-medium text-lg">
                                    {formatCurrency(companyDetails.subscription.price)}
                                    <span className="text-gray-500 text-sm"> / {companyDetails.subscription.billing_cycle}</span>
                                </p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-500">Start Date</p>
                                <p className="font-medium">
                                    {companyDetails.subscription.starts_at &&
                                        new Date(companyDetails.subscription.starts_at).toLocaleDateString('en-IN', {
                                            year: 'numeric',
                                            month: 'long',
                                            day: 'numeric'
                                        })
                                    }
                                </p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-500">End Date</p>
                                <p className="font-medium">
                                    {companyDetails.subscription.ends_at &&
                                        new Date(companyDetails.subscription.ends_at).toLocaleDateString('en-IN', {
                                            year: 'numeric',
                                            month: 'long',
                                            day: 'numeric'
                                        })
                                    }
                                </p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-500">Status</p>
                                <Badge variant={companyDetails.subscription.status === 'active' ? 'success' : 'warning'}>
                                    {companyDetails.subscription.status}
                                </Badge>
                            </div>
                        </div>
                    ) : (
                        <div className="text-center py-8">
                            <CreditCard className="w-12 h-12 text-gray-300 mx-auto mb-3" />
                            <p className="text-gray-500">No active subscription</p>
                        </div>
                    )}
                </Card>
            )}
        </div>
    );
};

export default CompanyDetails;
