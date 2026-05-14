import { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { Users, CalendarCheck2, Wallet, Bell, FileClock, CreditCard } from 'lucide-react';
import Card from '../../components/ui/Card';
import Badge from '../../components/ui/Badge';
import {
    companyProfileAPI,
    companyLaboursAPI,
    companyLeaveAPI,
    companyAdvanceAPI,
    companySubscriptionAPI,
    companyNotificationsAPI,
} from '../../services/api';

const StatCard = ({ title, value, icon: Icon, tone = 'text-primary-600 bg-primary-50' }) => (
    <Card className="hover:shadow-md transition-shadow">
        <div className="flex items-start justify-between">
            <div>
                <p className="text-sm text-slate-500">{title}</p>
                <p className="text-2xl font-bold text-slate-900 mt-1">{value}</p>
            </div>
            <div className={`p-3 rounded-xl ${tone}`}>
                <Icon className="w-5 h-5" />
            </div>
        </div>
    </Card>
);

const CompanyDashboard = () => {
    const [loading, setLoading] = useState(true);
    const [profile, setProfile] = useState(null);
    const [stats, setStats] = useState({
        totalLabours: 0,
        activeLabours: 0,
        pendingLeaves: 0,
        pendingAdvances: 0,
        unreadNotifications: 0,
    });
    const [subscription, setSubscription] = useState(null);

    useEffect(() => {
        const load = async () => {
            setLoading(true);
            const results = await Promise.allSettled([
                companyProfileAPI.get(),
                companyLaboursAPI.list({ page: 1, per_page: 100 }),
                companyLeaveAPI.pending(),
                companyAdvanceAPI.pending(),
                companySubscriptionAPI.current(),
                companyNotificationsAPI.unreadCount(),
            ]);

            const [profileRes, labourRes, leaveRes, advanceRes, subRes, unreadRes] = results;

            if (profileRes.status === 'fulfilled') {
                setProfile(profileRes.value.data?.data || null);
            }

            const labourData = labourRes.status === 'fulfilled' ? labourRes.value.data?.data || [] : [];
            const pendingLeaves = leaveRes.status === 'fulfilled' ? leaveRes.value.data?.data || [] : [];
            const pendingAdvances = advanceRes.status === 'fulfilled' ? advanceRes.value.data?.data || [] : [];

            if (subRes.status === 'fulfilled') {
                setSubscription(subRes.value.data?.data || null);
            }

            const unreadCount = unreadRes.status === 'fulfilled'
                ? unreadRes.value.data?.data?.count ?? unreadRes.value.data?.count ?? 0
                : 0;

            setStats({
                totalLabours: labourData.length,
                activeLabours: labourData.filter((l) => l.is_active).length,
                pendingLeaves: pendingLeaves.length,
                pendingAdvances: pendingAdvances.length,
                unreadNotifications: unreadCount,
            });
            setLoading(false);
        };

        load();
    }, []);

    const subscriptionBadge = useMemo(() => {
        const status = subscription?.status || 'inactive';
        if (status === 'active') return <Badge variant="success">Active</Badge>;
        if (status === 'trial') return <Badge variant="info">Trial</Badge>;
        return <Badge variant="warning">{status}</Badge>;
    }, [subscription]);

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-2xl font-bold text-slate-900">Company Dashboard</h1>
                <p className="text-slate-500 mt-1">
                    {profile ? `Welcome, ${profile.name}` : 'Overview of your workforce and operations.'}
                </p>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <StatCard title="Total Labours" value={loading ? '...' : stats.totalLabours} icon={Users} />
                <StatCard title="Active Labours" value={loading ? '...' : stats.activeLabours} icon={Users} tone="text-green-600 bg-green-50" />
                <StatCard title="Pending Leaves" value={loading ? '...' : stats.pendingLeaves} icon={CalendarCheck2} tone="text-amber-600 bg-amber-50" />
                <StatCard title="Pending Advances" value={loading ? '...' : stats.pendingAdvances} icon={Wallet} tone="text-indigo-600 bg-indigo-50" />
                <StatCard title="Unread Alerts" value={loading ? '...' : stats.unreadNotifications} icon={Bell} tone="text-rose-600 bg-rose-50" />
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Subscription Status">
                    {subscription ? (
                        <div className="space-y-3 text-sm text-slate-700">
                            <div className="flex items-center justify-between">
                                <span className="text-slate-500">Plan</span>
                                <span className="font-semibold">{subscription.subscription_plan?.name || 'Current Plan'}</span>
                            </div>
                            <div className="flex items-center justify-between">
                                <span className="text-slate-500">Status</span>
                                {subscriptionBadge}
                            </div>
                            <div className="flex items-center justify-between">
                                <span className="text-slate-500">Ends At</span>
                                <span>{subscription.end_date ? new Date(subscription.end_date).toLocaleDateString('en-IN') : '-'}</span>
                            </div>
                            <Link to="/company/subscription" className="text-primary-600 text-sm font-medium hover:text-primary-700 inline-flex items-center gap-1">
                                <CreditCard className="w-4 h-4" /> Manage Subscription
                            </Link>
                        </div>
                    ) : (
                        <div className="text-sm text-slate-500">No active subscription found.</div>
                    )}
                </Card>

                <Card title="Quick Actions">
                    <div className="grid grid-cols-2 gap-3">
                        <Link to="/company/labours" className="p-3 rounded-xl border border-slate-200 hover:border-primary-500 hover:bg-primary-50 text-sm font-medium text-slate-700">Manage Labours</Link>
                        <Link to="/company/attendance" className="p-3 rounded-xl border border-slate-200 hover:border-primary-500 hover:bg-primary-50 text-sm font-medium text-slate-700">Mark Attendance</Link>
                        <Link to="/company/salaries" className="p-3 rounded-xl border border-slate-200 hover:border-primary-500 hover:bg-primary-50 text-sm font-medium text-slate-700">Process Salary</Link>
                        <Link to="/company/documents" className="p-3 rounded-xl border border-slate-200 hover:border-primary-500 hover:bg-primary-50 text-sm font-medium text-slate-700">Company Documents</Link>
                        <Link to="/company/leave-requests" className="p-3 rounded-xl border border-slate-200 hover:border-primary-500 hover:bg-primary-50 text-sm font-medium text-slate-700">Leave Requests</Link>
                        <Link to="/company/labour-advances" className="p-3 rounded-xl border border-slate-200 hover:border-primary-500 hover:bg-primary-50 text-sm font-medium text-slate-700">Advance Requests</Link>
                    </div>
                </Card>
            </div>

            <Card title="Pending Work Items">
                <div className="flex flex-wrap gap-3">
                    <div className="px-3 py-2 bg-amber-50 text-amber-800 rounded-lg text-sm inline-flex items-center gap-2">
                        <FileClock className="w-4 h-4" /> Leave approvals pending: {stats.pendingLeaves}
                    </div>
                    <div className="px-3 py-2 bg-indigo-50 text-indigo-800 rounded-lg text-sm inline-flex items-center gap-2">
                        <Wallet className="w-4 h-4" /> Advance approvals pending: {stats.pendingAdvances}
                    </div>
                    <div className="px-3 py-2 bg-rose-50 text-rose-800 rounded-lg text-sm inline-flex items-center gap-2">
                        <Bell className="w-4 h-4" /> Unread notifications: {stats.unreadNotifications}
                    </div>
                </div>
            </Card>
        </div>
    );
};

export default CompanyDashboard;
