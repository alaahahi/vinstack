<template>
    <div class="admin-page site-sub">
        <AdminPageHeader>
            <template #actions>
                <Button
                    icon="pi pi-refresh"
                    :label="t('actions.refresh')"
                    outlined
                    :loading="loading"
                    @click="load()"
                />
            </template>
        </AdminPageHeader>

        <div v-if="loading && !form" class="admin-empty">
            <ProgressSpinner style="width: 36px; height: 36px" />
            <p class="admin-empty-hint">{{ t('siteSubscription.loading') }}</p>
        </div>

        <div v-else-if="loadError && !form" class="admin-empty admin-empty--error">
            <i class="pi pi-exclamation-circle" />
            <p class="admin-empty-title">{{ t('siteSubscription.loadErrorTitle') }}</p>
            <p class="admin-empty-hint">{{ loadError }}</p>
            <Button :label="t('actions.refresh')" icon="pi pi-refresh" outlined @click="load()" />
        </div>

        <form v-else-if="form" class="site-sub__form" @submit.prevent="save">
            <section class="admin-surface site-sub__notice" role="note">
                <p>
                    <i class="pi pi-info-circle" aria-hidden="true" />
                    {{ t('siteSubscription.manualNotice') }}
                </p>
                <p>
                    <i class="pi pi-link" aria-hidden="true" />
                    {{ t('siteSubscription.monitorNotice') }}
                </p>
            </section>

            <section class="admin-surface site-sub__card">
                <header class="site-sub__head">
                    <h2>{{ t('siteSubscription.statusLabel') }}</h2>
                    <p>{{ t('siteSubscription.statusHint') }}</p>
                </header>

                <div
                    class="site-sub__statuses"
                    role="radiogroup"
                    :aria-label="t('siteSubscription.statusLabel')"
                >
                    <label
                        v-for="option in statusOptions"
                        :key="option.value"
                        class="site-sub__status"
                        :class="[
                            `site-sub__status--${option.value}`,
                            { 'site-sub__status--active': form.status === option.value },
                        ]"
                    >
                        <input
                            v-model="form.status"
                            type="radio"
                            name="site-subscription-status"
                            :value="option.value"
                        >
                        <span class="site-sub__status-dot" aria-hidden="true" />
                        <span>{{ option.label }}</span>
                    </label>
                </div>

                <p class="site-sub__meta">
                    <span>{{ t('siteSubscription.updatedAt') }}:</span>
                    <strong>{{ updatedLabel }}</strong>
                </p>
            </section>

            <section class="admin-surface site-sub__card">
                <header class="site-sub__head">
                    <h2>{{ t('siteSubscription.datesTitle') }}</h2>
                    <p>{{ t('siteSubscription.datesHint') }}</p>
                </header>

                <div class="site-sub__dates">
                    <div class="field">
                        <label class="vs-form-label" for="site-sub-starts">{{ t('siteSubscription.startsOn') }}</label>
                        <input
                            id="site-sub-starts"
                            v-model="form.starts_on"
                            type="date"
                            class="site-sub__date-input"
                        >
                    </div>
                    <div class="field">
                        <label class="vs-form-label" for="site-sub-ends">{{ t('siteSubscription.endsOn') }}</label>
                        <input
                            id="site-sub-ends"
                            v-model="form.ends_on"
                            type="date"
                            class="site-sub__date-input"
                            :min="form.starts_on || undefined"
                        >
                    </div>
                </div>

                <Button
                    type="button"
                    :label="t('siteSubscription.clearDates')"
                    icon="pi pi-times"
                    text
                    severity="secondary"
                    :disabled="!form.starts_on && !form.ends_on"
                    @click="clearDates"
                />
            </section>

            <div class="site-sub__actions">
                <Button
                    type="submit"
                    :label="t('siteSubscription.save')"
                    icon="pi pi-check"
                    class="btn-cta"
                    :loading="saving"
                />
            </div>
        </form>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import Button from 'primevue/button';
import ProgressSpinner from 'primevue/progressspinner';
import { useToast } from 'primevue/usetoast';
import AdminPageHeader from '../../components/AdminPageHeader.vue';
import { getSiteSubscription, updateSiteSubscription } from '../../api/siteSubscription';

const { t, locale } = useI18n();
const toast = useToast();

const loading = ref(false);
const saving = ref(false);
const loadError = ref('');
const form = ref(null);
const meta = reactive({
    status_updated_at: null,
    recorded_manually: true,
    monitor: {
        future_host: 'monitor.intellij-app.com',
        connected: false,
        sync_enabled: false,
    },
});

const statusOptions = computed(() => [
    { value: 'unknown', label: t('siteSubscription.unknown') },
    { value: 'paid', label: t('siteSubscription.paid') },
    { value: 'unpaid', label: t('siteSubscription.unpaid') },
]);

