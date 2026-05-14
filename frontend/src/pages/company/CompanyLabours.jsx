import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Eye } from 'lucide-react';
import Card from '../../components/ui/Card';
import Table from '../../components/ui/Table';
import Input from '../../components/ui/Input';
import Button from '../../components/ui/Button';
import Badge from '../../components/ui/Badge';
import Pagination from '../../components/ui/Pagination';
import { companyLaboursAPI } from '../../services/api';
import { useToast } from '../../context/ToastContext';

const initialForm = {
    full_name: '',
    email: '',
    phone: '',
    gender: 'male',
    date_of_birth: '',
    address: '',
    city: '',
    aadhaar_number: '',
    pan_number: '',
    bank_name: '',
    bank_account_number: '',
    bank_ifsc_code: '',
    daily_wage_rate: '',
};

const CompanyLabours = () => {
    const navigate = useNavigate();
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [submitting, setSubmitting] = useState(false);
    const [showForm, setShowForm] = useState(false);
    const [labours, setLabours] = useState([]);
    const [search, setSearch] = useState('');
    const [searchTerm, setSearchTerm] = useState('');
    const [form, setForm] = useState(initialForm);
    const [pagination, setPagination] = useState({ current_page: 1, per_page: 15, total: 0, last_page: 1 });

    const fetchLabours = async () => {
        try {
            setLoading(true);
            const response = await companyLaboursAPI.list({
                page: pagination.current_page,
                per_page: pagination.per_page,
                ...(searchTerm ? { search: searchTerm } : {}),
            });
            setLabours(response.data?.data || []);
            setPagination((prev) => ({ ...prev, ...(response.data?.meta || {}) }));
        } catch (error) {
            console.error('Failed to fetch company labours', error);
            setLabours([]);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchLabours();
    }, [pagination.current_page, searchTerm]);

    const onSearch = (e) => {
        e.preventDefault();
        setPagination((prev) => ({ ...prev, current_page: 1 }));
        setSearchTerm(search.trim());
    };

    const onCreate = async (e) => {
        e.preventDefault();
        setSubmitting(true);
        try {
            await companyLaboursAPI.create({
                ...form,
                daily_wage_rate: Number(form.daily_wage_rate || 0),
                is_active: true,
            });
            success('Labour created successfully.');
            setForm(initialForm);
            setShowForm(false);
            fetchLabours();
        } catch (error) {
            console.error('Failed to create labour', error);
        } finally {
            setSubmitting(false);
        }
    };

    const columns = [
        {
            header: 'Labour',
            render: (row) => (
                <div>
                    <p className="font-medium text-slate-900">{row.full_name}</p>
                    <p className="text-xs text-slate-500">{row.employee_id || '-'}</p>
                </div>
            ),
        },
        { header: 'Phone', accessor: 'phone' },
        { header: 'Daily Wage', render: (row) => `INR ${row.daily_wage_rate || 0}` },
        {
            header: 'Status',
            render: (row) => <Badge variant={row.is_active ? 'success' : 'warning'}>{row.is_active ? 'Active' : 'Inactive'}</Badge>,
        },
        {
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <button
                    type="button"
                    onClick={() => navigate(`/company/labours/${row.id}`)}
                    className="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-primary-50 text-primary-700 text-xs hover:bg-primary-100"
                >
                    <Eye className="w-3.5 h-3.5" />
                    Details
                </button>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Labours</h1>
                    <p className="text-slate-500 mt-1">Manage your company workforce records.</p>
                </div>
                <Button onClick={() => setShowForm((prev) => !prev)}>{showForm ? 'Close Form' : 'Add Labour'}</Button>
            </div>

            {showForm && (
                <Card title="Add New Labour">
                    <form onSubmit={onCreate} className="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <Input label="Full Name" value={form.full_name} onChange={(e) => setForm({ ...form, full_name: e.target.value })} required />
                        <Input label="Email" type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} required />
                        <Input label="Phone" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} required />
                        <Input label="Date of Birth" type="date" value={form.date_of_birth} onChange={(e) => setForm({ ...form, date_of_birth: e.target.value })} required />
                        <div className="space-y-1">
                            <label className="text-sm font-medium text-slate-700">Gender</label>
                            <select className="input" value={form.gender} onChange={(e) => setForm({ ...form, gender: e.target.value })}>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <Input label="City" value={form.city} onChange={(e) => setForm({ ...form, city: e.target.value })} />
                        <Input label="Address" value={form.address} onChange={(e) => setForm({ ...form, address: e.target.value })} className="md:col-span-2" />
                        <Input label="Aadhaar Number" value={form.aadhaar_number} onChange={(e) => setForm({ ...form, aadhaar_number: e.target.value })} required />
                        <Input label="PAN Number" value={form.pan_number} onChange={(e) => setForm({ ...form, pan_number: e.target.value })} required />
                        <Input label="Bank Name" value={form.bank_name} onChange={(e) => setForm({ ...form, bank_name: e.target.value })} required />
                        <Input label="Account Number" value={form.bank_account_number} onChange={(e) => setForm({ ...form, bank_account_number: e.target.value })} required />
                        <Input label="IFSC" value={form.bank_ifsc_code} onChange={(e) => setForm({ ...form, bank_ifsc_code: e.target.value })} required />
                        <Input label="Daily Wage Rate" type="number" value={form.daily_wage_rate} onChange={(e) => setForm({ ...form, daily_wage_rate: e.target.value })} required />
                        <div className="md:col-span-3 flex justify-end">
                            <Button type="submit" loading={submitting}>Create Labour</Button>
                        </div>
                    </form>
                </Card>
            )}

            <Card>
                <form onSubmit={onSearch} className="flex gap-3">
                    <Input placeholder="Search labour by name, email or phone" value={search} onChange={(e) => setSearch(e.target.value)} />
                    <Button type="submit">Search</Button>
                </form>
            </Card>

            <Card>
                <Table
                    columns={columns}
                    data={labours}
                    loading={loading}
                    emptyMessage="No labours found"
                    onRowClick={(row) => navigate(`/company/labours/${row.id}`)}
                />
                <Pagination pagination={pagination} onPageChange={(page) => setPagination((prev) => ({ ...prev, current_page: page }))} />
            </Card>
        </div>
    );
};

export default CompanyLabours;
