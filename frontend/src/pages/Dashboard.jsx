import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import {
    Users,
    Building2,
    CreditCard,
    TrendingUp,
    TrendingDown,
    Activity,
    AlertCircle,
    CheckCircle,
} from 'lucide-react';
import { usersAPI, companiesAPI, subscriptionPlansAPI, auditLogsAPI } from '../services/api';
import Card from '../components/ui/Card';
import Badge from '../components/ui/Badge';

const StatCard = ({ title, value, icon: Icon, trend, trendValue, color = 'primary' }) => {
    const colors = {
        primary: 'bg-primary-50 text-primary-600',
        green: 'bg-green-50 text-green-600',
        orange: 'bg-orange-50 text-orange-600',
        blue: 'bg-blue-50 text-blue-600',
    };

    return (
        <Card className="hover:shadow-md transition-shadow">
            <div className="flex items-start justify-between">
                <div>
                    <p className="text-sm text-gray-500">{title}</p>
                    <p className="text-2xl font-bold text-gray-900 mt-1">{value}</p>
                    {trend && (
                        <div className={`flex items-center gap-1 mt-2 ${trend === 'up' ? 'text-green-600' : 'text-red-600'}`}>
                            {trend === 'up' ? (
                                <TrendingUp className="w-4 h-4" />
                            ) : (
                                <TrendingDown className="w-4 h-4" />
                            )}
                            <span className="text-sm font-medium">{trendValue}</span>
                        </div>
                    )}
                </div>
                <div className={`p-3 rounded-xl ${colors[color]}`}>
                    <Icon className="w-6 h-6" />
                </div>
            </div>
        </Card>
    );
};

