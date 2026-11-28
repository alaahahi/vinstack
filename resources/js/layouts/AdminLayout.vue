<template>
    <div class="admin-layout" :class="{ 'admin-layout--sidebar-open': sidebarOpen }">
        <div
            v-if="sidebarOpen"
            class="admin-overlay"
            aria-hidden="true"
            @click="sidebarOpen = false"
        />

        <aside class="admin-sidebar" :aria-label="t('navigation.adminSidebar')">
            <div class="admin-sidebar__brand">
                <div class="brand-logo-frame">
                    <img
                        :src="themeLogo"
                        alt="KAML KAMAL"
                        class="brand-logo"
                    />
                </div>
                <div class="admin-sidebar__titles">
                    <span class="admin-sidebar__name">KAML KAMAL</span>
                    <span class="admin-sidebar__role">{{ t('admin.panel') }}</span>
                </div>
            </div>

            <nav class="admin-nav">
                <div v-for="group in navGroups" :key="group.label" class="admin-nav__group">
                    <span class="admin-nav__label">{{ group.label }}</span>
                    <RouterLink
                        v-for="item in group.items"
                        :key="item.name"
                        :to="{ name: item.name }"
                        class="admin-nav__link"
                        @click="sidebarOpen = false"
                    >
                        <i :class="item.icon" />
                        <span>{{ item.label }}</span>
                    </RouterLink>
                    <div v-if="group.key === 'system'" class="admin-nav__theme">
                        <LocaleSwitcher />
                        <ThemeToggle />
                    </div>
                </div>
            </nav>

            <div class="admin-sidebar__footer">
                <RouterLink
                    :to="{ name: 'admin.profile' }"
                    class="admin-sidebar__profile-link"
                    @click="sidebarOpen = false"
                >
                    <span class="admin-sidebar__avatar"><i class="pi pi-user" /></span>
                    <span class="admin-sidebar__account-copy">
                        <strong>{{ auth.user?.name || t('navigation.adminProfile') }}</strong>
                        <small>{{ auth.user?.email || t('admin.systemAdmin') }}</small>
                    </span>
                    <i class="pi pi-angle-left admin-sidebar__account-arrow" />
                </RouterLink>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <Button
                    icon="pi pi-bars"
                    severity="secondary"
                    text
                    rounded
                    class="admin-topbar__menu"
                    :aria-label="t('admin.openMenu')"
                    @click="sidebarOpen = true"
                />

                <div class="admin-topbar__title-wrap">
                    <p class="admin-topbar__eyebrow">KAML KAMAL · ADMIN</p>
                    <h1 class="admin-topbar__title">{{ pageTitle }}</h1>
                    <p v-if="pageSubtitle" class="admin-topbar__subtitle">{{ pageSubtitle }}</p>
                </div>

                <div class="admin-topbar__actions">
                    <AdminNotificationsBell />
                    <slot name="topbar-actions" />
                    <Button
                        icon="pi pi-user"
                        :label="auth.user?.name || t('navigation.account')"
                        severity="secondary"
                        text
                        class="admin-topbar__profile"
                        aria-haspopup="true"
                        :aria-expanded="profileMenuOpen"
                        @click="toggleProfileMenu"
                    />
                    <Menu ref="profileMenu" :model="profileMenuItems" popup />
                </div>
            </header>

            <main class="admin-content">
                <RouterView />
            </main>
        </div>
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import Button from 'primevue/button';
import Menu from 'primevue/menu';
import { useConfirm } from 'primevue/useconfirm';
import { useAuthStore } from '../stores/auth';
import { useTheme } from '../composables/useTheme';
import ThemeToggle from '../components/ThemeToggle.vue';
import LocaleSwitcher from '../components/LocaleSwitcher.vue';
import AdminNotificationsBell from '../components/AdminNotificationsBell.vue';

const { t } = useI18n();
const auth = useAuthStore();
const { themeLogo } = useTheme();
const router = useRouter();
const route = useRoute();
const confirm = useConfirm();
const profileMenu = ref(null);
const profileMenuOpen = ref(false);
const sidebarOpen = ref(false);

const navGroups = computed(() => [
    {
        key: 'operations',
        label: t('navigation.operations'),
        items: [
            { name: 'admin.dashboard', label: t('navigation.dashboard'), icon: 'pi pi-chart-bar' },
            { name: 'admin.vehicles', label: t('navigation.vehicles'), icon: 'pi pi-car' },
            { name: 'admin.auctions', label: t('navigation.auctions'), icon: 'pi pi-shopping-bag' },
            { name: 'admin.containers', label: t('navigation.containers'), icon: 'pi pi-box' },
            { name: 'admin.imageTransfers', label: t('navigation.imageTransfers'), icon: 'pi pi-cloud-upload' },
        ],
    },
    {
        key: 'business',
        label: t('navigation.business'),
        items: [
            { name: 'admin.dealers', label: t('pages.admin.dealers.title'), icon: 'pi pi-building' },
            { name: 'admin.notifications', label: t('pages.admin.notifications.title'), icon: 'pi pi-whatsapp' },
        ],
    },
    {
        key: 'system',
        label: t('navigation.system'),
        items: [
            { name: 'admin.siteSubscription', label: t('navigation.siteSubscription'), icon: 'pi pi-verified' },
            { name: 'admin.settings', label: t('admin.settings'), icon: 'pi pi-cog' },
        ],
    },
]);

