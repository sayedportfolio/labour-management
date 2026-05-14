import { createContext, useContext, useState, useEffect } from 'react';
import { authAPI } from '../services/api';

const AuthContext = createContext(null);

export const useAuth = () => {
    const context = useContext(AuthContext);
    if (!context) {
        throw new Error('useAuth must be used within an AuthProvider');
    }
    return context;
};

export const AuthProvider = ({ children }) => {
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        const token = localStorage.getItem('token');
        const storedUser = localStorage.getItem('user');

        if (token && storedUser && storedUser !== 'undefined') {
            try {
                const parsedUser = JSON.parse(storedUser);
                if (parsedUser && parsedUser.id) {
                    setUser(parsedUser);
                }
            } catch (e) {
                localStorage.removeItem('token');
                localStorage.removeItem('user');
            }
        }
        setLoading(false);
    }, []);

    const login = async (email, password) => {
        const response = await authAPI.login({ email, password });
        if (response.data.success) {
            const userData = response.data.user || response.data.data;
            localStorage.setItem('token', response.data.token);
            localStorage.setItem('user', JSON.stringify(userData));
            setUser(userData);
            return response.data;
        }
        throw new Error(response.data.message || 'Login failed');
    };

    const logout = async () => {
        try {
            await authAPI.logout();
        } catch (error) {
            console.error('Logout error:', error);
        } finally {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            setUser(null);
        }
    };

    const hasRole = (role) => {
        if (!user) return false;
        return user.role === role || user.roles?.some((r) => r.name === role);
    };

    const value = {
        user,
        loading,
        login,
        logout,
        hasRole,
        isAuthenticated: !!user,
        isSuperAdmin: hasRole('super_admin'),
        isCompany: hasRole('company'),
        isLabour: hasRole('labour'),
    };

    return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
};
