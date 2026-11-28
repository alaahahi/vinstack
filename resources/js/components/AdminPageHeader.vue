<template>
    <header class="admin-page-header">
        <div v-if="subtitle || count != null || $slots.lead" class="admin-page-header__lead">
            <div v-if="count != null" class="admin-page-header__count-row">
                <span class="admin-page-header__count-badge">
                    {{ count }} {{ resolvedCountLabel }}
                </span>
            </div>
            <p v-if="subtitle" class="admin-page-header__subtitle">{{ subtitle }}</p>
            <slot name="lead" />
        </div>
        <div v-if="$slots.actions" class="admin-page-header__actions">
            <slot name="actions" />
        </div>
        <div v-if="$slots.filters" class="admin-page-header__filters">
            <slot name="filters" />
        </div>
    </header>
</template>

<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    subtitle: { type: String, default: '' },
    count: { type: Number, default: null },
    countLabel: { type: String, default: '' },
});

const { t } = useI18n();

const resolvedCountLabel = computed(() => props.countLabel || t('vehicles.countLabel'));
</script>

<style scoped>
.admin-page-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
    padding: 1rem;
    border: 1px solid var(--admin-border);
    border-radius: 18px;
    background: var(--admin-surface);
    box-shadow: var(--admin-shadow);
}

.admin-page-header__lead {
    flex: 1;
    min-width: min(100%, 12rem);
}

.admin-page-header__count-row {
    margin-bottom: 0.35rem;
}

.admin-page-header__count-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.2rem 0.65rem;
    border-radius: 999px;
    font-size: 0.8125rem;
    font-weight: 600;
    line-height: 1.4;
    color: #087d96;
    background: rgb(18 181 214 / 10%);
    border: 1px solid rgb(18 181 214 / 24%);
}

.admin-page-header__subtitle {
    margin: 0;
    font-size: 0.875rem;
    color: var(--vs-text-muted);
    line-height: 1.45;
}

.admin-page-header__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    margin-inline-start: auto;
}

.admin-page-header__filters {
    width: 100%;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    padding: 0.55rem 0.85rem;
    background: var(--vs-surface-elevated);
    border: 1px solid var(--admin-border);
    border-radius: 14px;
}

.admin-page-header__filters :deep(.p-iconfield) {
    flex: 1;
    min-width: min(100%, 200px);
    max-width: 280px;
}

.admin-page-header__filters :deep(.p-select) {
    flex: 0 1 auto;
}

.admin-page-header__filters :deep(.p-select .p-select-label) {
    font-size: 0.8rem;
}

.admin-page-header__filters :deep(.p-inputtext) {
    font-size: 0.82rem;
}

@media (max-width: 640px) {
    .admin-page-header {
        gap: 0.5rem;
    }

    .admin-page-header__actions {
        width: 100%;
        margin-inline-start: 0;
        order: 2;
    }

    .admin-page-header__actions :deep(.p-button) {
        flex: 1 1 auto;
        min-height: 44px;
        justify-content: center;
    }

    .admin-page-header__filters {
        order: 3;
        padding: 0.65rem 0.75rem;
    }

    .admin-page-header__filters :deep(.p-iconfield) {
        max-width: none;
        width: 100%;
        flex: 1 1 100%;
    }

    .admin-page-header__filters :deep(.p-select),
    .admin-page-header__filters :deep(.p-button) {
        flex: 1 1 auto;
        min-width: min(100%, 8rem);
    }
}
</style>