const pageTitle = computed(() => (
    route.meta.titleKey ? t(route.meta.titleKey) : (route.meta.title || t('admin.defaultTitle'))
));
const pageSubtitle = computed(() => (
    route.meta.subtitleKey ? t(route.meta.subtitleKey) : (route.meta.subtitle || '')
));

const profileMenuItems = computed(() => [
    {
        label: auth.user?.email || t('admin.systemAdmin'),
        items: [
            {
                label: t('navigation.adminProfile'),
                icon: 'pi pi-id-card',
                command: () => router.push({ name: 'admin.profile' }),
            },
            {
                label: t('actions.logout'),
                icon: 'pi pi-sign-out',
                command: confirmLogout,
            },
        ],
    },
]);

function toggleProfileMenu(event) {
    profileMenu.value.toggle(event);
    profileMenuOpen.value = ! profileMenuOpen.value;
}

function confirmLogout() {
    confirm.require({
        message: t('admin.logoutPrompt'),
        header: t('actions.logout'),
        icon: 'pi pi-sign-out',
        rejectLabel: t('actions.cancel'),
        acceptLabel: t('actions.logout'),
        accept: () => {
            auth.logout();
            router.push({ name: 'login' });
        },
    });
}

watch(
    () => route.name,
    () => {
        sidebarOpen.value = false;
    },
);
</script>

<style scoped>
.admin-layout {
    display: grid;
    grid-template-columns: 17rem minmax(0, 1fr);
    min-height: 100dvh;
    min-height: 100vh;
    background: var(--admin-content-bg);
    overflow-x: clip;
}

.admin-overlay {
    display: none;
}

.admin-sidebar {
    background: var(--admin-sidebar-bg);
    color: var(--admin-sidebar-text);
    display: flex;
    flex-direction: column;
    border-inline-end: 1px solid var(--admin-sidebar-border);
    position: sticky;
    top: 0;
    height: 100vh;
    overflow-y: auto;
    z-index: 30;
    scrollbar-width: thin;
    scrollbar-color: rgb(255 255 255 / 18%) transparent;
}

.admin-sidebar__brand {
    display: flex;
    flex-direction: row;
    align-items: center;
    text-align: start;
    gap: 0.8rem;
    min-height: 5.5rem;
    padding: 1rem;
    border-bottom: 1px solid var(--admin-sidebar-border);
}

.admin-sidebar__brand .brand-logo-frame {
    width: 4.25rem;
    flex: 0 0 4.25rem;
}

.admin-sidebar__brand .brand-logo {
    width: 100%;
}

.admin-sidebar__titles {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.admin-sidebar__name {
    font-weight: 700;
    font-size: 0.9rem;
    line-height: 1.2;
}

.admin-sidebar__role {
    font-size: 0.7rem;
    color: var(--admin-sidebar-muted);
    margin-top: 0.15rem;
}

.admin-nav {
    flex: 1;
    padding: 1rem 0.75rem;
    display: flex;
    flex-direction: column;
    gap: 1.15rem;
}

.admin-nav__label {
    display: block;
    font-size: 0.68rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--admin-sidebar-muted);
    padding: 0 0.65rem 0.4rem;
}

.admin-nav__link {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    color: var(--admin-sidebar-text);
    text-decoration: none;
    min-height: 2.75rem;
    padding: 0.65rem 0.75rem;
    border: 1px solid transparent;
    border-radius: 12px;
    font-size: 0.88rem;
    transition: background 0.12s ease, color 0.12s ease;
    margin-bottom: 0.15rem;
    touch-action: manipulation;
}

.admin-nav__link i {
    font-size: 1rem;
    opacity: 0.85;
    width: 1.25rem;
    text-align: center;
}

.admin-nav__link:hover {
    background: rgba(255, 255, 255, 0.06);
    color: #fff;
}

.admin-nav__link.router-link-active {
    background: rgb(255 255 255 / 6%);
    color: var(--admin-sidebar-active-text);
    font-weight: 600;
    border-color: rgb(255 255 255 / 5%);
}

.admin-nav__link.router-link-active i { color: var(--verpex-cyan); }

