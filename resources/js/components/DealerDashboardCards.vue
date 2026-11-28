<template>
    <section class="dealer-dashboard">
        <div class="welcome-card">
            <div class="welcome-copy">
                <p class="welcome-label">{{ t('dealerDashboard.welcome') }}</p>
                <h2 class="welcome-title">{{ companyName }}</h2>
                <p v-if="auth.user?.name" class="welcome-sub">{{ auth.user.name }}</p>
            </div>
            <span class="welcome-icon"><i class="pi pi-building" aria-hidden="true" /></span>
        </div>

        <div class="stats-grid">
            <RouterLink :to="{ name: 'dealer.vehicles' }" class="stat-card">
                <span class="stat-value">{{ stats.vehicles_count ?? '—' }}</span>
                <span class="stat-label">{{ t('dealerDashboard.myVehicles') }}</span>
                <i class="pi pi-car stat-icon" />
            </RouterLink>
            <RouterLink :to="{ name: 'dealer.containers' }" class="stat-card stat-card--containers">
                <span class="stat-value">{{ stats.containers_count ?? '—' }}</span>
                <span class="stat-label">{{ t('dealerDashboard.activeContainers') }}</span>
                <i class="pi pi-box stat-icon" />
            </RouterLink>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { RouterLink } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import api from '../api/client';

const { t } = useI18n();
const auth = useAuthStore();
const stats = ref({ vehicles_count: null, containers_count: null });

const companyName = computed(
    () => auth.user?.dealer?.company_name || t('dealerDashboard.portalFallback'),
);

onMounted(async () => {
    try {
        const { data } = await api.get('/dealer/stats');
        stats.value = data;
    } catch {
        stats.value = { vehicles_count: 0, containers_count: 0 };
    }
});
</script>

<style scoped>
.dealer-dashboard {
    display: grid;
    grid-template-columns: minmax(18rem, 1.4fr) minmax(18rem, 1fr);
    gap: 0.85rem;
    margin-bottom: 1.5rem;
}

.welcome-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    min-height: 8.5rem;
    padding: 1.35rem 1.5rem;
    background: var(--vs-surface);
    color: var(--vs-text);
    border: 2px solid var(--verpex-cyan);
    border-radius: 18px;
    overflow: hidden;
    box-shadow: var(--admin-shadow);
}

.welcome-label {
    margin: 0 0 0.2rem;
    font-size: 0.78rem;
    color: var(--verpex-cyan-dark);
}

.welcome-title {
    margin: 0;
    font-size: 1.35rem;
    font-weight: 700;
}

.welcome-sub {
    margin: 0.35rem 0 0;
    font-size: 0.82rem;
    color: var(--vs-text-muted);
}

.welcome-icon {
    width: 3.25rem;
    height: 3.25rem;
    display: grid;
    place-items: center;
    flex: 0 0 auto;
    border: 1px solid rgb(18 181 214 / 24%);
    border-radius: 15px;
    background: rgb(18 181 214 / 10%);
    color: var(--verpex-cyan-dark);
    font-size: 1.35rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.85rem;
}

.stat-card {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    min-height: 8.5rem;
    justify-content: center;
    padding: 1.15rem;
    background: var(--vs-surface);
    border: 1px solid var(--vs-border);
    border-radius: 18px;
    text-decoration: none;
    color: inherit;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
    box-shadow: var(--admin-shadow);
}

.stat-card:hover {
    border-color: color-mix(in srgb, var(--admin-accent) 35%, var(--vs-border));
    box-shadow: 0 10px 24px rgb(15 23 42 / 8%);
    transform: translateY(-2px);
}

.stat-value {
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--vs-text);
    font-variant-numeric: tabular-nums;
}

.stat-label {
    font-size: 0.82rem;
    color: var(--vs-text-muted);
}

.stat-icon {
    position: absolute;
    top: 1rem;
    inset-inline-end: 1rem;
    font-size: 1.25rem;
    color: var(--admin-accent);
    opacity: 0.65;
}

.stat-card--containers .stat-value {
    color: #0f766e;
}

@media (max-width: 1100px) {
    .dealer-dashboard { grid-template-columns: 1fr; }
}

@media (max-width: 560px) {
    .stats-grid {
        gap: 0.65rem;
    }

    .welcome-card,
    .stat-card {
        min-height: 7.25rem;
    }

    .welcome-card { padding: 1.15rem; }
    .welcome-title { font-size: 1.15rem; }
    .stat-value { font-size: 1.35rem; }
    .stat-card { padding: 0.9rem; }
    .stat-icon { top: 0.85rem; inset-inline-end: 0.85rem; }

    .welcome-icon {
        width: 2.75rem;
        height: 2.75rem;
    }
}
</style>
