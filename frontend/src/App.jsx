import { useEffect, useState } from 'react';
import { BrowserRouter as Router, Routes, Route, Navigate, useNavigate } from 'react-router-dom';
import { AuthProvider, useAuth } from './context/AuthContext';
import { ToastProvider, useToast } from './context/ToastContext';
import axios from 'axios';
import Layout from './components/layout/Layout';

import Dashboard from './pages/Dashboard';
import Users from './pages/Users';
import Companies from './pages/Companies';
import CompanyDetails from './pages/CompanyDetails';
import Labours from './pages/Labours';
import LabourDetails from './pages/LabourDetails';
import Roles from './pages/Roles';
import SubscriptionPlans from './pages/SubscriptionPlans';
import AuditLogs from './pages/AuditLogs';
import PaymentCredentials from './pages/PaymentCredentials';
import Settings from './pages/Settings';

import CompanyDashboard from './pages/company/CompanyDashboard';
import CompanyProfile from './pages/company/CompanyProfile';
import CompanyLabours from './pages/company/CompanyLabours';
import CompanyLabourDetails from './pages/company/CompanyLabourDetails';
import CompanyAttendance from './pages/company/CompanyAttendance';
import CompanySalaries from './pages/company/CompanySalaries';
import CompanyLeaveRequests from './pages/company/CompanyLeaveRequests';
import CompanyLabourAdvances from './pages/company/CompanyLabourAdvances';
import CompanyDocuments from './pages/company/CompanyDocuments';
import CompanySubscription from './pages/company/CompanySubscription';
import CompanyNotifications from './pages/company/CompanyNotifications';
import CompanyPaymentCredentials from './pages/company/CompanyPaymentCredentials';
import CompanyInvoices from './pages/company/CompanyInvoices';

const getRoleBasedHome = (user) => {
    if (!user) return '/login';

    const roles = user.roles?.map((r) => r.name) || [];
    if (user.role === 'super_admin' || roles.includes('super_admin')) return '/';
    if (user.role === 'company' || roles.includes('company')) return '/company';
    return '/login';
};

const Login = () => {
    const { login, isAuthenticated, user } = useAuth();
    const navigate = useNavigate();
    const [email, setEmail] = useState('admin@labourmanagement.com');
    const [password, setPassword] = useState('admin123');
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');

    if (isAuthenticated) {
        return <Navigate to={getRoleBasedHome(user)} replace />;
    }

    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoading(true);
        setError('');
        try {
            const result = await login(email, password);
            const userData = result.user || result.data;
            navigate(getRoleBasedHome(userData));
        } catch (err) {
            setError(err.message || 'Login failed');
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="min-h-screen bg-gray-50 flex items-center justify-center p-4">
            <div className="w-full max-w-md">
                <div className="bg-white rounded-2xl shadow-xl p-8">
                    <div className="text-center mb-8">
                        <div className="w-16 h-16 bg-primary-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <svg className="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <h1 className="text-2xl font-bold text-gray-900">Labour Management</h1>
                        <p className="text-gray-500 mt-1">Super Admin / Company Panel</p>
                    </div>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        {error && <div className="p-3 bg-red-50 text-red-800 rounded-lg text-sm">{error}</div>}
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" value={email} onChange={(e) => setEmail(e.target.value)} className="input" required />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Password</label>
                            <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} className="input" required />
                        </div>
                        <button type="submit" disabled={loading} className="w-full btn btn-primary py-3 flex items-center justify-center gap-2">
                            {loading ? 'Signing in...' : 'Sign In'}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    );
};

const ProtectedRoute = ({ children, allowedRoles = [] }) => {
    const { isAuthenticated, loading, user } = useAuth();

    if (loading) {
        return (
            <div className="min-h-screen flex items-center justify-center">
                <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600"></div>
            </div>
        );
    }

    if (!isAuthenticated) {
        return <Navigate to="/login" replace />;
    }

    if (allowedRoles.length > 0) {
        const roleNames = user?.roles?.map((r) => r.name) || [];
        const userRole = user?.role;
        const hasAccess = allowedRoles.includes(userRole) || allowedRoles.some((role) => roleNames.includes(role));
        if (!hasAccess) {
            return <Navigate to={getRoleBasedHome(user)} replace />;
        }
    }

    return children;
};

const AdminPage = ({ children }) => (
    <ProtectedRoute allowedRoles={['super_admin']}>
        <Layout>{children}</Layout>
    </ProtectedRoute>
);

