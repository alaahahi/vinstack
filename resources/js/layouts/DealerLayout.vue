<template>
    <div class="dealer-shell">
        <header class="dealer-topbar">
            <div class="header-top">
                <div class="brand">
                    <div class="brand-logo-frame">
                        <img :src="themeLogo" alt="KAML KAMAL" class="brand-logo" />
                    </div>
                    <div class="brand-text">
                        <h2>KAML KAMAL</h2>
                        <p class="brand-tagline">Fast. Safe. Reliable.</p>
                        <p v-if="auth.user?.dealer?.company_name" class="brand-sub">
                            {{ auth.user.dealer.company_name }}
                        </p>
                    </div>
                </div>

                <div ref="headerMenuWrap" class="header-menu-wrap">
                    <button
                        type="button"
                        class="header-menu-trigger"
                        aria-haspopup="menu"
                        :aria-expanded="headerMenuOpen"
                        @click.stop="toggleHeaderMenu"
                    >
                        <i class="pi pi-cog" aria-hidden="true" />
                        <span class="header-menu-trigger__label">الخيارات</span>
                        <i class="pi pi-ellipsis-v" aria-hidden="true" />
                    </button>

                    <div
                        v-if="headerMenuOpen"
                        class="header-menu-panel"
                        role="menu"
                        aria-label="خيارات البوابة"
                        @click.stop
                    >
                        <div class="header-menu-account">
                            <strong class="header-menu-account__name">{{ dealerCompanyName }}</strong>
                            <span class="header-menu-account__caption">{{ t('navigation.account') }}</span>
                        </div>

                        <RouterLink
                            :to="{ name: 'dealer.profile' }"
                            class="header-menu-link"
                            role="menuitem"
                            @click="closeHeaderMenu"
                        >
                            <i class="pi pi-user" aria-hidden="true" />
                            <span>{{ t('navigation.profile') }}</span>
                        </RouterLink>

                        <div class="header-menu-divider" />

                        <div class="header-menu-control">
                            <span class="header-menu-control__label">{{ t('locale.label') }}</span>
                            <LocaleSwitcher />
                        </div>

                        <div class="header-menu-control">
                            <span class="header-menu-control__label">المظهر</span>
                            <ThemeToggle />
                        </div>

                        <div class="header-menu-divider" />

                        <button
                            type="button"
                            class="header-menu-link header-menu-link--danger"
                            role="menuitem"
                            @click="confirmLogout"
                        >
                            <i class="pi pi-sign-out" aria-hidden="true" />
                            <span>{{ t('actions.logout') }}</span>
                        </button>
                    </div>
                </div>
            </div>

        </header>

        <aside class="dealer-sidebar">
            <RouterLink :to="{ name: 'dealer.vehicles' }" class="dealer-sidebar__cta">
                <i class="pi pi-car" />
                <span>{{ t('navigation.vehicles') }}</span>
            </RouterLink>

            <nav class="nav" :aria-label="t('navigation.dealerNav')">
                <RouterLink
                    v-for="item in navItems"
                    :key="item.name"
                    :to="{ name: item.name }"
                    class="nav-link"
                >
                    <i :class="item.icon" />
                    <span>{{ item.label }}</span>
                </RouterLink>
            </nav>
            <div class="sidebar-account">
                <span class="sidebar-account__avatar"><i class="pi pi-user" /></span>
                <span class="sidebar-account__copy">
                    <strong>{{ dealerCompanyName }}</strong>
                    <small>{{ auth.user?.phone || t('navigation.account') }}</small>
                </span>
            </div>
        </aside>

        <main class="content">
            <header class="content-header">
                <div>
                    <p class="content-header__eyebrow">{{ t('dealerDashboard.welcome') }}</p>
                    <h1 v-if="pageTitle" class="page-title">{{ pageTitle }}</h1>
                </div>
                <div class="content-header__account">
                    <span>{{ dealerCompanyName }}</span>
                    <i class="pi pi-building" />
                </div>
            </header>
            <div class="content-body">
                <RouterView />
            </div>
            <DealerFooter />
        </main>

        <nav class="mobile-nav" :aria-label="t('navigation.dealerNav')">
            <RouterLink
                v-for="item in navItems"
                :key="`mobile-${item.name}`"
                :to="{ name: item.name }"
                class="mobile-nav__link"
            >
                <i :class="item.icon" />
                <span>{{ item.label }}</span>
            </RouterLink>
        </nav>
    </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { useConfirm } from 'primevue/useconfirm';
