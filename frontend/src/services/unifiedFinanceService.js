import api from './api';

export async function getUnifiedFinance() {
    const response = await api.get('/admin/unified-finance');
    return response.data.data;
}