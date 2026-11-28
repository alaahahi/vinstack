<template>
    <div class="vehicles-page">
        <DealerDashboardCards />

        <div class="toolbar">
            <div class="toolbar__heading">
                <h2 class="section-title">{{ t('vehicles.listTitle') }}</h2>
                <span class="result-count">{{ total }}</span>
            </div>
            <div class="toolbar__actions">
                <IconField class="search-field">
                    <InputIcon class="pi pi-search" />
                    <InputText v-model="search" :placeholder="t('vehicles.searchPlaceholder')" @keyup.enter="load" />
                </IconField>
                <Button icon="pi pi-refresh" :label="t('actions.refresh')" outlined :loading="loading" @click="load" />
            </div>
        </div>

        <VehicleListPanel
            :vehicles="vehicles"
            :loading="loading"
            :total="total"
            :page="page"
            :per-page="perPage"
            mode="dealer"
            :tracking-available="trackingAvailable"
            :empty-hint="t('vehicles.emptyDealerHint')"
            :empty-action-label="t('actions.refreshList')"
            @open-chat="openChat"
            @open-detail="openDetail"
            @page="onPage"
            @empty-action="load"
        />

        <VehicleDetailDrawer
            v-model:visible="detailVisible"
            :vehicle-id="detailVehicleId"
            mode="dealer"
        />

        <VehicleChatDialog
            v-model:visible="chatVisible"
            :vehicle="chatVehicle"
            mode="dealer"
            @read="onChatRead"
            @sent="load"
        />
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useToast } from 'primevue/usetoast';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Button from 'primevue/button';
import DealerDashboardCards from '../../components/DealerDashboardCards.vue';
import VehicleListPanel from '../../components/VehicleListPanel.vue';
import VehicleDetailDrawer from '../../components/VehicleDetailDrawer.vue';
import VehicleChatDialog from '../../components/VehicleChatDialog.vue';
import api from '../../api/client';

const { t } = useI18n();
const toast = useToast();
const vehicles = ref([]);
const loading = ref(false);
const search = ref('');
const page = ref(1);
const perPage = ref(15);
const total = ref(0);
const trackingAvailable = ref(false);

const chatVisible = ref(false);
const chatVehicle = ref(null);
const detailVisible = ref(false);
const detailVehicleId = ref(null);

async function load() {
    loading.value = true;

    try {
        const { data } = await api.get('/dealer/vehicles', {
            params: {
                page: page.value,
                per_page: perPage.value,
                search: search.value || undefined,
            },
        });
        vehicles.value = data.data;
        total.value = data.total;
        trackingAvailable.value = Boolean(data.tracking_available);
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: t('common.error'),
            detail: e.response?.data?.message || t('vehicles.loadFailed'),
            life: 4000,
        });
    } finally {
        loading.value = false;
    }
}

function onPage(event) {
    page.value = event.page + 1;
    perPage.value = event.rows;
    load();
}

function openChat(vehicle) {
    chatVehicle.value = vehicle;
    chatVisible.value = true;
}

function onChatRead(vehicle) {
    const row = vehicles.value.find((item) => item.id === vehicle.id);

    if (row) {
        row.unread_messages_count = 0;
    }
}

function openDetail(vehicle) {
    detailVehicleId.value = vehicle.id;
    detailVisible.value = true;
}

onMounted(load);
</script>

<style scoped>
.vehicles-page {
    min-width: 0;
}

.toolbar {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    align-items: center;
    margin-bottom: 0.85rem;
    padding: 0.9rem 1rem;
    border: 1px solid var(--vs-border);
    border-radius: 16px;
    background: var(--vs-surface);
    box-shadow: var(--admin-shadow);
}

.toolbar__heading,
.toolbar__actions {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.toolbar__actions {
    flex: 1;
    justify-content: flex-end;
}

.section-title {
    margin: 0;
    min-width: max-content;
    font-size: 1.1rem;
    font-weight: 600;
}

.result-count {
    min-width: 1.75rem;
    height: 1.75rem;
    display: inline-grid;
    place-items: center;
    padding-inline: 0.45rem;
    border-radius: 999px;
    color: var(--admin-accent);
    background: color-mix(in srgb, var(--admin-accent) 10%, transparent);
    font-size: 0.75rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

.search-field {
    flex: 1;
    min-width: min(100%, 220px);
    max-width: 360px;
}

.search-field :deep(.p-inputtext) { width: 100%; }

@media (max-width: 680px) {
    .toolbar {
        align-items: stretch;
        flex-direction: column;
    }

    .toolbar__actions { width: 100%; }
    .search-field { max-width: none; }
    .toolbar__actions :deep(.p-button-label) { display: none; }
    .toolbar__actions :deep(.p-button) { width: 2.75rem; flex: 0 0 2.75rem; }
}
</style>
