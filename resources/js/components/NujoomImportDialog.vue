<template>
    <Dialog
        v-model:visible="visibleModel"
        :header="t('nujoomImport.title')"
        modal
        :style="{ width: 'min(920px, 96vw)' }"
        @hide="reset"
    >
        <div v-if="! preview" class="import-upload">
            <p class="import-lead">{{ t('nujoomImport.lead') }}</p>
            <input
                ref="fileInput"
                type="file"
                accept=".xlsx,.xls"
                class="file-input"
                @change="onFileChange"
            />
            <div v-if="selectedFile" class="selected-file">
                <i class="pi pi-file-excel" />
                <span>{{ selectedFile.name }}</span>
            </div>
        </div>

        <div v-else class="import-preview">
            <div class="import-counts">
                <span class="count-badge count-badge--add">{{ t('nujoomImport.counts.new', { count: preview.counts.to_add }) }}</span>
                <span class="count-badge count-badge--update">{{ t('nujoomImport.counts.update', { count: preview.counts.to_update }) }}</span>
                <span class="count-badge count-badge--changed">{{ t('nujoomImport.counts.changed', { count: preview.counts.updates_with_changes ?? 0 }) }}</span>
                <span v-if="preview.counts.updates_without_changes" class="count-badge count-badge--unchanged">
                    {{ t('nujoomImport.counts.unchanged', { count: preview.counts.updates_without_changes }) }}
                </span>
                <span class="count-badge count-badge--container">{{ t('nujoomImport.counts.containers', { count: preview.counts.containers_new }) }}</span>
                <span v-if="preview.counts.errors" class="count-badge count-badge--error">{{ t('nujoomImport.counts.errors', { count: preview.counts.errors }) }}</span>
            </div>

            <p v-if="preview.counts.updates_without_changes" class="preview-note">
                {{ t('nujoomImport.noVisibleChangesHint', { count: preview.counts.updates_without_changes }) }}
            </p>
            <p v-if="preview.counts.updates_other_source" class="preview-note preview-note--source">
                {{ t('nujoomImport.otherSourceHint', { count: preview.counts.updates_other_source }) }}
            </p>

            <div class="apply-mode">
                <h4>{{ t('nujoomImport.applyModeTitle') }}</h4>
                <div class="apply-mode-options">
                    <label
                        v-for="option in applyModeOptions"
                        :key="option.value"
                        class="apply-mode-option"
                        :class="{ 'apply-mode-option--active': applyMode === option.value }"
                    >
                        <input
                            v-model="applyMode"
                            type="radio"
                            name="nujoom-apply-mode"
                            :value="option.value"
                            :disabled="previewing || applying"
                        />
                        <span class="apply-mode-label">{{ option.label }}</span>
                        <span class="apply-mode-hint">{{ option.hint }}</span>
                    </label>
                </div>
            </div>

            <div v-if="preview.errors?.length" class="preview-section">
                <h4>{{ t('nujoomImport.errors') }}</h4>
                <ul class="error-list">
                    <li v-for="(err, idx) in preview.errors" :key="`err-${idx}`">
                        {{ t('nujoomImport.errorRow', { row: err.row, message: err.message }) }}
                    </li>
                </ul>
            </div>

            <div v-if="preview.containers_new?.length" class="preview-section">
                <h4>{{ t('nujoomImport.newContainers') }}</h4>
                <DataTable :value="preview.containers_new" size="small" striped-rows>
                    <Column field="container_number" :header="t('nujoomImport.colContainer')" />
                    <Column field="booking_number" :header="t('nujoomImport.colBooking')" />
                    <Column field="loading_point" :header="t('nujoomImport.colLoading')" />
                    <Column field="destination" :header="t('nujoomImport.colDestination')" />
                    <Column field="vehicle_count" :header="t('nujoomImport.colVehicleCount')" />
                </DataTable>
            </div>

            <div v-if="preview.to_add?.length" class="preview-section">
                <h4>{{ t('nujoomImport.newVehicles', { count: preview.to_add.length }) }}</h4>
                <DataTable :value="preview.to_add" size="small" striped-rows scrollable scroll-height="200px">
                    <Column field="excel_row" :header="t('nujoomImport.colExcelRow')" />
                    <Column field="vin" :header="t('nujoomImport.colVin')" />
                    <Column :header="t('nujoomImport.colVehicle')">
                        <template #body="{ data }">
                            {{ [data.year, data.make, data.model].filter(Boolean).join(' ') }}
                        </template>
                    </Column>
                    <Column field="destination" :header="t('nujoomImport.colDestination')" />
                    <Column field="container_number" :header="t('nujoomImport.colContainer')" />
                </DataTable>
            </div>

            <div v-if="preview.to_update?.length" class="preview-section">
                <h4>{{ t('nujoomImport.updateVehicles', { count: preview.to_update.length }) }}</h4>
                <DataTable :value="preview.to_update" size="small" striped-rows scrollable scroll-height="360px" class="updates-table">
                    <Column field="excel_row" :header="t('nujoomImport.colExcelRow')" />
                    <Column field="vin" :header="t('nujoomImport.colVin')" />
                    <Column :header="t('nujoomImport.colVehicle')">
                        <template #body="{ data }">
                            {{ [data.year, data.make, data.model].filter(Boolean).join(' ') }}
                        </template>
                    </Column>
                    <Column :header="t('nujoomImport.colCurrentSource')">
                        <template #body="{ data }">
                            <div class="update-source">{{ sourceLabel(data.existing_source) }}</div>
                            <div class="update-change-count" :class="{ 'update-change-count--none': !data.changes?.length }">
                                {{ data.changes?.length
                                    ? t('nujoomImport.fieldsChanged', { count: data.changes.length })
                                    : t('nujoomImport.noVisibleChanges') }}
                            </div>
                        </template>
                    </Column>
                    <Column :header="t('nujoomImport.colChanges')" class="changes-column">
                        <template #body="{ data }">
                            <details v-if="data.changes?.length" class="change-details">
                                <summary>{{ t('nujoomImport.showChanges', { count: data.changes.length }) }}</summary>
                                <div class="change-list">
                                    <div v-for="change in data.changes" :key="change.field" class="change-item">
                                        <span class="change-field">{{ t(`nujoomImport.fields.${change.field}`) }}</span>
                                        <span class="change-values">
                                            <span class="change-current">{{ displayValue(change.current) }}</span>
                                            <i class="pi pi-arrow-left change-arrow" />
                                            <span class="change-incoming">{{ displayValue(change.incoming) }}</span>
                                        </span>
                                    </div>
                                </div>
                            </details>
                            <span v-else class="no-changes">{{ t('nujoomImport.noVisibleChanges') }}</span>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </div>

        <template #footer>
            <Button :label="t('actions.cancel')" text :disabled="previewing || applying" @click="close" />
            <Button
                v-if="! preview"
                :label="t('nujoomImport.preview')"
                icon="pi pi-eye"
                :loading="previewing"
                :disabled="! selectedFile"
                @click="runPreview"
            />
            <Button
                v-else
                :label="applyButtonLabel"
                icon="pi pi-check"
                class="btn-add"
                :loading="applying"
                :disabled="! canApply"
                @click="confirmApply"
            />
        </template>
    </Dialog>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import api from '../api/client';

