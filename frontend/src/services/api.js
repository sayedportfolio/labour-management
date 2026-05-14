import axios from 'axios';

const API_BASE_URL = import.meta.env.VITE_API_URL || '/api';

const api = axios.create({
    baseURL: API_BASE_URL,
    headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
    },
});

api.interceptors.request.use(
    (config) => {
        const token = localStorage.getItem('token');
        if (token) {
            config.headers.Authorization = `Bearer ${token}`;
        }
        return config;
    },
    (error) => Promise.reject(error)
);

api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            window.location.href = '/login';
        }
        return Promise.reject(error);
    }
);

export const authAPI = {
    login: (credentials) => api.post('/login', credentials),
    register: (data) => api.post('/register', data),
    logout: () => api.post('/logout'),
    profile: () => api.get('/profile'),
    refreshToken: () => api.post('/refresh-token'),
};

export const usersAPI = {
    list: (params) => api.get('/v1/admin/users', { params }),
    show: (id) => api.get(`/v1/admin/users/${id}`),
    update: (id, data) => api.put(`/v1/admin/users/${id}`, data),
    suspend: (id) => api.post(`/v1/admin/users/${id}/suspend`),
};

export const companiesAPI = {
    list: (params) => api.get('/v1/admin/companies', { params }),
    show: (id) => api.get(`/v1/admin/companies/${id}`),
    update: (id, data) => api.put(`/v1/admin/companies/${id}`, data),
    getDetails: (id) => api.get(`/v1/admin/companies/${id}/details`),
    downloadDocument: (id) => api.get(`/v1/admin/download-company-document/${id}`, { responseType: 'blob' }),
    suspend: (id) => api.post(`/v1/admin/companies/${id}/suspend`),
    activate: (id) => api.post(`/v1/admin/companies/${id}/activate`),
};

export const laboursAPI = {
    list: (params) => api.get('/v1/admin/labours', { params }),
    show: (id) => api.get(`/v1/admin/labours/${id}`),
    suspend: (id) => api.post(`/v1/admin/labours/${id}/suspend`),
    activate: (id) => api.post(`/v1/admin/labours/${id}/activate`),
};

export const rolesAPI = {
    list: (params) => api.get('/v1/admin/roles', { params }),
    create: (data) => api.post('/v1/admin/roles', data),
    show: (id) => api.get(`/v1/admin/roles/${id}`),
    update: (id, data) => api.put(`/v1/admin/roles/${id}`, data),
    delete: (id) => api.delete(`/v1/admin/roles/${id}`),
};

export const settingsAPI = {
    list: (params) => api.get('/v1/admin/settings', { params }),
    update: (id, data) => api.put(`/v1/admin/settings/${id}`, data),
};

export const subscriptionPlansAPI = {
    list: (params) => api.get('/v1/admin/subscription-plans', { params }),
    create: (data) => api.post('/v1/admin/subscription-plans', data),
    show: (id) => api.get(`/v1/admin/subscription-plans/${id}`),
    update: (id, data) => api.put(`/v1/admin/subscription-plans/${id}`, data),
    delete: (id) => api.delete(`/v1/admin/subscription-plans/${id}`),
    activeList: () => api.get('/v1/admin/subscription-plans/active/list'),
    stats: () => api.get('/v1/admin/subscription-plans-stats'),
};

export const auditLogsAPI = {
    list: (params) => api.get('/v1/admin/audit-logs', { params }),
    show: (id) => api.get(`/v1/admin/audit-logs/${id}`),
};

export const paymentCredentialsAPI = {
    list: (params) => api.get('/v1/admin/payment-credentials', { params }),
    create: (data) => api.post('/v1/admin/payment-credentials', data),
    show: (id) => api.get(`/v1/admin/payment-credentials/${id}`),
    update: (id, data) => api.put(`/v1/admin/payment-credentials/${id}`, data),
    delete: (id) => api.delete(`/v1/admin/payment-credentials/${id}`),
};

export const notificationsAPI = {
    list: (params) => api.get('/v1/general/notifications', { params }),
    unreadCount: () => api.get('/v1/notifications/unread-count'),
    markAsRead: (id) => api.post(`/v1/notifications/${id}/mark-read`),
    markAllAsRead: () => api.post('/v1/notifications/mark-all-read'),
};

export const companyProfileAPI = {
    get: () => api.get('/v1/company/profile'),
    update: (data) => api.put('/v1/company/profile', data),
};

export const companyLaboursAPI = {
    list: (params) => api.get('/v1/company/labours', { params }),
    create: (data) => api.post('/v1/company/labours', data),
    show: (id) => api.get(`/v1/company/labours/${id}`),
    update: (id, data) => api.put(`/v1/company/labours/${id}`, data),
    delete: (id) => api.delete(`/v1/company/labours/${id}`),
    profile: (id) => api.get(`/v1/company/labours/${id}/profile`),
    attendance: (labourId, params) => api.get(`/v1/company/labours/${labourId}/attendance`, { params }),
    salaries: (labourId, params) => api.get(`/v1/company/labours/${labourId}/salaries`, { params }),
    advanceBalances: (labourId, params) => api.get(`/v1/company/labours/${labourId}/advance-balances`, { params }),
    generateReport: (labourId, data) =>
        api.post(`/v1/company/labours/${labourId}/generate-report`, data, { responseType: 'blob' }),
};

