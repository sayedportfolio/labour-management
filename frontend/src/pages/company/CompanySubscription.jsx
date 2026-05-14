import { useEffect, useState } from 'react';
import Card from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import Badge from '../../components/ui/Badge';
import { companySubscriptionAPI } from '../../services/api';
import { useToast } from '../../context/ToastContext';

const CompanySubscription = () => {
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [current, setCurrent] = useState(null);
    const [usage, setUsage] = useState(null);
    const [plans, setPlans] = useState([]);
    const [changing, setChanging] = useState(false);

    const load = async () => {
        setLoading(true);
        try {
            const [currentRes, usageRes, plansRes] = await Promise.all([
                companySubscriptionAPI.current(),
                companySubscriptionAPI.usage(),
                companySubscriptionAPI.plans(),
            ]);
            setCurrent(currentRes.data?.data || null);
            setUsage(usageRes.data?.data || null);
            setPlans(plansRes.data?.data || []);
        } catch (error) {
            console.error('Failed to load subscription data', error);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, []);

    const onChangePlan = async (planId) => {
        const ok = window.confirm('Do you want to change to this plan?');
        if (!ok) return;

        setChanging(true);
        try {
            await companySubscriptionAPI.changePlan({ plan_id: planId });
            success('Subscription plan changed successfully.');
            load();
        } catch (error) {
            console.error('Failed to change plan', error);
        } finally {
            setChanging(false);
        }
    };

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-2xl font-bold text-slate-900">Subscription</h1>
                <p className="text-slate-500 mt-1">View current plan, usage and manage plan upgrades.</p>
            </div>

            <Card title="Current Subscription">
                {loading ? (
                    <p className="text-sm text-slate-500">Loading subscription...</p>
                ) : current ? (
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        <div>
                            <p className="text-slate-500">Plan</p>
                            <p className="font-semibold text-slate-900">{current.subscription_plan?.name || '-'}</p>
                        </div>
                        <div>
                            <p className="text-slate-500">Status</p>
                            <Badge variant={current.status === 'active' ? 'success' : 'warning'}>{current.status || 'inactive'}</Badge>
                        </div>
                        <div>
                            <p className="text-slate-500">Ends At</p>
                            <p className="font-medium text-slate-900">{current.end_date ? new Date(current.end_date).toLocaleDateString('en-IN') : '-'}</p>
                        </div>
                    </div>
                ) : (
                    <p className="text-sm text-slate-500">No current subscription found.</p>
                )}
            </Card>

            <Card title="Usage">
                {usage ? (
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                        {Object.entries(usage).map(([key, value]) => (
                            <div key={key} className="p-3 rounded-xl border border-slate-200 bg-slate-50">
                                <p className="text-slate-500 capitalize">{key.replace(/_/g, ' ')}</p>
                                <p className="text-lg font-semibold text-slate-900">{String(value)}</p>
                            </div>
                        ))}
                    </div>
                ) : (
                    <p className="text-sm text-slate-500">Usage data unavailable.</p>
                )}
            </Card>

            <Card title="Available Plans">
                <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    {plans.map((plan) => (
                        <div key={plan.id} className="p-4 rounded-xl border border-slate-200 bg-white">
                            <h3 className="font-semibold text-slate-900">{plan.name}</h3>
                            <p className="text-sm text-slate-500 mt-1">{plan.description || 'No description'}</p>
                            <p className="text-xl font-bold text-slate-900 mt-3">INR {plan.price || 0}</p>
                            <p className="text-xs text-slate-500">/{plan.billing_cycle || 'month'}</p>
                            <Button className="w-full mt-4" variant="secondary" loading={changing} onClick={() => onChangePlan(plan.id)}>
                                Switch to this plan
                            </Button>
                        </div>
                    ))}
                </div>
            </Card>
        </div>
    );
};

export default CompanySubscription;