const { t } = useI18n();
const props = defineProps({
    visible: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:visible', 'applied']);

const confirm = useConfirm();
const toast = useToast();

const visibleModel = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value),
});

const fileInput = ref(null);
const selectedFile = ref(null);
const preview = ref(null);
const previewing = ref(false);
const applying = ref(false);
const applyMode = ref('all');

const applyModeOptions = computed(() => [
    {
        value: 'all',
        label: t('nujoomImport.modes.all'),
        hint: t('nujoomImport.modes.allHint'),
    },
    {
        value: 'updates_only',
        label: t('nujoomImport.modes.updatesOnly'),
        hint: t('nujoomImport.modes.updatesOnlyHint'),
    },
    {
        value: 'add_only',
        label: t('nujoomImport.modes.addOnly'),
        hint: t('nujoomImport.modes.addOnlyHint'),
    },
]);

const canApply = computed(() => {
    if (! preview.value) {
        return false;
    }

    const counts = preview.value.counts ?? {};

    if (applyMode.value === 'updates_only') {
        return (counts.to_update ?? 0) > 0;
    }

    if (applyMode.value === 'add_only') {
        return (counts.to_add ?? 0) > 0;
    }

    return (counts.to_add ?? 0) + (counts.to_update ?? 0) > 0;
});

