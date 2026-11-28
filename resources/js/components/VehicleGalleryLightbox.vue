<template>
    <Teleport to="body">
        <div
            v-if="visible"
            class="gallery-modal"
            role="dialog"
            aria-modal="true"
            :aria-label="label"
            @click.self="onHide"
            @wheel.prevent="onImageWheel"
        >
            <div class="gallery-image-stage" @dblclick="toggleZoom">
                <div v-if="imageLoading" class="gallery-image-state">
                    <i class="pi pi-spinner pi-spin" />
                    <span>جاري تحميل الصورة…</span>
                </div>
                <div v-else-if="imageError" class="gallery-image-state gallery-image-state--error">
                    <i class="pi pi-image" />
                    <strong>تعذّر عرض الصورة</strong>
                    <button type="button" @click="retryImage">إعادة المحاولة</button>
                </div>
                <img
                    v-show="!imageError"
                    :key="imageKey"
                    :src="currentUrl"
                    :alt="`${label} — ${activeStageLabel}`"
                    class="gallery-preview-image"
                    :style="imageTransform"
                    draggable="false"
                    @load="onImageLoaded"
                    @error="onImageError"
                />
            </div>
        </div>

        <button
            v-if="visible"
            type="button"
            class="gallery-close-btn"
            aria-label="إغلاق المعرض"
            @click.stop="onHide"
        >
            <i class="pi pi-times" aria-hidden="true" />
        </button>
        <div
            v-if="visible"
            class="gallery-chrome"
            @click.stop
            @touchstart.stop
        >
            <div class="gallery-chrome__row" role="tablist" aria-label="Photo stages">
                <div class="gallery-identity">
                    <strong>{{ label }}</strong>
                    <span>{{ activeStageLabel }} · {{ activeIndex + 1 }} / {{ activeImages.length }}</span>
                </div>
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    role="tab"
                    class="gallery-stage-tab"
                    :class="{ active: activeStage === tab.key }"
                    :aria-selected="activeStage === tab.key"
                    @click="selectStage(tab.key)"
                >
                    <span class="gallery-stage-label">{{ tab.label }}</span>
                    <span class="gallery-stage-count">{{ tab.count }}</span>
                </button>

                <div
                    v-if="activeImages.length > 1"
                    class="gallery-nav-bar"
                    role="navigation"
                    aria-label="تنقل الصور"
                >
                    <button
                        type="button"
                        class="gallery-nav-btn"
                        :disabled="activeIndex === 0"
                        aria-label="الصورة السابقة"
                        @click="goPrev"
                    >
                        <i class="pi pi-chevron-right" />
                    </button>
                    <span class="gallery-nav-counter">{{ activeIndex + 1 }} / {{ activeImages.length }}</span>
                    <button
                        type="button"
                        class="gallery-nav-btn"
                        :disabled="activeIndex >= activeImages.length - 1"
                        aria-label="الصورة التالية"
                        @click="goNext"
                    >
                        <i class="pi pi-chevron-left" />
                    </button>
                </div>

                <div class="gallery-actions-bar" role="toolbar" aria-label="إجراءات الصور">
                    <button type="button" class="gallery-action-btn gallery-action-btn--icon" aria-label="تصغير" @click="zoomOut">
                        <i class="pi pi-search-minus" />
                    </button>
                    <button type="button" class="gallery-action-btn gallery-action-btn--icon" aria-label="تكبير" @click="zoomIn">
                        <i class="pi pi-search-plus" />
                    </button>
                    <button type="button" class="gallery-action-btn gallery-action-btn--icon" aria-label="تدوير" @click="rotateImage">
                        <i class="pi pi-refresh" />
                    </button>
                    <button
                        type="button"
                        class="gallery-action-btn"
                        :disabled="!currentUrl || busyCurrent"
                        @click="onDownloadCurrent"
                    >
                        <i class="pi" :class="busyCurrent ? 'pi-spin pi-spinner' : 'pi-download'" />
                        <span class="gallery-action-label">صورة</span>
                    </button>
                    <button
                        type="button"
                        class="gallery-action-btn"
                        :disabled="!allHdCount || busyShare"
                        @click="onShareAll"
                    >
                        <i class="pi" :class="busyShare ? 'pi-spin pi-spinner' : 'pi-share-alt'" />
                        <span>{{ busyShare ? shareProgressLabel : 'مشاركة الكل' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import {
    downloadVehicleImage,
    shareAllVehicleImages,
} from '../utils/vehicleImageDownload';
import {
    GALLERY_STAGES,
    vehicleGalleryByStage,
    vehicleGalleryImages,
    vehicleLabel,
} from '../utils/vehicleImages';

const props = defineProps({
    visible: {
        type: Boolean,
        default: false,
    },
    vehicle: {
        type: Object,
        default: null,
    },
    startUrl: {
        type: String,
        default: null,
    },
    apiMode: {
        type: String,
        default: 'admin',
        validator: (value) => ['admin', 'dealer'].includes(value),
    },
});

const emit = defineEmits(['update:visible', 'hide']);

const toast = useToast();

const activeStage = ref('terminal');
const activeIndex = ref(0);
const busyCurrent = ref(false);
const busyShare = ref(false);
const shareProgress = ref({ current: 0, total: 0 });
const navLock = ref(false);
const imageLoading = ref(true);
const imageError = ref(false);
const imageKey = ref(0);
const zoom = ref(1);
const rotation = ref(0);
const preloadedUrls = new Set();

const stages = computed(() => vehicleGalleryByStage(props.vehicle));

const tabs = computed(() =>
    GALLERY_STAGES.map((tab) => ({
        ...tab,
        count: stages.value[tab.key]?.length ?? 0,
    })),
);

const activeImages = computed(() => stages.value[activeStage.value] ?? []);

const label = computed(() => vehicleLabel(props.vehicle));

const allHdCount = computed(() => vehicleGalleryImages(props.vehicle).length);

const currentUrl = computed(() => activeImages.value[activeIndex.value] ?? null);

const shareProgressLabel = computed(() => {
    if (! busyShare.value || shareProgress.value.total === 0) {
        return 'جاري التحضير…';
    }

    return `جاري التحضير ${shareProgress.value.current}/${shareProgress.value.total}`;
});

const activeStageLabel = computed(
    () => GALLERY_STAGES.find((t) => t.key === activeStage.value)?.label ?? activeStage.value,
);

const imageTransform = computed(() => ({
    transform: `scale(${zoom.value}) rotate(${rotation.value}deg)`,
}));

function resetImageView() {
    imageLoading.value = true;
    imageError.value = false;
    zoom.value = 1;
    rotation.value = 0;
}

function onImageLoaded() {
    imageLoading.value = false;
    imageError.value = false;
}

function onImageError() {
    imageLoading.value = false;
    imageError.value = true;
}

function retryImage() {
    resetImageView();
    imageKey.value += 1;
}

function zoomIn() { zoom.value = Math.min(3, zoom.value + 0.25); }
function zoomOut() { zoom.value = Math.max(0.5, zoom.value - 0.25); }
function rotateImage() { rotation.value = (rotation.value + 90) % 360; }
function toggleZoom() { zoom.value = zoom.value === 1 ? 2 : 1; }
function onImageWheel(event) { event.deltaY < 0 ? zoomIn() : zoomOut(); }

function firstStageWithImages() {
    return GALLERY_STAGES.find((tab) => (stages.value[tab.key]?.length ?? 0) > 0)?.key ?? 'terminal';
}

function applyStartUrl() {
    const url = props.startUrl;

    if (! url) {
        activeStage.value = firstStageWithImages();
        activeIndex.value = 0;

        return;
    }

    for (const { key } of GALLERY_STAGES) {
        const index = stages.value[key]?.indexOf(url) ?? -1;

        if (index >= 0) {
            activeStage.value = key;
            activeIndex.value = index;

            return;
        }
    }

    activeStage.value = firstStageWithImages();
    activeIndex.value = 0;
}

function preloadAdjacentImages() {
    const images = activeImages.value;
    const idx = activeIndex.value;

    for (const offset of [-1, 1]) {
        const url = images[idx + offset];

        if (! url || preloadedUrls.has(url)) {
            continue;
        }

        preloadedUrls.add(url);

        const img = new Image();
        img.src = url;
    }
}

function selectStage(stageKey) {
    if (activeStage.value === stageKey || navLock.value) {
        return;
    }

    navLock.value = true;
    activeStage.value = stageKey;
    activeIndex.value = 0;

    window.setTimeout(() => {
        navLock.value = false;
        preloadAdjacentImages();
    }, 120);
}

function goPrev() {
    if (navLock.value || activeIndex.value <= 0) {
        return;
    }

    navLock.value = true;
    activeIndex.value -= 1;

    window.setTimeout(() => {
        navLock.value = false;
        preloadAdjacentImages();
    }, 120);
}

function goNext() {
    if (navLock.value || activeIndex.value >= activeImages.value.length - 1) {
        return;
    }

    navLock.value = true;
    activeIndex.value += 1;

    window.setTimeout(() => {
        navLock.value = false;
        preloadAdjacentImages();
    }, 120);
}

function onLightboxIndexChange(_oldIndex, newIndex) {
    if (activeIndex.value === newIndex || navLock.value) {
        return;
    }

    navLock.value = true;
    activeIndex.value = newIndex;

    window.setTimeout(() => {
        navLock.value = false;
        preloadAdjacentImages();
    }, 120);
}

function onHide() {
    if (navLock.value) {
        return;
    }

    emit('update:visible', false);
    emit('hide');
    preloadedUrls.clear();
}

async function onDownloadCurrent() {
    if (! currentUrl.value || busyCurrent.value) {
        return;
    }

    busyCurrent.value = true;

    try {
        const result = await downloadVehicleImage(
            currentUrl.value,
            props.vehicle,
            activeIndex.value,
        );

        if (result.method === 'tab') {
            toast.add({
                severity: 'info',
                summary: 'تم فتح الصورة في تبويب جديد',
                detail: 'احفظ الصورة من المتصفح إن لزم',
                life: 4000,
            });
        } else {
            toast.add({
                severity: 'success',
                summary: 'تم تحميل الصورة',
                life: 3000,
            });
        }
    } catch {
        toast.add({
            severity: 'error',
            summary: 'تعذّر تحميل الصورة',
            life: 3000,
        });
    } finally {
        busyCurrent.value = false;
    }
}

async function onShareAll() {
    if (! allHdCount.value || busyShare.value) {
        return;
    }

    busyShare.value = true;
    shareProgress.value = { current: 0, total: allHdCount.value };

    try {
        const result = await shareAllVehicleImages(props.vehicle, {
            onProgress: (current, total) => {
                shareProgress.value = { current, total };
            },
        });

        if (result.aborted) {
            toast.add({
                severity: 'info',
                summary: 'تم إلغاء المشاركة',
                life: 2500,
            });

            return;
        }

        if (result.method === 'zip_download') {
            toast.add({
                severity: 'success',
                summary: 'تم تحضير الملف للمشاركة',
                detail: `تم تحميل أرشيف ZIP (${result.count} صورة) — شاركه يدوياً من مجلد التحميلات`,
                life: 6000,
            });

            return;
        }

        if (result.method === 'url') {
            toast.add({
                severity: 'success',
                summary: 'تم فتح نافذة المشاركة',
                detail: `${result.count} صورة`,
                life: 4000,
            });

            return;
        }

        if (result.method === 'files_partial') {
            toast.add({
                severity: 'info',
                summary: 'تمت مشاركة أول الصور',
                detail: `${result.count} من ${result.total} (حد المتصفح)`,
                life: 5000,
            });

            return;
        }

        if (result.method === 'zip') {
            toast.add({
                severity: 'success',
                summary: 'تمت مشاركة الأرشيف',
                detail: `${result.count} صورة`,
                life: 4000,
            });

            return;
        }

        toast.add({
            severity: 'success',
            summary: 'تمت مشاركة الصور',
            detail: `${result.count} من ${result.total}`,
            life: 4000,
        });
    } catch (error) {
        const code = error?.message;

        if (code === 'no_images') {
            toast.add({
                severity: 'warn',
                summary: 'لا توجد صور للمشاركة',
                life: 3000,
            });
        } else if (code === 'fetch_failed') {
            toast.add({
                severity: 'error',
                summary: 'تعذّر تحميل الصور للمشاركة',
                detail: 'تحقق من الاتصال أو جرّب صورة واحدة',
                life: 4500,
            });
        } else if (code === 'zip_failed') {
            toast.add({
                severity: 'error',
                summary: 'تعذّر إنشاء أرشيف ZIP',
                detail: 'جرّب «تحميل الكل» ثم شارك الملف يدوياً',
                life: 5000,
            });
        } else {
            toast.add({
                severity: 'warn',
                summary: 'المشاركة غير مدعومة على هذا الجهاز',
                detail: 'استخدم «تحميل الكل» ثم شارك الملف من جهازك',
                life: 5000,
            });
        }
    } finally {
        busyShare.value = false;
        shareProgress.value = { current: 0, total: 0 };
    }
}

function onKeydown(event) {
    if (! props.visible) {
        return;
    }

    if (event.key === 'ArrowLeft') {
        goPrev();
    } else if (event.key === 'ArrowRight') {
        goNext();
    }
}

watch(
    () => [props.visible, props.startUrl],
    ([open]) => {
        if (! open) {
            return;
        }

        applyStartUrl();
        preloadAdjacentImages();
    },
);

watch(currentUrl, (url) => {
    if (url && props.visible) {
        resetImageView();
        preloadAdjacentImages();
    }
});

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    preloadedUrls.clear();
});
</script>

