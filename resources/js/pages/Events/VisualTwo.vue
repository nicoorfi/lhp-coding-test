<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Building2, CalendarDays, ChevronDown, Clock, Dumbbell, Images, MapPin, Music, Network, PartyPopper, Presentation, RotateCcw, Tag, Ticket, Trophy, Users, Wrench } from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { Component } from 'vue';

interface EventUser {
    id: number;
    name: string;
}

interface EventItem {
    id: string;
    images: string[];
    type: string;
    status: string;
    title: string;
    description: string;
    location: string;
    timezone: string;
    starts_at: string | null;
    ends_at: string | null;
    is_past: boolean;
    user: EventUser | null;
}

interface EventCategory {
    label: string;
    type: string;
}

interface EventFilters {
    date: string | null;
    location: string | null;
}

interface LocationOption {
    label: string;
    value: string;
}

interface CategoryNavItem {
    active: boolean;
    icon: Component;
    label: string;
    type: string | null;
}

interface ListingCard {
    category: string;
    description: string;
    href: string;
    id: string;
    image: string | null;
    location: string;
    organizer: string;
    startsAt: string;
    status: string;
    statusLabel: string;
    title: string;
}

const props = defineProps<{
    activeType: string | null;
    categories: EventCategory[];
    events: EventItem[];
    filters: EventFilters;
    locationOptions: LocationOption[];
}>();

const filterForm = useForm({
    date: props.filters.date ?? '',
    location: props.filters.location ?? '',
});

const categoryTabs = ref<HTMLElement | null>(null);
const categoryPill = ref<HTMLElement | null>(null);
const pageSlide = ref<HTMLElement | null>(null);
const pageOne = ref<HTMLElement | null>(null);
const pageTwo = ref<HTMLElement | null>(null);
const selectedType = ref<string | null>(props.activeType);
const activePage = ref<'1' | '2'>('1');
const pageHeight = ref('0px');

const categoryIcons: Record<string, Component> = {
    concert: Music,
    conference: Presentation,
    exhibition: Images,
    festival: PartyPopper,
    meetup: Users,
    networking: Network,
    sports: Trophy,
    workshop: Wrench,
};

const typeLabel = (value: string): string => value.replaceAll('_', ' ');

const formatSchedule = (value: string | null, timezone: string): string => {
    if (! value) {
        return 'Date pending';
    }

    const date = new Date(value);
    const datePart = new Intl.DateTimeFormat('en-US', {
        day: 'numeric',
        month: 'short',
        timeZone: timezone,
        weekday: 'short',
    }).format(date);
    const timePart = new Intl.DateTimeFormat('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        timeZone: timezone,
        timeZoneName: 'short',
    }).format(date);

    return `${datePart} · ${timePart}`;
};

const organizerFor = (event: EventItem): string => event.user?.name ?? 'Independent organizer';

const statusClasses = (status: string): string =>
    ({
        draft: 'border-[#d2d4d7] bg-white text-[#666666]',
        published: 'border-[#5551ff] bg-[#e4e9ff] text-[#27272b]',
        sold_out: 'border-[#27272b] bg-[#27272b] text-white',
    })[status] ?? 'border-[#d2d4d7] bg-white text-[#666666]';

const categoryNav = computed<CategoryNavItem[]>(() => [
    {
        active: props.activeType === null,
        icon: Ticket,
        label: 'All events',
        type: null,
    },
    ...props.categories.map((category) => ({
        active: props.activeType === category.type,
        icon: categoryIcons[category.type] ?? Tag,
        label: category.label,
        type: category.type,
    })),
]);

const activeCategoryLabel = computed(() => props.categories.find((category) => category.type === props.activeType)?.label);

const pageHeading = computed(() => {
    if (! activeCategoryLabel.value) {
        return 'Events';
    }

    return `${activeCategoryLabel.value} events`;
});

const eventCards = (events: EventItem[]): ListingCard[] => events.slice(0, 4).map((event) => ({
    category: typeLabel(event.type),
    description: event.description,
    href: `/events/${event.id}`,
    id: event.id,
    image: event.images[0] ?? null,
    location: event.location,
    organizer: organizerFor(event),
    startsAt: formatSchedule(event.starts_at, event.timezone),
    status: event.status,
    statusLabel: event.status.replaceAll('_', ' '),
    title: event.title,
}));

const pageCards = ref<Record<'1' | '2', ListingCard[]>>({
    1: eventCards(props.events),
    2: [],
});

const activePageElement = (): HTMLElement | null => activePage.value === '1' ? pageOne.value : pageTwo.value;