const applyButtonLabel = computed(() => {
    if (applyMode.value === 'updates_only') {
        return t('nujoomImport.modes.updatesOnly');
    }

    if (applyMode.value === 'add_only') {
        return t('nujoomImport.modes.addOnly');
    }

    return t('nujoomImport.applyImport');
});

watch(() => props.visible, (open) => {
    if (! open) {
        reset();
    }
});

function onFileChange(event) {
    selectedFile.value = event.target.files?.[0] ?? null;
    preview.value = null;
}

function reset() {
    selectedFile.value = null;
    preview.value = null;
    previewing.value = false;
    applying.value = false;
    applyMode.value = 'all';

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function close() {
    visibleModel.value = false;
}

function sourceLabel(source) {
    const key = source === 'nujoom_al_jazeera' ? 'nujoom' : source;
    return key ? t(`vehicles.source.${key}`) : '—';
}

function displayValue(value) {
    return value === null || value === undefined || value === '' ? '—' : String(value);
}

async function runPreview() {
    if (! selectedFile.value) {
        return;
    }

    previewing.value = true;

    try {
        const form = new FormData();
        form.append('file', selectedFile.value);

        const { data } = await api.post('/admin/vehicles/import/nujoom/preview', form, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        preview.value = data.data;
        toast.add({ severity: 'info', summary: t('nujoomImport.previewDone'), life: 2500 });
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: t('common.error'),
            detail: e.response?.data?.message || t('nujoomImport.previewFailed'),
            life: 4000,
        });
    } finally {
        previewing.value = false;
    }
}

function confirmApply() {
    const counts = preview.value?.counts ?? {};

    let message;

    if (applyMode.value === 'updates_only') {
        message = t('nujoomImport.confirmUpdatesOnly', { count: counts.to_update ?? 0 });
    } else if (applyMode.value === 'add_only') {
        message = t('nujoomImport.confirmAddOnly', {
            count: counts.to_add ?? 0,
            containers: counts.containers_new ?? 0,
        });
    } else {
        message = t('nujoomImport.confirmAll', {
            add: counts.to_add ?? 0,
            update: counts.to_update ?? 0,
            containers: counts.containers_new ?? 0,
        });
    }

    confirm.require({
        message,
        header: t('nujoomImport.confirmHeader'),
        icon: 'pi pi-upload',
        rejectLabel: t('actions.cancel'),
        acceptLabel: t('nujoomImport.confirmApply'),
        accept: () => runApply(),
    });
}

async function runApply() {
    if (! preview.value?.preview_token) {
        return;
    }

    applying.value = true;

    try {
        const { data } = await api.post('/admin/vehicles/import/nujoom/apply', {
            preview_token: preview.value.preview_token,
            confirmed: true,
            mode: applyMode.value,
        });

        toast.add({
            severity: 'success',
            summary: t('nujoomImport.importDone'),
            detail: data.message,
            life: 5000,
        });

        emit('applied');
        close();
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: t('common.error'),
            detail: e.response?.data?.message || t('nujoomImport.importFailed'),
            life: 4000,
        });
    } finally {
        applying.value = false;
    }
}
</script>

