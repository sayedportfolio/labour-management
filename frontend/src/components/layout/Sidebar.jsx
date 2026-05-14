import { NavLink } from 'react-router-dom';
import {
    LayoutDashboard,
    Users,
    UserSquare2,
    Building2,
    Shield,
    Settings,
    CreditCard,
    FileText,
    ClipboardList,
    X,
    CalendarCheck2,
    Wallet,
    Bell,
    ReceiptText,
} from 'lucide-react';
import { useAuth } from '../../context/AuthContext';

const adminNavigation = [
    { name: 'Dashboard', href: '/', icon: LayoutDashboard },
    { name: 'Users', href: '/users', icon: Users },
    { name: 'Companies', href: '/companies', icon: Building2 },
    { name: 'Labours', href: '/labours', icon: UserSquare2 },
    { name: 'Roles', href: '/roles', icon: Shield },
    { name: 'Subscription Plans', href: '/subscription-plans', icon: CreditCard },
    { name: 'Audit Logs', href: '/audit-logs', icon: FileText },
    { name: 'Payment Credentials', href: '/payment-credentials', icon: CreditCard },
    { name: 'Settings', href: '/settings', icon: Settings },
];

const companyNavigation = [
    { name: 'Dashboard', href: '/company', icon: LayoutDashboard },
    { name: 'Profile', href: '/company/profile', icon: Building2 },
    { name: 'Labours', href: '/company/labours', icon: UserSquare2 },
    { name: 'Attendance', href: '/company/attendance', icon: CalendarCheck2 },
    { name: 'Salaries', href: '/company/salaries', icon: Wallet },
    { name: 'Invoices', href: '/company/invoices', icon: ReceiptText },
    { name: 'Leave Requests', href: '/company/leave-requests', icon: FileText },
    { name: 'Labour Advances', href: '/company/labour-advances', icon: Wallet },
    { name: 'Documents', href: '/company/documents', icon: ClipboardList },
    { name: 'Payment Credentials', href: '/company/payment-credentials', icon: CreditCard },
    { name: 'Subscription', href: '/company/subscription', icon: CreditCard },
    { name: 'Notifications', href: '/company/notifications', icon: Bell },
];

const Sidebar = ({ isOpen, onClose }) => {
    const { isSuperAdmin, isCompany } = useAuth();
    const navigation = isSuperAdmin ? adminNavigation : isCompany ? companyNavigation : [];

    return (
        <>
            {isOpen && <div className="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden" onClick={onClose} />}

            <aside
                className={`
                    fixed top-0 left-0 z-50 h-full w-64 bg-white/85 backdrop-blur-md border-r border-slate-200/80 flex flex-col
                    transform transition-transform duration-300 ease-in-out
                    ${isOpen ? 'translate-x-0' : '-translate-x-full'}
                    lg:translate-x-0
                `}
            >
                <div className="flex items-center justify-between h-16 px-6 border-b border-slate-200/80">
                    <div className="flex items-center gap-3">
                        <div className="w-9 h-9 bg-gradient-to-br from-primary-600 to-cyan-500 rounded-xl flex items-center justify-center shadow-sm">
                            <ClipboardList className="w-5 h-5 text-white" />
                        </div>
                        <span className="text-lg font-semibold text-gray-900">LabourMS</span>
                    </div>
                    <button onClick={onClose} className="lg:hidden p-2 rounded-lg hover:bg-gray-100">
                        <X className="w-5 h-5 text-gray-500" />
                    </button>
                </div>

                <nav className="flex-1 p-4 space-y-1.5 overflow-y-auto no-scrollbar">
                    {navigation.map((item) => (
                        <NavLink key={item.name} to={item.href} end onClick={() => onClose()} className={({ isActive }) => `sidebar-link ${isActive ? 'active' : ''}`}>
                            <item.icon className="w-5 h-5" />
                            <span>{item.name}</span>
                        </NavLink>
                    ))}
                </nav>

                <div className="p-4 border-t border-slate-200/80 mt-auto">
                    <div className="p-4 bg-gradient-to-r from-primary-50 to-cyan-50 rounded-xl border border-primary-100/70">
                        <p className="text-sm font-semibold text-primary-900">{isSuperAdmin ? 'Super Admin' : isCompany ? 'Company Admin' : 'User'}</p>
                        <p className="text-xs text-primary-700 mt-1">{isSuperAdmin ? 'Full System Access' : 'Company Scope Access'}</p>
                    </div>
                </div>
            </aside>
        </>
    );
};

export default Sidebar;