import { useAuthStore } from '../stores/auth';
import { useTheme } from '../composables/useTheme';
import LocaleSwitcher from '../components/LocaleSwitcher.vue';
import ThemeToggle from '../components/ThemeToggle.vue';
import DealerFooter from '../components/DealerFooter.vue';
import api from '../api/client';
import { HEARTBEAT_MS } from '../constants/presence';

const { t } = useI18n();
const auth = useAuthStore();
const { themeLogo } = useTheme();
let heartbeatTimer = null;
const router = useRouter();
const route = useRoute();
const confirm = useConfirm();
const headerMenuWrap = ref(null);
const headerMenuOpen = ref(false);

const navItems = computed(() => [
    { name: 'dealer.vehicles', label: t('navigation.vehicles'), icon: 'pi pi-car' },
    { name: 'dealer.auctions', label: t('navigation.auctions'), icon: 'pi pi-shopping-bag' },
    { name: 'dealer.containers', label: t('navigation.containers'), icon: 'pi pi-box' },
]);

const pageTitle = computed(() => (
    route.meta.titleKey ? t(route.meta.titleKey) : (route.meta.title || '')
));

const dealerCompanyName = computed(() => auth.user?.dealer?.company_name || t('navigation.myAccount'));

function toggleHeaderMenu() {
    headerMenuOpen.value = ! headerMenuOpen.value;
}

function closeHeaderMenu() {
    headerMenuOpen.value = false;
}

function onDocumentClick(event) {
    if (! headerMenuOpen.value) {
        return;
    }

    if (headerMenuWrap.value && ! headerMenuWrap.value.contains(event.target)) {
        closeHeaderMenu();
    }
}

function onDocumentKeydown(event) {
    if (event.key === 'Escape') {
        closeHeaderMenu();
    }
}

function confirmLogout() {
    closeHeaderMenu();
    confirm.require({
        message: t('dealer.logoutPrompt'),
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

async function sendHeartbeat() {
    if (!auth.token) {
        return;
    }

    try {
        await api.post('/dealer/heartbeat');
    } catch {
        // ignore transient network errors; next interval retries
    }
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onDocumentKeydown);

    if (auth.token) {
        sendHeartbeat();
        heartbeatTimer = setInterval(sendHeartbeat, HEARTBEAT_MS);
    }
});

onUnmounted(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onDocumentKeydown);

    if (heartbeatTimer) {
        clearInterval(heartbeatTimer);
    }
});
</script>

<style scoped>
.dealer-shell {
    min-height: 100dvh;
    min-height: 100vh;
    display: grid;
    grid-template-columns: 17rem minmax(0, 1fr);
    background: var(--dealer-content-bg);
    overflow-x: clip;
}

.dealer-sidebar {
    background: var(--dealer-header-bg);
    color: var(--dealer-header-text);
    padding: 1.25rem 1rem;
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    position: sticky;
    top: 0;
    height: 100vh;
    z-index: 30;
    border-inline-end: 1px solid rgb(255 255 255 / 8%);
}

.header-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    min-width: 0;
}

.brand {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    min-width: 0;
}

.brand-logo-frame {
    width: 4.25rem;
    flex: 0 0 auto;
}

.brand-logo {
    width: 100%;
}

.brand-text {
    min-width: 0;
}

.brand h2 {
    margin: 0;
    font-size: 1.05rem;
    line-height: 1.2;
}

.brand-tagline {
    margin: 0.1rem 0 0;
    font-size: 0.68rem;
    font-weight: 500;
    letter-spacing: 0.03em;
    color: var(--dealer-header-muted);
    line-height: 1.2;
}