const Dashboard = () => {
    const [stats, setStats] = useState({
        users: 0,
        companies: 0,
        activeSubscriptions: 0,
        totalRevenue: 0,
    });
    const [recentActivity, setRecentActivity] = useState([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        fetchDashboardData();
    }, []);

    const getActivityStatus = (action) => {
        const normalized = (action || '').toLowerCase();
        if (normalized.includes('delete') || normalized.includes('suspend')) return 'warning';
        if (normalized.includes('create') || normalized.includes('login') || normalized.includes('activate')) return 'success';
        return 'info';
    };

    const fetchDashboardData = async () => {
        try {
            setLoading(true);

            // Fetch users count
            const usersRes = await usersAPI.list({ per_page: 1 });
            const usersCount = usersRes.data.meta?.total || usersRes.data.data?.length || 0;

            // Fetch companies count
            const companiesRes = await companiesAPI.list({ per_page: 1 });
            const companiesCount = companiesRes.data.meta?.total || companiesRes.data.data?.length || 0;

            // Fetch subscription stats
            const plansRes = await subscriptionPlansAPI.stats();

            setStats({
                users: usersCount,
                companies: companiesCount,
                activeSubscriptions: plansRes.data.data?.active_subscriptions || 0,
                totalRevenue: plansRes.data.data?.total_revenue || 0,
            });

            // Fetch recent activity from audit logs
            const auditRes = await auditLogsAPI.list({ page: 1, per_page: 5 });
            const activity = (auditRes.data.data || []).map((log) => ({
                id: log.id,
                type: log.module || 'system',
                action: log.description || `${log.action_label || 'Action'} on ${log.model_name || 'resource'}`,
                time: log.time_ago || (log.created_at ? new Date(log.created_at).toLocaleString() : '-'),
                status: getActivityStatus(log.action || log.event),
            }));
            setRecentActivity(activity);
        } catch (error) {
            console.error('Error fetching dashboard data:', error);
            // Set fallback data
            setStats({
                users: 0,
                companies: 0,
                activeSubscriptions: 0,
                totalRevenue: 0,
            });
            setRecentActivity([]);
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

    return (
        <div className="space-y-6">
            {/* Page Header */}
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900">Dashboard</h1>
                    <p className="text-gray-500 mt-1">Welcome back! Here's what's happening with your system.</p>
                </div>
            </div>

            {/* Stats Grid */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <StatCard
                    title="Total Users"
                    value={loading ? '...' : stats.users}
                    icon={Users}
                    color="primary"
                    trend="up"
                    trendValue="+12% from last month"
                />
                <StatCard
                    title="Companies"
                    value={loading ? '...' : stats.companies}
                    icon={Building2}
                    color="blue"
                    trend="up"
                    trendValue="+8% from last month"
                />
                <StatCard
                    title="Active Subscriptions"
                    value={loading ? '...' : stats.activeSubscriptions}
                    icon={CreditCard}
                    color="green"
                />
                <StatCard
                    title="Total Revenue"
                    value={loading ? '...' : formatCurrency(stats.totalRevenue)}
                    icon={Activity}
                    color="orange"
                />
            </div>

            {/* Recent Activity & Quick Actions */}
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {/* Recent Activity */}
                <Card title="Recent Activity">
                    <div className="space-y-4">
                        {recentActivity.map((activity) => (
                            <div key={activity.id} className="flex items-start gap-3 pb-3 border-b border-gray-100 last:border-0">
                                <div className={`mt-1 p-1 rounded-full ${activity.status === 'success' ? 'bg-green-100' :
                                        activity.status === 'warning' ? 'bg-yellow-100' :
                                            'bg-blue-100'
                                    }`}>
                                    {activity.status === 'success' ? (
                                        <CheckCircle className="w-3 h-3 text-green-600" />
                                    ) : activity.status === 'warning' ? (
                                        <AlertCircle className="w-3 h-3 text-yellow-600" />
                                    ) : (
                                        <Activity className="w-3 h-3 text-blue-600" />
                                    )}
                                </div>
                                <div className="flex-1 min-w-0">
                                    <p className="text-sm text-gray-900">{activity.action}</p>
                                    <p className="text-xs text-gray-500">{activity.time}</p>
                                </div>
                                <Badge variant={
                                    activity.status === 'success' ? 'success' :
                                        activity.status === 'warning' ? 'warning' : 'info'
                                }>
                                    {activity.type}
                                </Badge>
                            </div>
                        ))}
                    </div>
                </Card>

                {/* Quick Actions */}
                <Card title="Quick Actions">
                    <div className="grid grid-cols-2 gap-3">
                        <Link
                            to="/users"
                            className="flex flex-col items-center justify-center p-4 rounded-xl border border-gray-200 hover:border-primary-500 hover:bg-primary-50 transition-colors"
                        >
                            <Users className="w-6 h-6 text-primary-600 mb-2" />
                            <span className="text-sm font-medium text-gray-700">Manage Users</span>
                        </Link>
                        <Link
                            to="/companies"
                            className="flex flex-col items-center justify-center p-4 rounded-xl border border-gray-200 hover:border-primary-500 hover:bg-primary-50 transition-colors"
                        >
                            <Building2 className="w-6 h-6 text-primary-600 mb-2" />
                            <span className="text-sm font-medium text-gray-700">Manage Companies</span>
                        </Link>
                        <Link
                            to="/subscription-plans"
                            className="flex flex-col items-center justify-center p-4 rounded-xl border border-gray-200 hover:border-primary-500 hover:bg-primary-50 transition-colors"
                        >
                            <CreditCard className="w-6 h-6 text-primary-600 mb-2" />
                            <span className="text-sm font-medium text-gray-700">Subscription Plans</span>
                        </Link>
                        <Link
                            to="/settings"
                            className="flex flex-col items-center justify-center p-4 rounded-xl border border-gray-200 hover:border-primary-500 hover:bg-primary-50 transition-colors"
                        >
                            <Activity className="w-6 h-6 text-primary-600 mb-2" />
                            <span className="text-sm font-medium text-gray-700">System Settings</span>
                        </Link>
                    </div>
                </Card>
            </div>
        </div>
    );
};

export default Dashboard;