.admin-sidebar__footer {
    padding: 0.85rem;
    border-top: 1px solid var(--admin-sidebar-border);
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.admin-sidebar__profile-link {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    color: var(--admin-sidebar-text);
    text-decoration: none;
    padding: 0.7rem;
    border: 1px solid rgb(255 255 255 / 8%);
    border-radius: 14px;
    background: rgb(255 255 255 / 5%);
    transition: background 0.12s ease, color 0.12s ease;
}

.admin-sidebar__profile-link:hover {
    background: rgba(255, 255, 255, 0.06);
    color: #fff;
}

.admin-sidebar__profile-link.router-link-active {
    background: var(--admin-sidebar-active);
    color: var(--admin-sidebar-active-text);
    font-weight: 600;
}

.admin-sidebar__avatar {
    width: 2.4rem;
    height: 2.4rem;
    flex: 0 0 2.4rem;
    display: grid;
    place-items: center;
    border-radius: 11px;
    background: rgb(255 255 255 / 10%);
}

.admin-sidebar__account-copy {
    min-width: 0;
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 0.1rem;
}

.admin-sidebar__account-copy strong,
.admin-sidebar__account-copy small {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.admin-sidebar__account-copy strong { font-size: 0.78rem; }
.admin-sidebar__account-copy small { color: var(--admin-sidebar-muted); font-size: 0.67rem; }
.admin-sidebar__account-arrow { color: var(--admin-sidebar-muted); font-size: 0.7rem; }

.admin-nav__theme {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 0.5rem;
    width: 100%;
    box-sizing: border-box;
    padding: 0.35rem 0.65rem;
    margin-top: 0.1rem;
    text-align: center;
}

.admin-nav__theme :deep(.theme-toggle) {
    display: inline-flex;
    justify-content: center;
    align-items: center;
}

.admin-nav__theme :deep(.theme-toggle .p-button) {
    color: var(--admin-sidebar-text);
}

.admin-nav__theme :deep(.theme-toggle .p-button:hover) {
    background: rgba(255, 255, 255, 0.08);
    color: #fff;
}

.admin-main {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 100vh;
}

.admin-topbar {
    position: sticky;
    top: 0;
    z-index: 20;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-height: 5.5rem;
    padding: 0.85rem 2rem;
    background: var(--verpex-ink);
    border-bottom: 1px solid rgb(255 255 255 / 7%);
    box-shadow: none;
    backdrop-filter: blur(18px);
}

.admin-topbar__actions :deep(.p-button),
.admin-topbar__menu :deep(.p-button) {
    color: #f5f8f8;
}

.admin-topbar__actions :deep(.p-button:hover),
.admin-topbar__menu :deep(.p-button:hover) {
    background: rgb(255 255 255 / 8%);
    color: #ffffff;
}

.admin-topbar__menu {
    display: none;
}

.admin-topbar__title-wrap {
    flex: 1;
    min-width: 0;
}

.admin-topbar__title {
    margin: 0;
    font-size: 1.35rem;
    font-weight: 750;
    color: #ffffff;
    line-height: 1.25;
}

.admin-topbar__subtitle {
    margin: 0.2rem 0 0;
    font-size: 0.8rem;
    color: #a8bbb8;
}

.admin-topbar__eyebrow {
    margin: 0 0 0.15rem;
    color: var(--verpex-cyan);
    font-size: 0.64rem;
    font-weight: 750;
    letter-spacing: 0.1em;
}

.admin-topbar__actions {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    flex-shrink: 0;
}

.admin-topbar__profile :deep(.p-button-label) {
    display: none;
}

.admin-content {
    flex: 1;
    width: 100%;
    max-width: 1680px;
    margin: 0 auto;
    padding: 1.5rem 2rem 2rem;
    background: linear-gradient(180deg, var(--verpex-blue) 0, var(--verpex-blue) 8.5rem, transparent 8.5rem);
}

@media (min-width: 768px) {
    .admin-topbar__profile :deep(.p-button-label) {
        display: inline;
    }
}

@media (max-width: 900px) {
    .admin-layout {
        grid-template-columns: 1fr;
    }

    .admin-overlay {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.45);
        z-index: 35;
    }

    .admin-sidebar {
        position: fixed;
        top: 0;
        bottom: 0;
        right: 0;
        left: auto;
        width: min(280px, 88vw);
        transform: translateX(100%);
        transition: transform 0.22s ease;
        box-shadow: -8px 0 24px rgba(0, 0, 0, 0.2);
        /* Above .admin-overlay (35) so drawer links receive touch/click */
        z-index: 40;
    }

    .admin-layout--sidebar-open .admin-sidebar {
        transform: translateX(0);
    }

    .admin-topbar__menu {
        display: inline-flex;
    }

    .admin-content {
        padding: 1.25rem 1rem 1.5rem;
    }

    .admin-topbar {
        padding-inline: 1rem;
    }
}

@media (max-width: 640px) {
    .admin-topbar {
        min-height: 4.75rem;
        padding: 0.6rem 0.75rem;
        gap: 0.5rem;
    }

    .admin-topbar__title {
        font-size: 1.1rem;
    }

    .admin-topbar__subtitle {
        display: none;
    }

    .admin-topbar__menu :deep(.p-button) {
        min-width: 44px;
        min-height: 44px;
    }

    .admin-topbar__profile :deep(.p-button) {
        min-width: 44px;
        min-height: 44px;
    }

    .admin-content {
        padding: 1rem 0.75rem 1.25rem;
    }

    .admin-nav__link {
        min-height: 44px;
    }
}
</style>