.brand-sub {
    margin: 0.15rem 0 0;
    font-size: 0.75rem;
    color: var(--dealer-header-muted);
    max-width: 12rem;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.header-menu-wrap {
    position: relative;
    flex-shrink: 0;
}

.header-menu-trigger {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    width: 2.65rem;
    height: 2.65rem;
    justify-content: center;
    padding: 0;
    border: 1px solid rgb(255 255 255 / 14%);
    border-radius: 999px;
    background: rgb(255 255 255 / 0.06);
    color: var(--dealer-header-text);
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease;
}

.header-menu-trigger:hover {
    background: var(--dealer-nav-hover);
    border-color: rgb(255 255 255 / 18%);
}

.header-menu-trigger__label {
    display: none;
}

.header-menu-trigger .pi-ellipsis-v {
    display: none;
}

.header-menu-panel {
    position: absolute;
    top: calc(100% + 0.55rem);
    inset-inline-end: 0;
    width: min(22rem, calc(100vw - 2rem));
    padding: 0.65rem;
    border: 1px solid rgb(255 255 255 / 0.1);
    border-radius: 16px;
    background: color-mix(in srgb, var(--dealer-header-bg) 92%, #0b1220 8%);
    box-shadow: 0 18px 40px rgb(15 23 42 / 0.28);
    backdrop-filter: blur(18px);
}

.header-menu-account {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
    padding: 0.15rem 0.15rem 0.5rem;
}

.header-menu-account__name {
    font-size: 0.88rem;
}

.header-menu-account__caption {
    font-size: 0.72rem;
    color: var(--dealer-header-muted);
}

.header-menu-divider {
    height: 1px;
    margin: 0.45rem 0;
    background: rgb(255 255 255 / 0.08);
}

.header-menu-link {
    width: 100%;
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.65rem 0.7rem;
    border: 0;
    border-radius: 12px;
    background: transparent;
    color: var(--dealer-header-text);
    text-decoration: none;
    font: inherit;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease;
}

.header-menu-link:hover {
    background: var(--dealer-nav-hover);
    color: #fff;
}

.header-menu-link--danger {
    color: #fecaca;
}

.header-menu-control {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.45rem 0.2rem;
}

.header-menu-control__label {
    font-size: 0.76rem;
    color: var(--dealer-header-muted);
    white-space: nowrap;
}

.header-menu-panel :deep(.locale-switcher) {
    gap: 0.35rem;
}

.header-menu-panel :deep(.locale-switcher__label) {
    display: none;
}

.header-menu-panel :deep(.locale-switcher__select) {
    min-height: 2rem;
    padding: 0.35rem 0.6rem;
    font-size: 0.78rem;
}

.nav {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
    width: 100%;
}

.nav-link {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    color: var(--dealer-header-text);
    text-decoration: none;
    justify-content: flex-start;
    padding: 0.8rem 0.9rem;
    border: 1px solid transparent;
    border-radius: 12px;
    font-size: 0.9rem;
    font-weight: 600;
    background: rgb(255 255 255 / 0.04);
    transition: background 0.12s ease, color 0.12s ease, border-color 0.12s ease;
}

.nav-link:hover {
    background: var(--dealer-nav-hover);
    color: #fff;
}

.nav-link.router-link-active {
    background: rgb(255 255 255 / 6%);
    color: #fff;
    border-color: rgb(255 255 255 / 5%);
}

.nav-link.router-link-active i { color: var(--verpex-cyan); }

.sidebar-account {
    margin-top: auto;
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.8rem;
    border: 1px solid rgb(255 255 255 / 9%);
    border-radius: 14px;
    background: rgb(255 255 255 / 5%);
}

.sidebar-account__avatar {
    width: 2.35rem;
    height: 2.35rem;
    display: grid;
    place-items: center;
    border-radius: 10px;
    background: rgb(255 255 255 / 10%);
}

.sidebar-account__copy {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
}

.sidebar-account__copy strong,
.sidebar-account__copy small {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.sidebar-account__copy strong { font-size: 0.8rem; }
.sidebar-account__copy small { color: var(--dealer-header-muted); font-size: 0.7rem; }

.nav-link i {
    font-size: 0.9rem;
    opacity: 0.9;
}

.content {
    min-width: 0;
    min-height: 100vh;
    padding: 0 2rem;
    background: var(--dealer-content-bg);
    display: flex;
    flex-direction: column;
}

.content-body {
    flex: 1;
    min-width: 0;
    width: 100%;
    max-width: 1440px;
    margin: 0 auto;
}

.content-header {
    width: 100%;
    max-width: 1440px;
    margin: 0 auto 1.25rem;
    min-height: 5.5rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding-inline: 1.25rem;
    border: 0;
    border-radius: 0 0 18px 18px;
    background: var(--verpex-blue);
}

.content-header__eyebrow {
    margin: 0 0 0.2rem;
    color: #b9eefa;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.12em;
}

.page-title {
    margin: 0;
    font-size: 1.45rem;
    font-weight: 750;
    color: #ffffff;
}

.content-header__account {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    color: #d8e6f6;
    font-size: 0.8rem;
}

.content-header__account i {
    width: 2.25rem;
    height: 2.25rem;
    display: grid;
    place-items: center;
    border-radius: 10px;
    color: #ffffff;
    background: rgb(255 255 255 / 10%);
}

.mobile-nav {
    display: none;
}

@media (max-width: 900px) {
    .dealer-shell {
        display: block;
    }

    .dealer-sidebar {
        position: sticky;
        height: auto;
        min-height: 4.5rem;
        padding: 0.65rem 1rem;
        flex-direction: row;
        align-items: center;
    }

    .dealer-sidebar .nav,
    .sidebar-account {
        display: none;
    }

    .header-top {
        width: 100%;
    }

    .content {
        min-height: calc(100vh - 4.5rem);
        padding: 0 1rem 6rem;
    }

    .content-header {
        min-height: 4.75rem;
        margin-bottom: 1rem;
    }

    .content-header__account,
    .brand-tagline,
    .brand-sub {
        display: none;
    }

    .page-title {
        font-size: 1.25rem;
    }

    .mobile-nav {
        position: fixed;
        z-index: 40;
        inset-inline: 0.75rem;
        bottom: max(0.75rem, env(safe-area-inset-bottom));
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        padding: 0.4rem;
        border: 1px solid var(--vs-border);
        border-radius: 18px;
        background: color-mix(in srgb, var(--vs-surface) 92%, transparent);
        box-shadow: 0 12px 36px rgb(15 23 42 / 18%);
        backdrop-filter: blur(18px);
    }

    .mobile-nav__link {
        min-height: 3.25rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.25rem;
        border-radius: 13px;
        color: var(--vs-text-muted);
        font-size: 0.68rem;
        font-weight: 650;
        text-decoration: none;
    }

    .mobile-nav__link.router-link-active {
        color: var(--verpex-cyan);
        background: color-mix(in srgb, var(--verpex-cyan) 10%, transparent);
    }

    .mobile-nav__link i { font-size: 1.05rem; }
}

@media (max-width: 480px) {
    .brand-logo-frame { width: 3.5rem; }
    .brand h2 { font-size: 0.9rem; }

    .header-menu-panel {
        position: fixed;
        top: 4.75rem;
        inset-inline: 1rem;
        width: auto;
    }
}

/* Verpex-style customer panel structure */
.dealer-shell {
    grid-template-columns: 17rem minmax(0, 1fr);
    grid-template-rows: 5rem minmax(0, 1fr);
}

.dealer-topbar {
    position: sticky;
    top: 0;
    z-index: 50;
    grid-column: 1 / -1;
    grid-row: 1;
    display: flex;
    align-items: center;
    min-height: 5rem;
    padding: 0.75rem 2rem;
    background: var(--verpex-ink);
    border-bottom: 1px solid rgb(255 255 255 / 7%);
}

.dealer-topbar .header-top { width: 100%; }
.dealer-topbar .brand-logo-frame { width: 4rem; }
.dealer-topbar .brand-sub { max-width: 20rem; }

.dealer-sidebar {
    grid-column: 1;
    grid-row: 2;
    top: 5rem;
    height: calc(100vh - 5rem);
    padding-top: 0;
}

.dealer-sidebar__cta {
    min-height: 3.1rem;
    margin: 1.1rem 1rem 0.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.65rem;
    border-radius: 999px;
    background: var(--verpex-cyan);
    color: #061615;
    font-size: 0.9rem;
    font-weight: 750;
    text-decoration: none;
    box-shadow: 0 10px 24px rgb(18 181 214 / 18%);
}

.dealer-sidebar .nav { padding: 0.75rem; }

.content {
    grid-column: 2;
    grid-row: 2;
    padding: 0;
}

.content-header {
    max-width: none;
    min-height: 10.5rem;
    margin: 0;
    padding: 2rem 2rem 3.5rem;
    border-radius: 0;
    background: linear-gradient(135deg, #28528f 0%, #244a82 100%);
}

.content-body {
    position: relative;
    z-index: 2;
    max-width: 1440px;
    width: calc(100% - 4rem);
    margin: -2.5rem auto 0;
}

@media (max-width: 900px) {
    .dealer-shell {
        display: grid;
        grid-template-columns: 1fr;
        grid-template-rows: 4.75rem minmax(0, 1fr);
    }

    .dealer-topbar {
        min-height: 4.75rem;
        padding: 0.65rem 1rem;
    }

    .dealer-sidebar { display: none; }

    .content {
        grid-column: 1;
        grid-row: 2;
        min-height: calc(100vh - 4.75rem);
        padding: 0 0 6rem;
    }

    .content-header {
        min-height: 8.75rem;
        padding: 1.35rem 1rem 2.5rem;
        border-radius: 0;
    }

    .content-body {
        width: calc(100% - 1.5rem);
        margin-top: -1.5rem;
    }
}
</style>