<style>
.gallery-modal {
    position: fixed;
    inset: 0;
    z-index: 11000;
    display: grid;
    place-items: center;
    padding: 4.5rem 1.25rem 7rem;
    background:
        radial-gradient(circle at 50% 45%, rgb(20 45 43 / 72%), transparent 48%),
        rgb(3 10 10 / 94%);
    backdrop-filter: blur(8px);
}

.gallery-image-stage {
    position: relative;
    width: 100%;
    height: 100%;
    display: grid;
    place-items: center;
    overflow: hidden;
    border-radius: 18px;
}

.gallery-preview-image {
    display: block;
    max-width: 100%;
    max-height: 100%;
    width: auto;
    height: auto;
    object-fit: contain;
    opacity: 1 !important;
    filter: none !important;
    mix-blend-mode: normal !important;
    border-radius: 12px;
    box-shadow: 0 24px 80px rgb(0 0 0 / 45%);
    transition: transform 0.2s ease;
    transform-origin: center;
    user-select: none;
}

.gallery-image-state {
    position: absolute;
    z-index: 2;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.65rem;
    color: #d8e6e4;
    font-size: 0.85rem;
}

.gallery-image-state i { color: var(--verpex-cyan); font-size: 1.7rem; }

.gallery-image-state--error button {
    min-height: 2.5rem;
    padding: 0 1rem;
    border: 0;
    border-radius: 999px;
    background: var(--verpex-cyan);
    color: #061615;
    font-weight: 700;
    cursor: pointer;
}