const CompanyPage = ({ children }) => (
    <ProtectedRoute allowedRoles={['company']}>
        <Layout>{children}</Layout>
    </ProtectedRoute>
);

const HomeRedirect = () => {
    const { user, isAuthenticated } = useAuth();
    if (!isAuthenticated) return <Navigate to="/login" replace />;
    return <Navigate to={getRoleBasedHome(user)} replace />;
};

const AppContent = () => {
    return (
        <Routes>
            <Route path="/login" element={<Login />} />

            <Route path="/" element={<AdminPage><Dashboard /></AdminPage>} />
            <Route path="/users" element={<AdminPage><Users /></AdminPage>} />
            <Route path="/companies" element={<AdminPage><Companies /></AdminPage>} />
            <Route path="/companies/:id" element={<AdminPage><CompanyDetails /></AdminPage>} />
            <Route path="/labours" element={<AdminPage><Labours /></AdminPage>} />
            <Route path="/labours/:id" element={<AdminPage><LabourDetails /></AdminPage>} />
            <Route path="/roles" element={<AdminPage><Roles /></AdminPage>} />
            <Route path="/subscription-plans" element={<AdminPage><SubscriptionPlans /></AdminPage>} />
            <Route path="/audit-logs" element={<AdminPage><AuditLogs /></AdminPage>} />
            <Route path="/payment-credentials" element={<AdminPage><PaymentCredentials /></AdminPage>} />
            <Route path="/settings" element={<AdminPage><Settings /></AdminPage>} />

            <Route path="/company" element={<CompanyPage><CompanyDashboard /></CompanyPage>} />
            <Route path="/company/profile" element={<CompanyPage><CompanyProfile /></CompanyPage>} />
            <Route path="/company/labours" element={<CompanyPage><CompanyLabours /></CompanyPage>} />
            <Route path="/company/labours/:id" element={<CompanyPage><CompanyLabourDetails /></CompanyPage>} />
            <Route path="/company/attendance" element={<CompanyPage><CompanyAttendance /></CompanyPage>} />
            <Route path="/company/salaries" element={<CompanyPage><CompanySalaries /></CompanyPage>} />
            <Route path="/company/invoices" element={<CompanyPage><CompanyInvoices /></CompanyPage>} />
            <Route path="/company/leave-requests" element={<CompanyPage><CompanyLeaveRequests /></CompanyPage>} />
            <Route path="/company/labour-advances" element={<CompanyPage><CompanyLabourAdvances /></CompanyPage>} />
            <Route path="/company/documents" element={<CompanyPage><CompanyDocuments /></CompanyPage>} />
            <Route path="/company/payment-credentials" element={<CompanyPage><CompanyPaymentCredentials /></CompanyPage>} />
            <Route path="/company/subscription" element={<CompanyPage><CompanySubscription /></CompanyPage>} />
            <Route path="/company/notifications" element={<CompanyPage><CompanyNotifications /></CompanyPage>} />

            <Route path="*" element={<HomeRedirect />} />
        </Routes>
    );
};

const AxiosInterceptor = () => {
    const { error: showError } = useToast();

    useEffect(() => {
        const interceptor = axios.interceptors.response.use(
            (response) => response,
            (error) => {
                if (error.response) {
                    const { status, data } = error.response;
                    if (status === 422) {
                        const errors = data.errors;
                        if (errors) {
                            const firstError = Object.values(errors)[0];
                            showError(Array.isArray(firstError) ? firstError[0] : firstError);
                        } else if (data.message) {
                            showError(data.message);
                        }
                    } else if (status === 401) {
                        showError('Unauthorized. Please login again.');
                    } else if (status === 403) {
                        showError('You do not have permission.');
                    } else if (status === 404) {
                        showError('Resource not found.');
                    } else if (status >= 500) {
                        showError('Server error. Please try again.');
                    } else if (data.message) {
                        showError(data.message);
                    }
                } else if (error.request) {
                    showError('Network error.');
                } else {
                    showError(error.message || 'An error occurred.');
                }

                return Promise.reject(error);
            }
        );

        return () => {
            axios.interceptors.response.eject(interceptor);
        };
    }, [showError]);

    return null;
};

const App = () => {
    return (
        <Router>
            <ToastProvider>
                <AxiosInterceptor />
                <AuthProvider>
                    <AppContent />
                </AuthProvider>
            </ToastProvider>
        </Router>
    );
};

export default App;