const updatedLabel = computed(() => {
    if (! meta.status_updated_at) {
        return t('siteSubscription.neverUpdated');
    }

    try {
        return new Intl.DateTimeFormat(locale.value || 'ar', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(new Date(meta.status_updated_at));
    } catch {
        return meta.status_updated_at;
    }
});

function applyPayload(payload) {
    form.value = {
        status: payload.status || 'unknown',
        starts_on: payload.starts_on || '',
        ends_on: payload.ends_on || '',
    };
    meta.status_updated_at = payload.status_updated_at || null;
    meta.recorded_manually = Boolean(payload.recorded_manually);
    meta.monitor = payload.monitor || meta.monitor;
}

function clearDates() {
    if (! form.value) {
        return;
    }

    form.value.starts_on = '';
    form.value.ends_on = '';
}

async function load() {
    loading.value = true;
    loadError.value = '';

    try {
        applyPayload(await getSiteSubscription());
    } catch (error) {
        loadError.value = error.response?.data?.message || t('siteSubscription.loadErrorTitle');
    } finally {
        loading.value = false;
    }
}

async function save() {
    if (! form.value) {
        return;
    }

    saving.value = true;

    try {
        const { data, message } = await updateSiteSubscription({
            status: form.value.status,
            starts_on: form.value.starts_on || null,
            ends_on: form.value.ends_on || null,
        });
        applyPayload(data);
        toast.add({
            severity: 'success',
            summary: t('siteSubscription.saved'),
            detail: message || '',
            life: 2500,
        });
    } catch (error) {
        const firstError = Object.values(error.response?.data?.errors || {})[0]?.[0];
        toast.add({
            severity: 'error',
            summary: t('siteSubscription.saveFailed'),
            detail: firstError || error.response?.data?.message || '',
            life: 4000,
        });
    } finally {
        saving.value = false;
    }
}

onMounted(load);
</script>

<style scoped>
.site-sub {
    max-width: 52rem;
}

.site-sub__form {
    display: grid;
    gap: 1rem;
}

.site-sub__notice,
.site-sub__card {
    padding: 1.15rem 1.25rem;
}

.site-sub__notice p {
    display: flex;
    align-items: flex-start;
    gap: 0.55rem;
    margin: 0;
    font-size: 0.9rem;
    line-height: 1.55;
    color: var(--vs-text-secondary);
}

.site-sub__notice p + p {
    margin-top: 0.65rem;
}

.site-sub__notice i {
    margin-top: 0.15rem;
    color: var(--admin-accent);
}

.site-sub__head h2 {
    margin: 0 0 0.3rem;
    font-size: 1.05rem;
}

.site-sub__head p {
    margin: 0 0 1rem;
    font-size: 0.875rem;
    color: var(--vs-text-muted);
    line-height: 1.5;
}

.site-sub__statuses {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.65rem;
}

.site-sub__status {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    min-height: 44px;
    padding: 0.65rem 0.75rem;
    border: 1px solid var(--admin-border);
    border-radius: var(--admin-radius-sm);
    background: var(--vs-surface-elevated);
    cursor: pointer;
    font-weight: 600;
}

.site-sub__status input {
    width: 1rem;
    height: 1rem;
    margin: 0;
    accent-color: var(--admin-accent);
    flex-shrink: 0;
}

.site-sub__status-dot {
    width: 0.55rem;
    height: 0.55rem;
    border-radius: 999px;
    background: var(--vs-text-subtle);
}

.site-sub__status--paid .site-sub__status-dot {
    background: #16a34a;
}

.site-sub__status--unpaid .site-sub__status-dot {
    background: #dc2626;
}

.site-sub__status--active {
    border-color: var(--admin-accent);
    background: var(--admin-sidebar-active, rgba(59, 130, 246, 0.12));
    color: var(--vs-text);
}

.site-sub__status:focus-within {
    outline: 2px solid var(--admin-accent);
    outline-offset: 2px;
}

.site-sub__meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem 0.5rem;
    margin: 1rem 0 0;
    font-size: 0.875rem;
    color: var(--vs-text-muted);
}

.site-sub__dates {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.85rem;
}

.site-sub__date-input {
    width: 100%;
    min-height: var(--vs-input-height);
    padding: var(--vs-input-padding-y) var(--vs-input-padding-x);
    border: 1px solid var(--vs-input-border);
    border-radius: var(--vs-input-radius);
    background: var(--vs-input-bg);
    color: var(--vs-input-color);
    font-size: var(--vs-input-font-size);
}

.site-sub__actions {
    display: flex;
    justify-content: flex-end;
}

.site-sub__actions :deep(.p-button) {
    min-height: 44px;
}

@media (max-width: 640px) {
    .site-sub__statuses,
    .site-sub__dates {
        grid-template-columns: 1fr;
    }

    .site-sub__actions,
    .site-sub__actions :deep(.p-button) {
        width: 100%;
    }

    .site-sub__date-input {
        font-size: var(--vs-input-font-size-mobile);
    }
}
</style>