.gallery-chrome {
    position: fixed;
    inset-inline: max(16px, env(safe-area-inset-left, 0px));
    bottom: max(16px, env(safe-area-inset-bottom, 0px));
    z-index: 11050;
    display: flex;
    max-width: 1100px;
    margin-inline: auto;
    padding: 0.65rem;
    background: rgb(7 24 23 / 94%);
    border: 1px solid rgb(18 181 214 / 26%);
    border-radius: 20px;
    box-shadow: 0 18px 60px rgb(0 0 0 / 45%);
    backdrop-filter: blur(18px);
    pointer-events: auto;
}

.gallery-chrome__row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-start;
    gap: 0.4rem 0.55rem;
}

.gallery-identity {
    min-width: 10rem;
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
    margin-inline-end: auto;
    padding-inline: 0.45rem;
    color: #fff;
}

.gallery-identity strong {
    max-width: 16rem;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 0.82rem;
}

.gallery-identity span { color: #9fb5b2; font-size: 0.68rem; }

.gallery-stage-bar {
    display: contents;
}

.gallery-nav-bar {
    position: static;
    transform: none;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    flex-shrink: 0;
}

.gallery-nav-btn {
    width: 40px;
    height: 40px;
    border: 1px solid rgb(255 255 255 / 18%);
    border-radius: 999px;
    background: rgb(255 255 255 / 7%);
    color: #fff;
    cursor: pointer;
    display: grid;
    place-items: center;
}

.gallery-nav-btn i {
    font-size: 1.05rem;
}

.gallery-nav-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.gallery-nav-counter {
    min-width: 3.5rem;
    text-align: center;
    padding: 0.28rem 0.55rem;
    border-radius: 999px;
    background: rgb(255 255 255 / 7%);
    color: rgb(255 255 255 / 92%);
    font-size: 0.74rem;
    font-weight: 600;
}

.gallery-actions-bar {
    position: static;
    display: inline-flex;
    flex-wrap: wrap;
    gap: 0.35rem;
    justify-content: center;
    max-width: none;
}

.gallery-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.38rem 0.75rem;
    border: 1px solid rgb(255 255 255 / 18%);
    border-radius: 999px;
    background: rgb(255 255 255 / 7%);
    color: rgb(255 255 255 / 92%);
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    backdrop-filter: blur(8px);
    transition:
        background 0.15s ease,
        color 0.15s ease,
        opacity 0.15s ease;
}

