import { useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Briefcase, FileText, User, Ban, CheckCircle2 } from 'lucide-react';
import { laboursAPI } from '../services/api';
import Card from '../components/ui/Card';
import Button from '../components/ui/Button';
import Badge from '../components/ui/Badge';
import { useToast } from '../context/ToastContext';

const LabourDetails = () => {
    const { id } = useParams();
    const navigate = useNavigate();
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [labour, setLabour] = useState(null);

    useEffect(() => {
        fetchLabourDetails();
    }, [id]);

    const fetchLabourDetails = async () => {
        try {
            setLoading(true);
            const response = await laboursAPI.show(id);
            setLabour(response.data.data || null);
        } catch (error) {
            console.error('Error fetching labour details:', error);
            setLabour(null);
        } finally {
            setLoading(false);
        }
    };

    const handleSuspendLabour = async () => {
        if (!labour?.id) return;
        const confirmed = window.confirm(`Suspend labour "${labour.full_name}"?`);
        if (!confirmed) return;

        try {
            await laboursAPI.suspend(labour.id);
            success('Labour account suspended successfully.');
            fetchLabourDetails();
        } catch (error) {
            console.error('Error suspending labour:', error);
        }
    };

    const handleActivateLabour = async () => {
        if (!labour?.id) return;
        const confirmed = window.confirm(`Activate labour "${labour.full_name}"?`);
        if (!confirmed) return;

        try {
            await laboursAPI.activate(labour.id);
            success('Labour account activated successfully.');
            fetchLabourDetails();
        } catch (error) {
            console.error('Error activating labour:', error);
        }
    };

    if (loading) {
        return (
            <div className="flex items-center justify-center min-h-[400px]">
                <div className="animate-spin rounded-full h-10 w-10 border-b-2 border-primary-600"></div>
            </div>
        );
    }

    if (!labour) {
        return (
            <div className="text-center py-10">
                <p className="text-gray-500">Labour details not found</p>
                <Button variant="secondary" className="mt-4" onClick={() => navigate('/labours')}>
                    Back to Labours
                </Button>
            </div>
        );
    }

    return (
        <div className="space-y-6">
            <div className="flex items-center gap-3">
                <button
                    type="button"
                    onClick={() => navigate(-1)}
                    className="p-2 rounded-lg hover:bg-gray-100"
                >
                    <ArrowLeft className="w-5 h-5" />
                </button>
                <div>
                    <h1 className="text-2xl font-bold text-gray-900">{labour.full_name}</h1>
                    <p className="text-gray-500">Employee ID: {labour.employee_id}</p>
                </div>
                <div className="ml-auto">
                    {labour.is_active ? (
                        <Button variant="secondary" onClick={handleSuspendLabour}>
                            <Ban className="w-4 h-4" />
                            Suspend Labour
                        </Button>
                    ) : (
                        <Button variant="secondary" onClick={handleActivateLabour}>
                            <CheckCircle2 className="w-4 h-4" />
                            Activate Labour
                        </Button>
                    )}
                </div>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                <Card>
                    <p className="text-sm text-gray-500">Status</p>
                    <div className="mt-2">
                        <Badge variant={labour.is_active ? 'success' : 'danger'}>
                            {labour.is_active ? 'Active' : 'Inactive'}
                        </Badge>
                    </div>
                </Card>
                <Card>
                    <p className="text-sm text-gray-500">Documents</p>
                    <p className="text-2xl font-bold">{labour.statistics?.documents_count || 0}</p>
                </Card>
                <Card>
                    <p className="text-sm text-gray-500">Attendances</p>
                    <p className="text-2xl font-bold">{labour.statistics?.attendances_count || 0}</p>
                </Card>
                <Card>
                    <p className="text-sm text-gray-500">Salary Records</p>
                    <p className="text-2xl font-bold">{labour.statistics?.salary_records_count || 0}</p>
                </Card>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card>
                    <div className="flex items-center gap-2 mb-4">
                        <User className="w-4 h-4 text-gray-500" />
                        <h2 className="font-semibold text-gray-900">Personal Information</h2>
                    </div>
                    <div className="space-y-3 text-sm">
                        <p><span className="text-gray-500">Email:</span> {labour.email || '-'}</p>
                        <p><span className="text-gray-500">Phone:</span> {labour.phone || '-'}</p>
                        <p><span className="text-gray-500">Date of Birth:</span> {labour.date_of_birth || '-'}</p>
                        <p><span className="text-gray-500">Address:</span> {labour.address || '-'}</p>
                        <p><span className="text-gray-500">City/State:</span> {labour.city || '-'} {labour.state ? `, ${labour.state}` : ''}</p>
                        <p><span className="text-gray-500">PAN:</span> {labour.pan_number || '-'}</p>
                        <p><span className="text-gray-500">Aadhaar:</span> {labour.aadhaar_number || '-'}</p>
                    </div>
                </Card>

                <Card>
                    <div className="flex items-center gap-2 mb-4">
                        <Briefcase className="w-4 h-4 text-gray-500" />
                        <h2 className="font-semibold text-gray-900">Employment Information</h2>
                    </div>
                    <div className="space-y-3 text-sm">
                        <p><span className="text-gray-500">Company:</span> {labour.company?.name || '-'}</p>
                        <p><span className="text-gray-500">Company Email:</span> {labour.company?.email || '-'}</p>
                        <p><span className="text-gray-500">Daily Wage:</span> {labour.daily_wage_rate || '-'}</p>
                        <p><span className="text-gray-500">Experience:</span> {labour.experience || '-'}</p>
                        <p><span className="text-gray-500">Skills:</span> {labour.skills || '-'}</p>
                        <p><span className="text-gray-500">Verified:</span> {labour.is_verified ? 'Yes' : 'No'}</p>
                    </div>
                </Card>
            </div>

            <Card>
                <div className="flex items-center gap-2 mb-4">
                    <FileText className="w-4 h-4 text-gray-500" />
                    <h2 className="font-semibold text-gray-900">Documents</h2>
                </div>
                {labour.documents?.length > 0 ? (
                    <div className="space-y-2">
                        {labour.documents.map((doc) => (
                            <div key={doc.id} className="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p className="font-medium text-gray-900">{doc.document_type || 'Document'}</p>
                                    <p className="text-xs text-gray-500">{doc.file_name || '-'}</p>
                                </div>
                                <Badge variant={doc.status === 'active' ? 'success' : 'warning'}>
                                    {doc.status || 'unknown'}
                                </Badge>
                            </div>
                        ))}
                    </div>
                ) : (
                    <p className="text-gray-500">No documents found</p>
                )}
            </Card>
        </div>
    );
};

export default LabourDetails;
