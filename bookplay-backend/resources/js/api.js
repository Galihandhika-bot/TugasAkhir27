import axios from 'axios';

const API_BASE_URL = '/api/v1';

const api = axios.create({
    baseURL: API_BASE_URL,
    headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

api.interceptors.request.use((config) => {
    const token = localStorage.getItem('sanctum_token')
        || document.querySelector('meta[name="sanctum-token"]')?.getAttribute('content');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

export const adminApi = {
    rooms: () => api.get('/admin/rooms'),
    storeRoom: (data) => api.post('/admin/rooms', data),
    updateRoom: (id, data) => api.put(`/admin/rooms/${id}`, data),
    deleteRoom: (id) => api.delete(`/admin/rooms/${id}`),

    fnbCategories: () => api.get('/admin/fnb/categories'),
    storeFnbCategory: (data) => api.post('/admin/fnb/categories', data),

    fnbItems: () => api.get('/admin/fnb/items'),
    storeFnbItem: (data) => api.post('/admin/fnb/items', data),
    updateFnbItem: (id, data) => api.put(`/admin/fnb/items/${id}`, data),

    bundles: () => api.get('/admin/bundles'),
    storeBundle: (data) => api.post('/admin/bundles', data),

    operatingHours: () => api.get('/admin/operating-hours'),
    updateOperatingHour: (id, data) => api.put(`/admin/operating-hours/${id}`, data),

    bookings: () => api.get('/admin/bookings'),
    users: () => api.get('/admin/users'),
};

export default api;
