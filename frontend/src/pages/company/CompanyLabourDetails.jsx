import { useEffect, useMemo, useState } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import { CalendarDays, Clock3, Wallet, ReceiptText, FileDown, Plus, Pencil, ArrowLeft } from 'lucide-react';
import Card from '../../components/ui/Card';
import Table from '../../components/ui/Table';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import Badge from '../../components/ui/Badge';
import Modal from '../../components/ui/Modal';
import { useToast } from '../../context/ToastContext';
import {
    companyLaboursAPI,
    companyOvertimeAPI,
    companyAdvanceAPI,
    companyProfileAPI,
} from '../../services/api';

const tabs = [
    { key: 'attendance', label: 'Attendance', icon: CalendarDays },
    { key: 'overtime', label: 'Overtime', icon: Clock3 },
    { key: 'advance', label: 'Advance', icon: Wallet },
    { key: 'salary', label: 'Salary', icon: ReceiptText },
    { key: 'report', label: 'Monthly Report', icon: FileDown },
];

const toMonthRange = (month) => {
    const [year, mon] = month.split('-').map(Number);
    const start = new Date(year, mon - 1, 1);
    const end = new Date(year, mon, 0);
    const fmt = (d) => {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    };
    return { from_date: fmt(start), to_date: fmt(end) };
};

const normalizeCollection = (payload) => {
    if (Array.isArray(payload)) return payload;
    if (Array.isArray(payload?.data)) return payload.data;
    return [];
};