export const companyAttendanceAPI = {
    list: (params) => api.get('/v1/company/attendance', { params }),
    mark: (labourId, data) => api.post(`/v1/company/labours/${labourId}/mark-attendance`, data),
    bulkMark: (data) => api.post('/v1/company/attendance/bulk-mark', data),
    summary: (params) => api.get('/v1/company/attendance/summary', { params }),
    monthlySummary: (params) => api.get('/v1/company/attendance/monthly-summary', { params }),
};

export const companySalaryAPI = {
    list: (params) => api.get('/v1/company/salaries', { params }),
    processBulk: (data) => api.post('/v1/company/salaries/bulk-process', data),
    processIndividual: (labourId, data) => api.post(`/v1/company/labours/${labourId}/process-salary`, data),
    downloadSlip: (id) => api.get(`/v1/company/salaries/${id}/download-slip`, { responseType: 'blob' }),
    downloadMasterSlip: (params) => api.get('/v1/company/salaries/download-master-slip', { params, responseType: 'blob' }),
};

export const companyLeaveAPI = {
    list: (params) => api.get('/v1/company/leave-requests', { params }),
    create: (data) => api.post('/v1/company/leave-requests', data),
    pending: () => api.get('/v1/company/leave-requests/pending'),
    stats: (params) => api.get('/v1/company/leave-requests/statistics', { params }),
    approve: (id, data) => api.post(`/v1/company/leave-requests/${id}/approve`, data),
    reject: (id, data) => api.post(`/v1/company/leave-requests/${id}/reject`, data),
};

export const companyAdvanceAPI = {
    list: (params) => api.get('/v1/company/labour-advances', { params }),
    create: (data) => api.post('/v1/company/labour-advances', data),
    update: (id, data) => api.put(`/v1/company/labour-advances/${id}`, data),
    delete: (id) => api.delete(`/v1/company/labour-advances/${id}`),
    pending: () => api.get('/v1/company/labour-advances/pending'),
    stats: () => api.get('/v1/company/labour-advances/statistics'),
    approve: (id, data) => api.post(`/v1/company/labour-advances/${id}/approve`, data),
    reject: (id, data) => api.post(`/v1/company/labour-advances/${id}/reject`, data),
};

export const companyOvertimeAPI = {
    list: (params) => api.get('/v1/company/labour-overtime', { params }),
    create: (data) => api.post('/v1/company/labour-overtime', data),
    update: (id, data) => api.put(`/v1/company/labour-overtime/${id}`, data),
    delete: (id) => api.delete(`/v1/company/labour-overtime/${id}`),
};

export const companyDocumentsAPI = {
    list: (params) => api.get('/v1/company/documents', { params }),
    create: (formData) =>
        api.post('/v1/company/documents', formData, {
            headers: {
                'Content-Type': 'multipart/form-data',
            },
        }),
    delete: (id) => api.delete(`/v1/company/documents/${id}`),
    download: (id) => api.get(`/v1/company/documents/${id}/download`, { responseType: 'blob' }),
};

export const companySubscriptionAPI = {
    current: () => api.get('/v1/company/company-subscriptions/current'),
    usage: () => api.get('/v1/company/company-subscriptions/usage'),
    checkFeature: (feature) => api.post('/v1/company/company-subscriptions/check-feature', { feature }),
    canAddLabour: () => api.get('/v1/company/company-subscriptions/can-add-labour'),
    subscribe: (data) => api.post('/v1/company/company-subscriptions/subscribe', data),
    renew: () => api.post('/v1/company/company-subscriptions/renew'),
    cancel: (data) => api.post('/v1/company/company-subscriptions/cancel', data),
    changePlan: (data) => api.post('/v1/company/company-subscriptions/change-plan', data),
    plans: () => api.get('/v1/company/subscription-plans/active/list'),
};

export const companyNotificationsAPI = {
    list: (params) => api.get('/v1/general/notifications', { params }),
    unreadCount: () => api.get('/v1/notifications/unread-count'),
    markAsRead: (id) => api.post(`/v1/notifications/${id}/mark-read`),
    markAllAsRead: () => api.post('/v1/notifications/mark-all-read'),
};

export const companyPaymentCredentialsAPI = {
    list: (params) => api.get('/v1/company/payment-credentials', { params }),
    create: (data) => api.post('/v1/company/payment-credentials', data),
    update: (id, data) => api.put(`/v1/company/payment-credentials/${id}`, data),
    delete: (id) => api.delete(`/v1/company/payment-credentials/${id}`),
};

export const companyInvoicesAPI = {
    list: (params) => api.get('/v1/company/invoices', { params }),
    create: (data) => api.post('/v1/company/invoices', data),
    markSent: (id) => api.post(`/v1/company/invoices/${id}/mark-sent`),
    markPaid: (id) => api.post(`/v1/company/invoices/${id}/mark-paid`),
    stats: () => api.get('/v1/company/invoices-stats'),
    createSalaryInvoice: (data) => api.post('/v1/company/invoices/create-salary-invoice', data),
};

export default api;