<style scoped>
.import-lead {
    margin: 0 0 1rem;
    color: var(--vs-text-muted, #64748b);
    line-height: 1.5;
}

.file-input {
    width: 100%;
}

.selected-file {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-top: 0.75rem;
    padding: 0.65rem 0.85rem;
    border-radius: 8px;
    background: var(--vs-surface-hover);
    border: 1px solid var(--vs-border);
    color: var(--vs-text);
}

.selected-file .pi {
    color: #15803d;
    flex-shrink: 0;
}

.import-counts {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.count-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.35rem 0.75rem;
    border-radius: 999px;
    font-size: 0.85rem;
    font-weight: 600;
}

.count-badge--add {
    background: #dcfce7;
    color: #166534;
}

.count-badge--update {
    background: #dbeafe;
    color: #1d4ed8;
}

.count-badge--container {
    background: #fef3c7;
    color: #b45309;
}

.count-badge--error {
    background: #fee2e2;
    color: #b91c1c;
}

.count-badge--changed {
    color: #075985;
    background: #e0f2fe;
}

.count-badge--unchanged {
    color: #475569;
    background: #f1f5f9;
}

.preview-note {
    margin: -0.45rem 0 1rem;
    padding: 0.65rem 0.8rem;
    border-inline-start: 3px solid #38bdf8;
    border-radius: 8px;
    color: var(--vs-text-secondary);
    background: color-mix(in srgb, #38bdf8 8%, var(--vs-surface-elevated));
    font-size: 0.82rem;
    line-height: 1.5;
}

.preview-note--source {
    border-inline-start-color: #f59e0b;
    background: color-mix(in srgb, #f59e0b 9%, var(--vs-surface-elevated));
}

.updates-table :deep(.p-datatable-table) {
    min-width: 760px;
}

.update-source {
    font-weight: 650;
    color: var(--vs-text);
}

.update-change-count {
    margin-top: 0.2rem;
    color: #0369a1;
    font-size: 0.75rem;
}

.update-change-count--none,
.no-changes {
    color: var(--vs-text-muted);
    font-size: 0.75rem;
}

.change-details {
    min-width: 220px;
}

.change-details summary {
    width: fit-content;
    color: var(--admin-accent, #087d96);
    font-size: 0.8rem;
    font-weight: 650;
    cursor: pointer;
}

.change-list {
    display: grid;
    gap: 0.35rem;
    min-width: 290px;
    max-height: 220px;
    overflow: auto;
    margin-top: 0.55rem;
    padding: 0.6rem;
    border: 1px solid var(--vs-border);
    border-radius: 10px;
    background: var(--vs-surface-elevated);
}

.change-item {
    display: grid;
    grid-template-columns: 7.5rem minmax(0, 1fr);
    align-items: center;
    gap: 0.6rem;
    padding-bottom: 0.35rem;
    border-bottom: 1px solid var(--vs-border);
    font-size: 0.76rem;
}

.change-item:last-child {
    padding-bottom: 0;
    border-bottom: 0;
}

.change-field {
    color: var(--vs-text-muted);
}

.change-values {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    min-width: 0;
}

.change-current,
.change-incoming {
    overflow-wrap: anywhere;
}

.change-current {
    color: #b45309;
}

.change-incoming {
    color: #047857;
    font-weight: 600;
}

.change-arrow {
    flex: 0 0 auto;
    color: var(--vs-text-muted);
    font-size: 0.7rem;
}

:global([dir='ltr']) .change-arrow {
    transform: rotate(180deg);
}

.preview-section {
    margin-bottom: 1rem;
}

.preview-section h4 {
    margin: 0 0 0.5rem;
    font-size: 0.95rem;
    color: var(--vs-text);
}

.error-list {
    margin: 0;
    padding-inline-start: 1.25rem;
    color: #b91c1c;
}

.apply-mode {
    margin-bottom: 1rem;
    padding: 0.85rem 1rem;
    border-radius: 10px;
    background: var(--vs-surface-hover);
    border: 1px solid var(--vs-border);
}

.apply-mode h4 {
    margin: 0 0 0.65rem;
    font-size: 0.95rem;
    color: var(--vs-text);
}

.apply-mode-options {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.apply-mode-option {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.45rem 0.65rem;
    padding: 0.65rem 0.75rem;
    border-radius: 8px;
    border: 1px solid transparent;
    cursor: pointer;
    transition: background 0.15s, border-color 0.15s;
}

.apply-mode-option:hover {
    background: var(--admin-surface);
}

.apply-mode-option--active {
    background: var(--admin-surface);
    border-color: var(--admin-accent, #93c5fd);
}

.apply-mode-option input {
    margin: 0;
}

.apply-mode-label {
    font-weight: 600;
    color: var(--vs-text, #0f172a);
}

.apply-mode-hint {
    flex-basis: 100%;
    padding-inline-start: 1.35rem;
    font-size: 0.82rem;
    color: var(--vs-text-muted, #64748b);
}
</style>