const formatDate = (value) => {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return date.toLocaleDateString('en-IN', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const isApprovedLikeStatus = (value) => ['approved', 'paid', 'processed'].includes(String(value || '').toLowerCase());

const buildMonthlyAttendanceRows = (month, records) => {
    const normalizeDateKey = (value) => {
        if (!value) return '';
        if (typeof value === 'string') return value.slice(0, 10);
        const d = new Date(value);
        if (Number.isNaN(d.getTime())) return '';
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    };

    const map = new Map(
        (records || []).map((r) => {
            const key = normalizeDateKey(r.attendance_date);
            return [
                key,
                {
                    ...r,
                    attendance_date: key,
                },
            ];
        })
    );
    const [year, mon] = month.split('-').map(Number);
    const totalDays = new Date(year, mon, 0).getDate();
    const rows = [];

    for (let day = 1; day <= totalDays; day += 1) {
        const date = new Date(year, mon - 1, day);
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        const key = `${y}-${m}-${d}`;

        if (map.has(key)) {
            rows.push(map.get(key));
        } else {
            rows.push({
                id: `virtual-${key}`,
                attendance_date: key,
                status: 'not_marked',
                status_label: 'Not Marked',
                working_hours: 0,
                overtime_hours: 0,
            });
        }
    }

    return rows.reverse();
};

const CompanyLabourDetails = () => {
    const { id } = useParams();
    const navigate = useNavigate();
    const { success } = useToast();

    const [loading, setLoading] = useState(true);
    const [activeTab, setActiveTab] = useState('attendance');
    const [month, setMonth] = useState(new Date().toISOString().slice(0, 7));

    const [labour, setLabour] = useState(null);
    const [company, setCompany] = useState(null);
    const [attendanceRows, setAttendanceRows] = useState([]);
    const [overtimeRows, setOvertimeRows] = useState([]);
    const [advanceRows, setAdvanceRows] = useState([]);
    const [salaryRows, setSalaryRows] = useState([]);
    const [advanceBalanceRows, setAdvanceBalanceRows] = useState([]);

    const [showOvertimeModal, setShowOvertimeModal] = useState(false);
    const [showAdvanceModal, setShowAdvanceModal] = useState(false);
    const [editingOvertime, setEditingOvertime] = useState(null);
    const [editingAdvance, setEditingAdvance] = useState(null);
    const [submitting, setSubmitting] = useState(false);

    const [overtimeForm, setOvertimeForm] = useState({
        overtime_date: '',
        overtime_hours: '',
        hourly_rate: '',
        overtime_multiplier: 1.5,
        overtime_type: 'regular',
        description: '',
        status: 'pending',
    });

    const [advanceForm, setAdvanceForm] = useState({
        advance_amount: '',
        total_installments: 1,
        advance_date: '',
        purpose: '',
        status: 'pending',
    });

    const monthRange = useMemo(() => toMonthRange(month), [month]);

    const loadAll = async () => {
        setLoading(true);
        try {
            const [companyRes, labourRes, attendanceRes, overtimeRes, advanceRes, salaryRes, balanceRes] = await Promise.allSettled([
                companyProfileAPI.get(),
                companyLaboursAPI.show(id),
                companyLaboursAPI.attendance(id, monthRange),
                companyOvertimeAPI.list({ labour_id: id, per_page: 200 }),
                companyAdvanceAPI.list({ labour_id: id, per_page: 200 }),
                companyLaboursAPI.salaries(id, { per_page: 200 }),
                companyLaboursAPI.advanceBalances(id, { per_page: 24 }),
            ]);

            const companyData = companyRes.status === 'fulfilled' ? companyRes.value.data?.data || null : null;
            const labourData = labourRes.status === 'fulfilled' ? labourRes.value.data?.data || null : null;
            const attendanceData = attendanceRes.status === 'fulfilled' ? normalizeCollection(attendanceRes.value.data?.data) : [];
            const overtimeData = overtimeRes.status === 'fulfilled' ? normalizeCollection(overtimeRes.value.data?.data) : [];
            const advanceData = advanceRes.status === 'fulfilled' ? normalizeCollection(advanceRes.value.data?.data) : [];
            const salaryData = salaryRes.status === 'fulfilled' ? normalizeCollection(salaryRes.value.data?.data) : [];
            const balanceData = balanceRes.status === 'fulfilled' ? normalizeCollection(balanceRes.value.data?.data) : [];

            setCompany(companyData);
            setLabour(labourData);
            setAttendanceRows(buildMonthlyAttendanceRows(month, attendanceData));
            setOvertimeRows(overtimeData.filter((item) => (item.overtime_date || '').startsWith(month)));
            setAdvanceRows(advanceData.filter((item) => (item.advance_date || '').startsWith(month)));
            setSalaryRows(salaryData.filter((item) => (item.salary_month || '').startsWith(month)));
            setAdvanceBalanceRows(balanceData.filter((item) => (item.balance_month || '').startsWith(month)));

            const defaultHourly = Number(labourData?.daily_wage_rate || 0) / 8 || 0;
            setOvertimeForm((prev) => ({ ...prev, hourly_rate: prev.hourly_rate || defaultHourly.toFixed(2) }));
        } catch (error) {
            console.error('Failed to load labour details', error);
            setLabour(null);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        loadAll();
    }, [id, month]);

    const openAddOvertime = () => {
        setEditingOvertime(null);
        setOvertimeForm({
            overtime_date: `${month}-01`,
            overtime_hours: '',
            hourly_rate: (Number(labour?.daily_wage_rate || 0) / 8 || 0).toFixed(2),
            overtime_multiplier: 1.5,
            overtime_type: 'regular',
            description: '',
            status: 'pending',
        });
        setShowOvertimeModal(true);
    };

    const openEditOvertime = (row) => {
        setEditingOvertime(row);
        setOvertimeForm({
            overtime_date: row.overtime_date || `${month}-01`,
            overtime_hours: row.overtime_hours || '',
            hourly_rate: row.hourly_rate || '',
            overtime_multiplier: row.overtime_multiplier || 1.5,
            overtime_type: row.overtime_type || 'regular',
            description: row.description || '',
            status: row.status || 'pending',
        });
        setShowOvertimeModal(true);
    };

    const saveOvertime = async (e) => {
        e.preventDefault();
        setSubmitting(true);
        try {
            const overtimeAmount = Number(overtimeForm.overtime_hours || 0)
                * Number(overtimeForm.hourly_rate || 0)
                * Number(overtimeForm.overtime_multiplier || 1);

            const payload = {
                company_id: company?.id || labour?.current_employer_id,
                labour_id: Number(id),
                overtime_date: overtimeForm.overtime_date,
                overtime_hours: Number(overtimeForm.overtime_hours),
                hourly_rate: Number(overtimeForm.hourly_rate),
                overtime_multiplier: Number(overtimeForm.overtime_multiplier),
                overtime_amount: Number(overtimeAmount.toFixed(2)),
                overtime_type: overtimeForm.overtime_type,
                description: overtimeForm.description,
                status: overtimeForm.status,
            };

            if (editingOvertime) {
                await companyOvertimeAPI.update(editingOvertime.id, payload);
                success('Overtime updated successfully.');
            } else {
                await companyOvertimeAPI.create(payload);
                success('Overtime added successfully.');
            }

            setShowOvertimeModal(false);
            loadAll();
        } catch (error) {
            console.error('Failed to save overtime', error);
        } finally {
            setSubmitting(false);
        }
    };

    const openAddAdvance = () => {
        setEditingAdvance(null);
        setAdvanceForm({
            advance_amount: '',
            total_installments: 1,
            advance_date: `${month}-01`,
            purpose: '',
            status: 'pending',
        });
        setShowAdvanceModal(true);
    };

    const openEditAdvance = (row) => {
        setEditingAdvance(row);
        setAdvanceForm({
            advance_amount: row.advance_amount || '',
            total_installments: row.total_installments || 1,
            advance_date: row.advance_date || `${month}-01`,
            purpose: row.purpose || '',
            status: row.status || 'pending',
        });
        setShowAdvanceModal(true);
    };

    const saveAdvance = async (e) => {
        e.preventDefault();
        setSubmitting(true);
        try {
            const payload = {
                labour_id: Number(id),
                advance_amount: Number(advanceForm.advance_amount),
                total_installments: Number(advanceForm.total_installments),
                advance_date: advanceForm.advance_date,
                purpose: advanceForm.purpose,
                status: advanceForm.status,
            };

            if (editingAdvance) {
                await companyAdvanceAPI.update(editingAdvance.id, payload);
                success('Advance updated successfully.');
            } else {
                await companyAdvanceAPI.create(payload);
                success('Advance added successfully.');
            }

            setShowAdvanceModal(false);
            loadAll();
        } catch (error) {
            console.error('Failed to save advance', error);
        } finally {
            setSubmitting(false);
        }
    };

    const downloadMonthlyReport = async () => {
        try {
            const response = await companyLaboursAPI.generateReport(id, { month });
            const blob = new Blob([response.data], { type: 'application/pdf' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `labour-report-${id}-${month}.pdf`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
            success('Monthly report downloaded.');
        } catch (error) {
            console.error('Failed to download report', error);
        }
    };

    const attendanceColumns = [
        { header: 'Date', render: (row) => formatDate(row.attendance_date) },
        { header: 'Status', accessor: 'status_label' },
        { header: 'Working Hours', render: (row) => row.working_hours || 0 },
        { header: 'Overtime Hours', render: (row) => row.overtime_hours || 0 },
    ];

    const overtimeColumns = [
        { header: 'Date', render: (row) => formatDate(row.overtime_date) },
        { header: 'Hours', accessor: 'overtime_hours' },
        { header: 'Rate', render: (row) => `INR ${row.hourly_rate || 0}` },
        { header: 'Amount', render: (row) => `INR ${row.overtime_amount || 0}` },
        { header: 'Status', render: (row) => <Badge variant={row.status === 'approved' || row.status === 'paid' ? 'success' : 'warning'}>{row.status}</Badge> },
        {
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <button type="button" className="px-2 py-1 rounded-md bg-slate-100 text-slate-700 text-xs" onClick={() => openEditOvertime(row)}>
                    <Pencil className="w-3.5 h-3.5 inline mr-1" /> Edit
                </button>
            ),
        },
    ];

    const advanceColumns = [
        { header: 'Date', render: (row) => formatDate(row.advance_date) },
        { header: 'Amount', render: (row) => `INR ${row.advance_amount || 0}` },
        { header: 'Installments', render: (row) => `${row.remaining_installments || 0}/${row.total_installments || 0}` },
        { header: 'Remaining', render: (row) => `INR ${row.remaining_balance || 0}` },
        { header: 'Status', render: (row) => <Badge variant={row.status === 'approved' || row.status === 'paid' ? 'success' : 'warning'}>{row.status}</Badge> },
        {
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <button type="button" className="px-2 py-1 rounded-md bg-slate-100 text-slate-700 text-xs" onClick={() => openEditAdvance(row)}>
                    <Pencil className="w-3.5 h-3.5 inline mr-1" /> Edit
                </button>
            ),
        },
    ];

    const salaryColumns = [
        { header: 'Month', render: (row) => formatDate(row.salary_month) },
        { header: 'Present Days', render: (row) => row.total_present_days || row.present_days || '-' },
        { header: 'Overtime Amount', render: (row) => `INR ${row.overtime_amount || 0}` },
        { header: 'Net Salary', render: (row) => `INR ${row.net_salary || 0}` },
        { header: 'Status', accessor: 'payment_status' },
    ];

    const monthlyTotals = useMemo(() => {
        const attendanceDays = attendanceRows.reduce((sum, row) => {
            if (row.status === 'present') return sum + 1;
            if (row.status === 'half_day') return sum + 0.5;
            return sum;
        }, 0);

        const approvedOvertimeRows = overtimeRows.filter((item) => isApprovedLikeStatus(item.status));
        const approvedAdvanceRows = advanceRows.filter((item) => isApprovedLikeStatus(item.status));
        const processedSalaryRow = salaryRows.find((item) => isApprovedLikeStatus(item.status) || isApprovedLikeStatus(item.payment_status));

        const totalOvertimeHours = approvedOvertimeRows.reduce((sum, item) => sum + Number(item.overtime_hours || 0), 0);
        const totalOvertimeAmount = approvedOvertimeRows.reduce((sum, item) => sum + Number(item.overtime_amount || 0), 0);
        const totalAdvance = approvedAdvanceRows.reduce((sum, item) => sum + Number(item.advance_amount || 0), 0);

        // Prefer recorded monthly repayment from balance snapshot when available.
        const repaidFromBalance = Number(advanceBalanceRows?.[0]?.advance_repaid || 0);
        const estimatedAdvanceDeduction = approvedAdvanceRows.reduce((sum, item) => sum + Number(item.installment_amount || 0), 0);
        const advanceDeductionForSalary = repaidFromBalance > 0 ? repaidFromBalance : estimatedAdvanceDeduction;

        const processedPresentDays = Number(processedSalaryRow?.present_days || 0);
        const processedBasicSalary = Number(processedSalaryRow?.basic_salary || 0);
        const inferredDailyRate = processedPresentDays > 0 ? (processedBasicSalary / processedPresentDays) : 0;
        const dailyWageRate = Number(labour?.daily_wage_rate || 0) || inferredDailyRate;
        const estimatedBasicSalary = dailyWageRate * attendanceDays;
        const estimatedNetSalary = Math.max(estimatedBasicSalary + totalOvertimeAmount - advanceDeductionForSalary, 0);

        // Always show month-wise computed salary from current month data.
        const totalSalary = estimatedNetSalary;

        return {
            attendanceDays,
            totalOvertimeHours,
            totalOvertimeAmount,
            totalAdvance,
            totalSalary,
            salaryStatus: processedSalaryRow ? 'Processed' : 'Pending',
        };
    }, [attendanceRows, overtimeRows, advanceRows, salaryRows, advanceBalanceRows, labour]);

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between gap-3">
                <div>
                    <button type="button" onClick={() => navigate('/company/labours')} className="text-sm text-primary-600 hover:text-primary-700 inline-flex items-center gap-1 mb-2">
                        <ArrowLeft className="w-4 h-4" /> Back to Labour List
                    </button>
                    <h1 className="text-2xl font-bold text-slate-900">{labour?.full_name || labour?.name || 'Labour Details'}</h1>
                    <p className="text-slate-500 mt-1">Employee ID: {labour?.employee_id || '-'} | Monthly insights and actions</p>
                </div>
                <div className="flex items-end gap-2">
                    <div>
                        <label className="text-xs font-medium text-slate-600">Month</label>
                        <input type="month" value={month} onChange={(e) => setMonth(e.target.value)} className="input" />
                    </div>
                </div>
            </div>

            <div className="grid grid-cols-2 md:grid-cols-5 gap-3">
                <Card className="p-4"><p className="text-xs text-slate-500">Attendance Days</p><p className="text-xl font-semibold text-slate-900">{Number.isInteger(monthlyTotals.attendanceDays) ? monthlyTotals.attendanceDays : monthlyTotals.attendanceDays.toFixed(1)}</p></Card>
                <Card className="p-4"><p className="text-xs text-slate-500">Overtime Hours</p><p className="text-xl font-semibold text-slate-900">{monthlyTotals.totalOvertimeHours}</p></Card>
                <Card className="p-4"><p className="text-xs text-slate-500">Overtime Amount</p><p className="text-xl font-semibold text-slate-900">INR {monthlyTotals.totalOvertimeAmount.toFixed(2)}</p></Card>
                <Card className="p-4"><p className="text-xs text-slate-500">Advance Taken</p><p className="text-xl font-semibold text-slate-900">INR {monthlyTotals.totalAdvance.toFixed(2)}</p></Card>
                <Card className="p-4"><p className="text-xs text-slate-500">Net Salary [{monthlyTotals.salaryStatus}]</p><p className="text-xl font-semibold text-slate-900">INR {monthlyTotals.totalSalary.toFixed(2)}</p></Card>
            </div>

            <Card>
                <div className="flex flex-wrap gap-2">
                    {tabs.map((tab) => {
                        const Icon = tab.icon;
                        return (
                            <button
                                key={tab.key}
                                type="button"
                                onClick={() => setActiveTab(tab.key)}
                                className={`px-3 py-2 text-sm rounded-lg inline-flex items-center gap-2 ${activeTab === tab.key ? 'bg-primary-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}`}
                            >
                                <Icon className="w-4 h-4" /> {tab.label}
                            </button>
                        );
                    })}
                </div>
            </Card>

            <Card
                title={tabs.find((t) => t.key === activeTab)?.label}
                action={
                    activeTab === 'overtime' ? (
                        <Button size="sm" onClick={openAddOvertime}><Plus className="w-4 h-4" />Add Overtime</Button>
                    ) : activeTab === 'advance' ? (
                        <Button size="sm" onClick={openAddAdvance}><Plus className="w-4 h-4" />Add Advance</Button>
                    ) : activeTab === 'report' ? (
                        <Button size="sm" onClick={downloadMonthlyReport}><FileDown className="w-4 h-4" />Download PDF Report</Button>
                    ) : null
                }
            >
                {activeTab === 'attendance' && (
                    <Table columns={attendanceColumns} data={attendanceRows} loading={loading} emptyMessage="No attendance records for selected month" />
                )}
                {activeTab === 'overtime' && (
                    <Table columns={overtimeColumns} data={overtimeRows} loading={loading} emptyMessage="No overtime records for selected month" />
                )}
                {activeTab === 'advance' && (
                    <div className="space-y-4">
                        <Table columns={advanceColumns} data={advanceRows} loading={loading} emptyMessage="No advance records for selected month" />
                        {advanceBalanceRows.length > 0 && (
                            <div className="p-4 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-700">
                                <p className="font-medium text-slate-900 mb-1">Monthly Balance Snapshot</p>
                                <p>
                                    Opening: INR {advanceBalanceRows[0]?.opening_balance || 0} | Taken: INR {advanceBalanceRows[0]?.advance_taken || 0} | Repaid: INR {advanceBalanceRows[0]?.advance_repaid || 0} | Closing: INR {advanceBalanceRows[0]?.closing_balance || 0}
                                </p>
                            </div>
                        )}
                    </div>
                )}
                {activeTab === 'salary' && (
                    <Table columns={salaryColumns} data={salaryRows} loading={loading} emptyMessage="No salary records for selected month" />
                )}
                {activeTab === 'report' && (
                    <div className="text-sm text-slate-600 space-y-3">
                        <p>This report includes month-wise attendance, overtime, advances and salary summary for this labour.</p>
                        <p>Selected month: <span className="font-semibold text-slate-900">{formatDate(`${month}-01`)}</span></p>
                        <p>Use the <span className="font-semibold">Download PDF Report</span> button to generate report instantly.</p>
                    </div>
                )}
            </Card>

            <Modal
                isOpen={showOvertimeModal}
                onClose={() => setShowOvertimeModal(false)}
                title={editingOvertime ? 'Update Overtime' : 'Add Overtime'}
                footer={
                    <>
                        <Button type="button" variant="secondary" onClick={() => setShowOvertimeModal(false)}>Cancel</Button>
                        <Button type="submit" form="overtime-form" loading={submitting}>{editingOvertime ? 'Update' : 'Save'}</Button>
                    </>
                }
            >
                <form id="overtime-form" onSubmit={saveOvertime} className="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <Input type="date" label="Overtime Date" value={overtimeForm.overtime_date} onChange={(e) => setOvertimeForm({ ...overtimeForm, overtime_date: e.target.value })} required />
                    <Input type="number" label="Overtime Hours" value={overtimeForm.overtime_hours} onChange={(e) => setOvertimeForm({ ...overtimeForm, overtime_hours: e.target.value })} required />
                    <Input type="number" step="0.01" label="Hourly Rate" value={overtimeForm.hourly_rate} onChange={(e) => setOvertimeForm({ ...overtimeForm, hourly_rate: e.target.value })} required />
                    <Input type="number" step="0.1" label="Multiplier" value={overtimeForm.overtime_multiplier} onChange={(e) => setOvertimeForm({ ...overtimeForm, overtime_multiplier: e.target.value })} required />
                    <div className="space-y-1">
                        <label className="block text-sm font-medium text-slate-700">Overtime Type</label>
                        <select className="input" value={overtimeForm.overtime_type} onChange={(e) => setOvertimeForm({ ...overtimeForm, overtime_type: e.target.value })}>
                            <option value="regular">Regular</option>
                            <option value="holiday">Holiday</option>
                            <option value="weekend">Weekend</option>
                            <option value="night_shift">Night Shift</option>
                        </select>
                    </div>
                    <div className="space-y-1">
                        <label className="block text-sm font-medium text-slate-700">Status</label>
                        <select className="input" value={overtimeForm.status} onChange={(e) => setOvertimeForm({ ...overtimeForm, status: e.target.value })}>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="paid">Paid</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div className="md:col-span-2">
                        <Input label="Description" value={overtimeForm.description} onChange={(e) => setOvertimeForm({ ...overtimeForm, description: e.target.value })} />
                    </div>
                </form>
            </Modal>

            <Modal
                isOpen={showAdvanceModal}
                onClose={() => setShowAdvanceModal(false)}
                title={editingAdvance ? 'Update Advance' : 'Add Advance'}
                footer={
                    <>
                        <Button type="button" variant="secondary" onClick={() => setShowAdvanceModal(false)}>Cancel</Button>
                        <Button type="submit" form="advance-form" loading={submitting}>{editingAdvance ? 'Update' : 'Save'}</Button>
                    </>
                }
            >
                <form id="advance-form" onSubmit={saveAdvance} className="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <Input type="number" label="Advance Amount" value={advanceForm.advance_amount} onChange={(e) => setAdvanceForm({ ...advanceForm, advance_amount: e.target.value })} required />
                    <Input type="number" label="Installments" value={advanceForm.total_installments} onChange={(e) => setAdvanceForm({ ...advanceForm, total_installments: e.target.value })} required />
                    <Input type="date" label="Advance Date" value={advanceForm.advance_date} onChange={(e) => setAdvanceForm({ ...advanceForm, advance_date: e.target.value })} required />
                    <div className="space-y-1">
                        <label className="block text-sm font-medium text-slate-700">Status</label>
                        <select className="input" value={advanceForm.status} onChange={(e) => setAdvanceForm({ ...advanceForm, status: e.target.value })}>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="paid">Paid</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div className="md:col-span-2">
                        <Input label="Purpose" value={advanceForm.purpose} onChange={(e) => setAdvanceForm({ ...advanceForm, purpose: e.target.value })} />
                    </div>
                </form>
            </Modal>
        </div>
    );
};

export default CompanyLabourDetails;