const updatePageHeight = (): void => {
    const page = activePageElement();

    if (! page) {
        return;
    }

    pageHeight.value = `${page.scrollHeight}px`;
};

const setPageRef = (pageId: string, element: Element | null): void => {
    const page = element as HTMLElement | null;

    if (pageId === '1') {
        pageOne.value = page;

        return;
    }

    pageTwo.value = page;
};

const moveCategoryPill = (animate: boolean): void => {
    const bar = categoryTabs.value;
    const pill = categoryPill.value;
    const tab = bar?.querySelector<HTMLElement>('.t-tab[aria-selected="true"]') ?? bar?.querySelector<HTMLElement>('.t-tab');

    if (! tab || ! pill) {
        return;
    }

    if (! animate) {
        const prev = pill.style.transition;
        pill.style.transition = 'none';
        pill.style.transform = `translateX(${tab.offsetLeft}px)`;
        pill.style.width = `${tab.offsetWidth}px`;
        void pill.offsetWidth;
        pill.style.transition = prev;

        return;
    }

    pill.style.transform = `translateX(${tab.offsetLeft}px)`;
    pill.style.width = `${tab.offsetWidth}px`;
};

const handleResize = (): void => {
    moveCategoryPill(false);
    updatePageHeight();
};

const filterParams = (type: string | null = props.activeType): Record<string, string> => {
    const params: Record<string, string> = {};

    if (type) {
        params.type = type;
    }

    if (filterForm.date) {
        params.date = filterForm.date;
    }

    if (filterForm.location) {
        params.location = filterForm.location;
    }

    return params;
};

const selectCategory = (category: CategoryNavItem): void => {
    router.get('/events-visual-2', filterParams(category.type), {
        only: ['activeType', 'events', 'filters'],
        preserveState: true,
        preserveScroll: true,
    });
};

const submitFilters = (): void => {
    router.get('/events-visual-2', filterParams(), {
        only: ['activeType', 'events', 'filters'],
        preserveState: true,
        preserveScroll: true,
    });
};

onMounted(() => {
    nextTick(() => {
        moveCategoryPill(false);
        updatePageHeight();
    });
    window.addEventListener('resize', handleResize);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', handleResize);
});

watch(
    () => props.activeType,
    (activeType) => {
        selectedType.value = activeType;
        nextTick(() => moveCategoryPill(true));
    },
);

watch(
    () => props.filters,
    (filters) => {
        filterForm.date = filters.date ?? '';
        filterForm.location = filters.location ?? '';
    },
);

watch(
    () => props.events,
    (events) => {
        const nextPage = activePage.value === '1' ? '2' : '1';
        pageCards.value[nextPage] = eventCards(events);

        nextTick(() => {
            activePage.value = nextPage;
            nextTick(updatePageHeight);
        });
    },
);
</script>