.gallery-action-btn:hover:not(:disabled) {
    background: rgb(18 181 214 / 18%);
    border-color: rgb(18 181 214 / 42%);
    color: #fff;
}

.gallery-action-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.gallery-action-label {
    white-space: nowrap;
}

.gallery-action-btn--icon {
    width: 2.4rem;
    height: 2.4rem;
    justify-content: center;
    padding: 0;
}

.gallery-stage-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.3rem 0.62rem;
    border: 1px solid rgb(255 255 255 / 18%);
    border-radius: 999px;
    background: rgb(255 255 255 / 7%);
    color: rgb(255 255 255 / 82%);
    font-size: 0.74rem;
    font-weight: 600;
    cursor: pointer;
    backdrop-filter: blur(8px);
    transition:
        background 0.15s ease,
        color 0.15s ease,
        border-color 0.15s ease;
}

.gallery-stage-tab:hover {
    background: rgb(255 255 255 / 12%);
    color: #fff;
}

.gallery-stage-tab.active {
    background: #12b5d6;
    color: #061615;
    border-color: #12b5d6;
}

.gallery-stage-count {
    min-width: 1.1rem;
    height: 1.1rem;
    padding: 0 0.3rem;
    border-radius: 999px;
    background: rgb(0 0 0 / 28%);
    color: inherit;
    font-size: 0.66rem;
    font-weight: 700;
    line-height: 1.1rem;
    text-align: center;
}

