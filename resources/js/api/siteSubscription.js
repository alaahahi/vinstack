import api from './client';

export async function getSiteSubscription() {
    const { data } = await api.get('/admin/site-subscription');

    return data.data;
}

export async function updateSiteSubscription(payload) {
    const { data } = await api.put('/admin/site-subscription', payload);

    return data;
}
