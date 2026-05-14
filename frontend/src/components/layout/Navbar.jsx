import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { Bell, Menu, ChevronDown, LogOut, User, Settings } from 'lucide-react';

const Navbar = ({ onMenuClick }) => {
    const { user, logout, isSuperAdmin, isCompany } = useAuth();
    const [showProfileDropdown, setShowProfileDropdown] = useState(false);
    const [showNotifications, setShowNotifications] = useState(false);

    const handleLogout = async () => {
        await logout();
    };

    const panelTitle = isSuperAdmin ? 'Super Admin Panel' : isCompany ? 'Company Panel' : 'Labour Panel';
    const panelSubTitle = isSuperAdmin ? 'Labour Management System' : 'Workforce Operations';
    const notificationLink = isSuperAdmin ? '/audit-logs' : '/company/notifications';

    return (
        <header className="h-full">
            <div className="flex items-center justify-between h-full px-4 lg:px-6">
                <div className="flex items-center gap-4">
                    <button onClick={onMenuClick} className="lg:hidden p-2 rounded-xl hover:bg-slate-100">
                        <Menu className="w-5 h-5 text-slate-600" />
                    </button>
                    <div className="hidden lg:block">
                        <h1 className="text-lg font-semibold text-slate-900">{panelTitle}</h1>
                        <p className="text-sm text-slate-500">{panelSubTitle}</p>
                    </div>
                </div>

                <div className="flex items-center gap-2">
                    <div className="relative">
                        <button onClick={() => setShowNotifications(!showNotifications)} className="relative p-2.5 rounded-xl hover:bg-slate-100 transition-colors">
                            <Bell className="w-5 h-5 text-slate-600" />
                            <span className="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full" />
                        </button>

                        {showNotifications && (
                            <div className="absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-lg border border-slate-200 py-2">
                                <div className="px-4 py-2 border-b border-slate-100">
                                    <h3 className="font-semibold text-slate-900">Notifications</h3>
                                </div>
                                <div className="max-h-64 overflow-y-auto">
                                    <div className="px-4 py-3 hover:bg-slate-50">
                                        <p className="text-sm text-slate-900">Check latest alerts from notifications page</p>
                                        <p className="text-xs text-slate-500 mt-1">Open notifications to view all items</p>
                                    </div>
                                </div>
                                <div className="px-4 py-2 border-t border-slate-100">
                                    <Link to={notificationLink} className="text-sm text-primary-600 hover:text-primary-700">
                                        View notifications
                                    </Link>
                                </div>
                            </div>
                        )}
                    </div>

                    <div className="relative">
                        <button onClick={() => setShowProfileDropdown(!showProfileDropdown)} className="flex items-center gap-2 p-2 rounded-xl hover:bg-slate-100 transition-colors">
                            <div className="w-8 h-8 bg-primary-100 rounded-xl flex items-center justify-center">
                                <User className="w-4 h-4 text-primary-600" />
                            </div>
                            <div className="hidden md:block text-left">
                                <p className="text-sm font-semibold text-slate-900">{user?.name || 'Admin'}</p>
                                <p className="text-xs text-slate-500">{user?.email || 'admin@example.com'}</p>
                            </div>
                            <ChevronDown className="w-4 h-4 text-slate-500 hidden md:block" />
                        </button>

                        {showProfileDropdown && (
                            <div className="absolute right-0 mt-2 w-52 bg-white rounded-2xl shadow-lg border border-slate-200 py-1">
                                <div className="px-4 py-2 border-b border-slate-100">
                                    <p className="text-sm font-semibold text-slate-900">{user?.name}</p>
                                    <p className="text-xs text-slate-500">{user?.email}</p>
                                </div>
                                <Link to={isCompany ? '/company/profile' : '/'} className="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50" onClick={() => setShowProfileDropdown(false)}>
                                    <User className="w-4 h-4" />
                                    Profile
                                </Link>
                                <Link to={isCompany ? '/company/profile' : '/settings'} className="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50" onClick={() => setShowProfileDropdown(false)}>
                                    <Settings className="w-4 h-4" />
                                    Settings
                                </Link>
                                <button onClick={handleLogout} className="flex items-center gap-2 w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                    <LogOut className="w-4 h-4" />
                                    Logout
                                </button>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </header>
    );
};

export default Navbar;
