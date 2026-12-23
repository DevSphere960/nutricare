<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Toasts from '@/Components/Toasts.vue';
import HeaderClock from '@/Components/HeaderClock.vue';
import { useT } from '@/lib/i18n';

const props = defineProps({
    title: String,
    crumbs: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => user.value?.role === 'admin');
const isRestaurant = computed(() => user.value?.role === 'restaurant');
const { t, locale } = useT();
const setLocale = (l) => router.put(route('restaurant.settings.locale'), { locale: l }, { preserveScroll: true, preserveState: false });
const homeRoute = computed(() => (isAdmin.value ? 'admin.dashboard' : isRestaurant.value ? 'restaurant.dashboard' : 'dashboard'));
const profileRoute = computed(() => (isRestaurant.value ? 'restaurant.settings' : 'profile.edit'));

const collapsed = ref(false);
const mobileOpen = ref(false);
onMounted(() => (collapsed.value = localStorage.getItem('nc.sidebar') === '1'));
const toggle = () => {
    collapsed.value = !collapsed.value;
    localStorage.setItem('nc.sidebar', collapsed.value ? '1' : '0');
};

const nav = computed(() => isRestaurant.value
    ? [
        { section: t('nav.section_menu') },
        { label: t('nav.overview'), icon: 'grid', route: 'restaurant.dashboard', match: 'restaurant.dashboard' },
        { label: t('nav.menu'), icon: 'utensils', route: 'restaurant.menu', match: ['restaurant.menu', 'restaurant.items.*'] },
        { label: t('nav.qr'), icon: 'qr', route: 'restaurant.qr.index', match: 'restaurant.qr.*' },
        { section: t('nav.section_account') },
        { label: t('nav.settings'), icon: 'settings', route: 'restaurant.settings', match: 'restaurant.settings' },
    ]
    : isAdmin.value
    ? [
        { section: 'Platform' },
        { label: 'Overview', icon: 'grid', route: 'admin.dashboard', match: 'admin.dashboard' },
        { label: 'Nutritionists', icon: 'stethoscope', route: 'admin.nutritionists.index', match: 'admin.nutritionists.*' },
        { label: 'Restaurants', icon: 'utensils', route: 'admin.restaurants.index', match: 'admin.restaurants.*' },
        { label: 'My Profile', icon: 'user', route: 'profile.edit', match: 'profile.*' },
        { section: 'Developers' },
        { label: 'API docs', icon: 'book', href: '/docs/api', external: true },
    ]
    : [
        { section: 'Clinic' },
        { label: 'Dashboard', icon: 'grid', route: 'dashboard', match: 'dashboard' },
        { label: 'Patients', icon: 'users', route: 'patients.index', match: 'patients.*' },
        { label: 'Messages', icon: 'chat', route: 'chat.index', match: 'chat.*', badge: page.props.unreadMessages },
        { label: 'Notifications', icon: 'bell', route: 'notifications.index', match: 'notifications.*' },
        { section: 'Account' },
        { label: 'My Profile', icon: 'user', route: 'profile.edit', match: 'profile.*' },
    ]);

const active = (m) => m && [].concat(m).some((p) => route().current(p));
const logout = () => router.post(route('logout'));
</script>

<template>
    <Head :title="title" />
    <div class="min-h-screen">
        <!-- Mobile top bar -->
        <div class="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-line bg-canvas/90 px-4 backdrop-blur lg:hidden">
            <button class="btn-icon btn-ghost" @click="mobileOpen = true"><Icon name="menu" /></button>
            <span class="flex items-center gap-2 text-[18px] font-bold"><span class="grid size-8 place-items-center rounded-[9px] bg-[image:var(--gradient-brand)] text-white"><Icon name="leaf" :size="17" :stroke="2.2" /></span>NutriCare</span>
            <Avatar :name="user.name" :src="user.avatar_url" :size="34" />
        </div>

        <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition-opacity duration-300" leave-active-class="transition-opacity duration-200">
            <div v-if="mobileOpen" class="fixed inset-0 z-40 bg-ink/40 lg:hidden" @click="mobileOpen = false" />
        </Transition>

        <!-- Sidebar -->
        <aside :class="['sidebar fixed inset-y-0 left-0 z-50 flex flex-col overflow-hidden text-white transition-[width,transform] duration-300 ease-[var(--ease-out-soft)]',
            collapsed ? 'lg:w-[84px]' : 'lg:w-[280px]', mobileOpen ? 'w-[290px] translate-x-0' : 'w-[290px] -translate-x-full lg:translate-x-0']">
            <div aria-hidden="true" class="drift pointer-events-none absolute -bottom-32 -left-24 size-[360px] rounded-full bg-[#3FA86F]/25 blur-3xl" />
            <div class="relative flex h-20 items-center justify-between gap-2 px-5">
                <Link :href="route(homeRoute)" class="flex min-w-0 items-center gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-[13px] bg-white/15 ring-1 ring-white/25 backdrop-blur"><Icon name="leaf" :size="23" :stroke="2.1" /></span>
                    <span v-show="!collapsed" class="truncate">
                        <span class="block text-[21px] font-bold tracking-[-0.02em]">NutriCare</span>
                        <span class="block text-[14px] font-medium text-white/65 -mt-0.5">{{ isAdmin ? 'Administration' : isRestaurant ? t('nav.workspace') : 'Clinic workspace' }}</span>
                    </span>
                </Link>
                <button v-show="!collapsed" class="hidden size-10 shrink-0 place-items-center rounded-[10px] text-white/70 transition-colors hover:bg-white/10 hover:text-white lg:grid" title="Collapse menu" @click="toggle"><Icon name="panel-left" :size="20" /></button>
            </div>

            <nav class="relative flex-1 overflow-y-auto px-4 pb-4 scrollbar-thin">
                <template v-for="(item, i) in nav" :key="i">
                    <template v-if="item.section">
                        <p v-if="!collapsed" :class="['mb-2 px-3 text-[13.5px] font-semibold text-white/55', i ? 'mt-7' : 'mt-3']">{{ item.section }}</p>
                        <div v-else-if="i" class="mx-2 my-4 border-t border-white/15" />
                    </template>
                    <component :is="item.external ? 'a' : Link" v-else :href="item.external ? item.href : route(item.route)" :target="item.external ? '_blank' : undefined"
                        :title="collapsed ? item.label : undefined"
                        :class="['group relative mb-1.5 flex h-[54px] items-center gap-3.5 rounded-[14px] px-4 text-[17px] font-semibold transition-all duration-200',
                            collapsed && 'justify-center px-0',
                            active(item.match) ? 'bg-white text-forest shadow-[0_10px_24px_-10px_rgb(0_0_0/0.45)]' : 'text-white/85 hover:translate-x-1 hover:bg-white/10 hover:text-white']">
                        <Icon :name="item.icon" :size="23" :class="['shrink-0 transition-transform duration-200 group-hover:scale-110', active(item.match) ? 'text-sea' : '']" />
                        <span v-show="!collapsed" class="flex-1 truncate">{{ item.label }}</span>
                        <Icon v-if="item.external && !collapsed" name="arrow-up-right" :size="16" class="opacity-60" />
                        <span v-if="item.badge" :class="['num pop grid h-7 min-w-7 place-items-center rounded-full bg-[#F59E0B] px-2 text-[14px] font-bold text-white', collapsed && 'absolute right-1 top-1 h-5 min-w-5 px-1 text-[11.5px]']">{{ item.badge }}</span>
                    </component>
                </template>
            </nav>

            <div class="relative border-t border-white/15 p-4">
                <button v-if="collapsed" class="mb-3 hidden h-11 w-full place-items-center rounded-[12px] text-white/75 hover:bg-white/10 hover:text-white lg:grid" title="Expand menu" @click="toggle"><Icon name="panel-left" :size="21" /></button>
                <div :class="['flex items-center gap-3 rounded-[14px] bg-white/10 p-2.5 ring-1 ring-white/10', collapsed && 'justify-center bg-transparent p-0 ring-0']">
                    <Link :href="route(profileRoute)" class="flex min-w-0 flex-1 items-center gap-3" :title="collapsed ? user.name : undefined">
                        <Avatar :name="user.restaurant?.name ?? user.name" :src="user.restaurant?.logo_url ?? user.avatar_url" :size="42" class="ring-2 ring-white/30" />
                        <span v-show="!collapsed" class="min-w-0">
                            <span class="block truncate text-[16px] font-semibold">{{ user.restaurant?.name ?? user.name }}</span>
                            <span class="block truncate text-[13.5px] text-white/60">{{ user.title || user.email }}</span>
                        </span>
                    </Link>
                    <button v-show="!collapsed" class="grid size-10 shrink-0 place-items-center rounded-[10px] text-white/70 transition-colors hover:bg-white/15 hover:text-white" :title="isRestaurant ? t('nav.sign_out') : 'Sign out'" @click="logout"><Icon name="logout" :size="20" /></button>
                </div>
            </div>
        </aside>

        <!-- Main -->
        <div :class="['transition-[padding] duration-300 ease-[var(--ease-out-soft)]', collapsed ? 'lg:pl-[84px]' : 'lg:pl-[280px]']">
            <header class="sticky top-0 z-20 hidden h-20 items-center justify-between gap-4 border-b border-line bg-canvas/85 px-10 backdrop-blur-md lg:flex">
                <nav class="flex min-w-0 items-center gap-2 text-[16px]">
                    <template v-for="(c, i) in crumbs" :key="i">
                        <Icon v-if="i" name="chevron-right" :size="17" class="text-faint" />
                        <Link v-if="c.href" :href="c.href" class="truncate font-medium text-muted hover:text-ink">{{ c.label }}</Link>
                        <span v-else class="truncate font-semibold text-ink">{{ c.label }}</span>
                    </template>
                </nav>
                <div class="flex items-center gap-3">
                    <slot name="actions" />
                    <div v-if="isRestaurant" class="seg" :aria-label="t('settings.language')">
                        <button v-for="l in ['tr', 'en']" :key="l" :class="['num uppercase', { on: locale === l }]" @click="setLocale(l)">{{ l }}</button>
                    </div>
                    <HeaderClock class="hidden xl:flex" />
                </div>
            </header>
            <div class="flex items-center justify-end gap-2 px-4 pt-4 lg:hidden"><slot name="actions" /></div>
            <main class="page-enter mx-auto max-w-[1440px] px-4 py-6 sm:px-6 lg:px-10 lg:py-9">
                <slot />
            </main>
        </div>
        <Toasts />
    </div>
</template>