<template>
    <Head :title="pageHeading" />

    <main class="min-h-screen bg-[#f7f7f8] text-[#27272b]">
        <section class="w-full px-4 py-5 sm:px-6 lg:px-8">
            <header class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h1 class="text-3xl leading-tight font-bold tracking-normal text-[#27272b] sm:text-4xl">
                        {{ pageHeading }}
                    </h1>
                    <p class="mt-2 text-sm font-medium text-[#666666]">
                        Upcoming events grouped by type.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <Link
                        href="/events-visual-2"
                        class="inline-flex h-10 items-center gap-2 rounded-full px-4 text-sm font-semibold text-[#7461d8] transition duration-200 hover:bg-[#e4e9ff]"
                    >
                        <RotateCcw class="h-4 w-4" />
                        Reset
                    </Link>
                    <label class="inline-flex h-10 items-center gap-2 rounded-full border border-[#d2d4d7] bg-white px-4 text-sm font-semibold text-[#27272b] transition duration-200 hover:border-[#5551ff]">
                        <Clock class="h-4 w-4" />
                        <input
                            v-model="filterForm.date"
                            type="date"
                            class="bg-transparent text-sm font-semibold outline-none"
                            @change="submitFilters"
                        />
                    </label>
                    <button type="button" class="inline-flex h-10 items-center gap-2 rounded-full bg-[#7461d8] px-5 text-sm font-semibold text-white transition duration-200 hover:bg-[#5551ff]">
                        <Building2 class="h-4 w-4" />
                        All statuses
                        <ChevronDown class="h-4 w-4" />
                    </button>
                    <label class="inline-flex h-10 items-center gap-2 rounded-full bg-[#7461d8] px-5 text-sm font-semibold text-white transition duration-200 hover:bg-[#5551ff]">
                        <MapPin class="h-4 w-4" />
                        <select
                            v-model="filterForm.location"
                            class="bg-transparent text-sm font-semibold text-white outline-none"
                            @change="submitFilters"
                        >
                            <option class="text-[#27272b]" value="">All locations</option>
                            <option
                                v-for="option in locationOptions"
                                :key="option.value"
                                class="text-[#27272b]"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                        <ChevronDown class="h-4 w-4" />
                    </label>
                </div>
            </header>

            <nav class="-mx-4 mt-8 border-b border-[#d9dade] px-4 pb-5 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8" aria-label="Event categories">
                <div class="overflow-x-auto">
                    <div ref="categoryTabs" class="t-tabs min-w-max" role="tablist">
                        <span ref="categoryPill" class="t-tabs-pill" aria-hidden="true"></span>
                        <button
                            v-for="category in categoryNav"
                            :key="category.type ?? 'all'"
                            type="button"
                            class="t-tab inline-flex items-center gap-2 whitespace-nowrap text-xs font-semibold capitalize"
                            role="tab"
                            :aria-selected="selectedType === category.type ? 'true' : 'false'"
                            @click="selectCategory(category)"
                        >
                            <component :is="category.icon" class="h-4 w-4" />
                            <span>{{ category.label }}</span>
                        </button>
                    </div>
                </div>
            </nav>

            <div
                ref="pageSlide"
                class="t-page-slide mt-7"
                :data-page="activePage"
                :style="{ minHeight: pageHeight }"
            >
                <section
                    v-for="pageId in ['1', '2']"
                    :key="pageId"
                    :ref="(element) => setPageRef(pageId, element as Element | null)"
                    class="t-page"
                    :data-page-id="pageId"
                >
                    <div v-if="pageCards[pageId as '1' | '2'].length > 0" class="grid grid-cols-1 gap-x-8 gap-y-10 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                        <Link
                            v-for="card in pageCards[pageId as '1' | '2']"
                            :key="card.id"
                            :href="card.href"
                            class="group block min-w-0"
                        >
                            <article class="min-w-0">
                                <div class="relative aspect-[1.9/1] overflow-hidden rounded-lg bg-white">
                                    <img
                                        v-if="card.image"
                                        :src="card.image"
                                        :alt="card.title"
                                        class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]"
                                        loading="lazy"
                                    />
                                    <div v-else class="flex h-full w-full items-center justify-center bg-[#e4e9ff]">
                                        <Tag class="h-10 w-10 text-[#5551ff]" />
                                    </div>
                                    <div class="absolute top-4 left-4 inline-flex items-center gap-2 rounded-full bg-white/90 px-3 py-1 text-xs font-bold capitalize text-[#27272b]">
                                        <Tag class="h-3.5 w-3.5 text-[#7461d8]" />
                                        {{ card.category }}
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <div class="mb-3 flex flex-wrap items-center gap-2">
                                        <span class="rounded-full border px-3 py-1 text-xs font-semibold capitalize" :class="statusClasses(card.status)">
                                            {{ card.statusLabel }}
                                        </span>
                                        <span class="text-xs font-semibold text-[#777777]">{{ card.organizer }}</span>
                                    </div>

                                    <h2 class="line-clamp-2 text-xl leading-tight font-bold tracking-normal text-[#27272b]">
                                        {{ card.title }}
                                    </h2>
                                    <div class="mt-3 flex items-center gap-2 text-sm font-medium text-[#777777]">
                                        <CalendarDays class="h-4 w-4 shrink-0" />
                                        <span class="truncate">{{ card.startsAt }}</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-2 text-sm font-medium text-[#777777]">
                                        <MapPin class="h-4 w-4 shrink-0" />
                                        <span class="truncate">{{ card.location }}</span>
                                    </div>
                                    <p class="mt-2 line-clamp-2 text-sm leading-6 text-[#666666]">{{ card.description }}</p>
                                </div>
                            </article>
                        </Link>
                    </div>

                    <div v-else class="rounded-lg border border-[#e4e7ed] bg-white p-8 text-center">
                        <Dumbbell class="mx-auto h-8 w-8 text-[#7461d8]" />
                        <h2 class="mt-4 text-xl font-bold text-[#27272b]">No upcoming records found</h2>
                        <p class="mt-2 text-sm text-[#666666]">Choose another event category from the top navigation.</p>
                    </div>
                </section>
            </div>
        </section>
    </main>
</template>
