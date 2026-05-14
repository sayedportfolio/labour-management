import { useEffect, useState } from 'react';
import { Building2, Mail, Phone, MapPin, ShieldCheck, PencilLine } from 'lucide-react';
import Card from '../../components/ui/Card';
import Input from '../../components/ui/Input';
import Button from '../../components/ui/Button';
import { companyProfileAPI } from '../../services/api';
import { useToast } from '../../context/ToastContext';

const CompanyProfile = () => {
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [editing, setEditing] = useState(false);
    const [form, setForm] = useState({
        name: '',
        email: '',
        phone: '',
        industry: '',
        gst_number: '',
        pan_number: '',
        address: '',
        city: '',
        state: '',
        pincode: '',
    });
    const [originalForm, setOriginalForm] = useState(null);

    const loadProfile = async () => {
        setLoading(true);
        try {
            const response = await companyProfileAPI.get();
            const data = response.data?.data || {};
            const merged = { ...form, ...data };
            setForm(merged);
            setOriginalForm(merged);
        } catch (error) {
            console.error('Failed to load company profile', error);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        loadProfile();
    }, []);

    const onChange = (field, value) => {
        setForm((prev) => ({ ...prev, [field]: value }));
    };

    const onSubmit = async (e) => {
        e.preventDefault();
        setSaving(true);
        try {
            await companyProfileAPI.update(form);
            success('Company profile updated successfully.');
            setEditing(false);
            await loadProfile();
        } catch (error) {
            console.error('Failed to update profile', error);
        } finally {
            setSaving(false);
        }
    };

    const onCancelEdit = () => {
        if (originalForm) {
            setForm(originalForm);
        }
        setEditing(false);
    };

    const displayValue = (value) => value || '-';

    return (
        <div className="space-y-6">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Company Profile</h1>
                    <p className="text-slate-500 mt-1">Manage basic company information and compliance details.</p>
                </div>
                {!loading && !editing && (
                    <Button onClick={() => setEditing(true)}>
                        <PencilLine className="w-4 h-4" />
                        Edit Profile
                    </Button>
                )}
            </div>

            {loading ? (
                <Card>
                    <p className="text-sm text-slate-500">Loading profile...</p>
                </Card>
            ) : !editing ? (
                <>
                    <Card className="overflow-hidden">
                        <div className="bg-gradient-to-r from-primary-600 to-cyan-600 -m-6 mb-6 p-6 text-white">
                            <div className="flex items-center gap-4">
                                <div className="w-14 h-14 rounded-2xl bg-white/20 flex items-center justify-center">
                                    <Building2 className="w-7 h-7" />
                                </div>
                                <div>
                                    <h2 className="text-xl font-semibold">{displayValue(form.name)}</h2>
                                    <p className="text-sm text-white/90">{displayValue(form.industry)}</p>
                                </div>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div className="p-4 border border-slate-200 rounded-xl bg-slate-50/60">
                                <p className="text-xs uppercase tracking-wide text-slate-500">Primary Email</p>
                                <p className="mt-1 text-sm font-medium text-slate-800 flex items-center gap-2">
                                    <Mail className="w-4 h-4 text-slate-500" />
                                    {displayValue(form.email)}
                                </p>
                            </div>
                            <div className="p-4 border border-slate-200 rounded-xl bg-slate-50/60">
                                <p className="text-xs uppercase tracking-wide text-slate-500">Phone</p>
                                <p className="mt-1 text-sm font-medium text-slate-800 flex items-center gap-2">
                                    <Phone className="w-4 h-4 text-slate-500" />
                                    {displayValue(form.phone)}
                                </p>
                            </div>
                            <div className="p-4 border border-slate-200 rounded-xl bg-slate-50/60 md:col-span-2">
                                <p className="text-xs uppercase tracking-wide text-slate-500">Business Address</p>
                                <p className="mt-1 text-sm font-medium text-slate-800 flex items-center gap-2">
                                    <MapPin className="w-4 h-4 text-slate-500 shrink-0" />
                                    {[form.address, form.city, form.state, form.pincode].filter(Boolean).join(', ') || '-'}
                                </p>
                            </div>
                        </div>
                    </Card>

                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <Card title="Compliance Snapshot">
                            <div className="space-y-3">
                                <div className="flex items-center justify-between p-3 border border-slate-200 rounded-xl">
                                    <div className="flex items-center gap-2 text-sm text-slate-700">
                                        <ShieldCheck className="w-4 h-4 text-emerald-600" />
                                        GST Number
                                    </div>
                                    <span className="text-sm font-semibold text-slate-900">{displayValue(form.gst_number)}</span>
                                </div>
                                <div className="flex items-center justify-between p-3 border border-slate-200 rounded-xl">
                                    <div className="flex items-center gap-2 text-sm text-slate-700">
                                        <ShieldCheck className="w-4 h-4 text-emerald-600" />
                                        PAN Number
                                    </div>
                                    <span className="text-sm font-semibold text-slate-900">{displayValue(form.pan_number)}</span>
                                </div>
                            </div>
                        </Card>

                        <Card title="Profile Status">
                            <div className="space-y-3 text-sm">
                                <div className="flex items-center justify-between p-3 border border-slate-200 rounded-xl">
                                    <span className="text-slate-600">Business Details</span>
                                    <span className="font-medium text-slate-900">{form.name && form.industry ? 'Complete' : 'Needs Update'}</span>
                                </div>
                                <div className="flex items-center justify-between p-3 border border-slate-200 rounded-xl">
                                    <span className="text-slate-600">Contact Details</span>
                                    <span className="font-medium text-slate-900">{form.email && form.phone ? 'Complete' : 'Needs Update'}</span>
                                </div>
                                <div className="flex items-center justify-between p-3 border border-slate-200 rounded-xl">
                                    <span className="text-slate-600">Compliance IDs</span>
                                    <span className="font-medium text-slate-900">{form.gst_number && form.pan_number ? 'Complete' : 'Needs Update'}</span>
                                </div>
                            </div>
                        </Card>
                    </div>
                </>
            ) : (
                <Card title="Edit Company Profile">
                    <form onSubmit={onSubmit} className="space-y-6">
                        <div>
                            <h3 className="text-sm font-semibold text-slate-900 mb-3">Basic Information</h3>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <Input label="Company Name" value={form.name || ''} onChange={(e) => onChange('name', e.target.value)} required />
                                <Input label="Industry" value={form.industry || ''} onChange={(e) => onChange('industry', e.target.value)} />
                            </div>
                        </div>

                        <div>
                            <h3 className="text-sm font-semibold text-slate-900 mb-3">Contact Information</h3>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <Input label="Email" type="email" value={form.email || ''} onChange={(e) => onChange('email', e.target.value)} required />
                                <Input label="Phone" value={form.phone || ''} onChange={(e) => onChange('phone', e.target.value)} />
                            </div>
                        </div>

                        <div>
                            <h3 className="text-sm font-semibold text-slate-900 mb-3">Compliance</h3>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <Input label="GST Number" value={form.gst_number || ''} onChange={(e) => onChange('gst_number', e.target.value)} />
                                <Input label="PAN Number" value={form.pan_number || ''} onChange={(e) => onChange('pan_number', e.target.value)} />
                            </div>
                        </div>

                        <div>
                            <h3 className="text-sm font-semibold text-slate-900 mb-3">Address</h3>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div className="md:col-span-2">
                                    <Input label="Address" value={form.address || ''} onChange={(e) => onChange('address', e.target.value)} />
                                </div>
                                <Input label="City" value={form.city || ''} onChange={(e) => onChange('city', e.target.value)} />
                                <Input label="State" value={form.state || ''} onChange={(e) => onChange('state', e.target.value)} />
                                <Input label="Pincode" value={form.pincode || ''} onChange={(e) => onChange('pincode', e.target.value)} />
                            </div>
                        </div>

                        <div className="flex justify-end gap-3">
                            <Button type="button" variant="secondary" onClick={onCancelEdit}>
                                Cancel
                            </Button>
                            <Button type="submit" loading={saving}>
                                Save Changes
                            </Button>
                        </div>
                    </form>
                </Card>
            )}
        </div>
    );
};

export default CompanyProfile;
