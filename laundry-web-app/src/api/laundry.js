import { apiClient } from './client';

export const laundryApi = {
  getApiIndex: () => apiClient.get('/'),
  getAdminDashboard: () => apiClient.get('/admin/dashboard'),
  getAdminOrders: (params = {}) => {
    const search = new URLSearchParams(params).toString();
    return apiClient.get(`/admin/orders${search ? `?${search}` : ''}`);
  },
  getPricingQueue: () =>
    apiClient.get('/admin/orders?status=collected&per_page=100'),
  getCustomerDashboard: () => apiClient.get('/customer/orders'),
  getDriverDashboard: () => apiClient.get('/driver/jobs'),
  getPublicContent: () => apiClient.get('/'),
};