.gallery-stage-tab.active .gallery-stage-count {
    background: #061615;
    color: #fff;
}

.vel-modal {
    z-index: 11000 !important;
}

.vel-modal .vel-img-wrapper {
    top: calc(50% - 30px) !important;
}

.vel-modal .vel-toolbar {
    display: none !important;
}

.vel-modal .btn__prev,
.vel-modal .btn__next {
    display: none !important;
}

.vel-modal .vel-img {
    max-width: calc(100vw - 32px) !important;
    max-height: calc(100dvh - 132px) !important;
    border-radius: 12px;
    box-shadow: 0 24px 80px rgb(0 0 0 / 45%);
    object-fit: contain;
    touch-action: pinch-zoom;
}

.vel-modal .vel-img-title {
    bottom: max(94px, calc(env(safe-area-inset-bottom, 0px) + 86px)) !important;
    max-width: min(96vw, 72rem);
    white-space: normal;
    line-height: 1.35;
}

.vel-modal .btn__close {
    display: none !important;
}

.gallery-close-btn {
    position: fixed;
    z-index: 11150;
    top: max(12px, env(safe-area-inset-top, 0px));
    inset-inline-end: max(12px, env(safe-area-inset-end, 0px));
    width: 44px;
    height: 44px;
    display: grid;
    place-items: center;
    border-radius: 999px;
    border: 1px solid rgb(18 181 214 / 36%);
    background: rgb(7 24 23 / 94%);
    color: #fff;
    cursor: pointer;
    backdrop-filter: blur(8px);
    pointer-events: auto;
    padding: 0;
    line-height: 1;
    transition: background 0.15s ease;
}

.gallery-close-btn:hover {
    background: #12b5d6;
    color: #061615;
}

.gallery-close-btn i {
    font-size: 1.1rem;
}

@media (max-width: 640px) {
    .gallery-modal { padding: 4rem 0.4rem 10.5rem; }
    .gallery-image-stage { border-radius: 10px; }
    .gallery-preview-image { border-radius: 8px; }

    .gallery-chrome {
        inset-inline: 8px;
        bottom: max(8px, env(safe-area-inset-bottom, 0px));
        padding: 0.5rem;
        border-radius: 16px;
    }

    .gallery-chrome__row { justify-content: center; }

    .gallery-identity {
        width: 100%;
        min-width: 0;
        margin: 0;
        text-align: center;
    }

    .gallery-nav-bar {
        justify-content: center;
    }

    .gallery-action-btn {
        min-height: 40px;
        padding: 0.42rem 0.65rem;
    }

    .gallery-action-label,
    .gallery-action-btn span {
        font-size: 0.72rem;
    }

    .gallery-nav-btn {
        width: 40px;
        height: 40px;
    }

    .vel-modal .vel-img-wrapper {
        top: calc(50% - 54px) !important;
    }

    .vel-modal .vel-img {
        max-width: calc(100vw - 12px) !important;
        max-height: calc(100dvh - 170px) !important;
        border-radius: 8px;
    }

    .vel-modal .vel-img-title { display: none !important; }
}
</style>
