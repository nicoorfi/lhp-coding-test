<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, Clock, MapPin, Ticket } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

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

interface EventTone {
    accent: string;
    ring: string;
    wash: string;
    surface: string;
    text: string;
}

type TimelineRow =
    | {
        id: 'today';
        kind: 'today';
    }
    | {
        id: string;
        event: EventItem;
        kind: 'event';
    };

const props = defineProps<{
    events: EventItem[];
    pastCount: number;
    today: string;
    upcomingCount: number;
}>();

const futureEvents = computed(() => props.events.filter((event) => !event.is_past));
const pastEvents = computed(() => props.events.filter((event) => event.is_past));
const initialSelectedId = (): string | null => pastEvents.value[0]?.id ?? futureEvents.value.at(-1)?.id ?? props.events[0]?.id ?? null;
const selectedId = ref(initialSelectedId());
const detailPanel = ref<HTMLElement | null>(null);
const displayedEvent = ref<EventItem | null>(props.events.find((event) => event.id === selectedId.value) ?? props.events[0] ?? null);
const detailSwapState = ref('');
let observer: IntersectionObserver | null = null;
let detailSwapTimer: ReturnType<typeof setTimeout> | null = null;

const selectedEvent = computed(() => props.events.find((event) => event.id === selectedId.value) ?? props.events[0] ?? null);

const timelineRows = computed<TimelineRow[]>(() => [
    ...futureEvents.value.map((event) => ({
        event,
        id: event.id,
        kind: 'event' as const,
    })),
    {
        id: 'today',
        kind: 'today' as const,
    },
    ...pastEvents.value.map((event) => ({
        event,
        id: event.id,
        kind: 'event' as const,
    })),
]);

const visibleCount = computed(() => props.events.length.toLocaleString());

const todayLabel = computed(() => new Intl.DateTimeFormat(undefined, {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
}).format(new Date(props.today)));

const formatDate = (value: string | null, timezone = 'UTC'): string => {
    if (!value) {
        return 'Date pending';
    }

    return new Intl.DateTimeFormat(undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        timeZone: timezone,
    }).format(new Date(value));
};

const formatTime = (value: string | null, timezone = 'UTC'): string => {
    if (!value) {
        return 'Time pending';
    }

    return new Intl.DateTimeFormat(undefined, {
        hour: 'numeric',
        minute: '2-digit',
        timeZone: timezone,
        timeZoneName: 'short',
    }).format(new Date(value));
};

const typeLabel = (value: string): string => value.replaceAll('_', ' ');

const statusClasses = (status: string): string =>
    ({
        published: 'border-[#5551ff] bg-[#e4e9ff] text-[#27272b]',
        sold_out: 'border-[#27272b] bg-[#27272b] text-white',
        draft: 'border-[#d2d4d7] bg-white text-[#666666]',
    })[status] ?? 'border-[#d2d4d7] bg-white text-[#666666]';

const eventTone = (type?: string): EventTone =>
    ({
        concert: {
            accent: '#5551ff',
            ring: 'rgba(85, 81, 255, 0.22)',
            wash: 'rgba(228, 233, 255, 0.64)',
            surface: 'linear-gradient(135deg, #e4e9ff 0%, #ffffff 100%)',
            text: '#27272b',
        },
        conference: {
            accent: '#007aff',
            ring: 'rgba(0, 122, 255, 0.22)',
            wash: 'rgba(229, 244, 255, 0.68)',
            surface: 'linear-gradient(135deg, #dceeff 0%, #ffffff 100%)',
            text: '#27272b',
        },
        meetup: {
            accent: '#2d2d2d',
            ring: 'rgba(45, 45, 45, 0.2)',
            wash: 'rgba(239, 239, 239, 0.75)',
            surface: 'linear-gradient(135deg, #27272b 0%, #666666 100%)',
            text: '#ffffff',
        },
        workshop: {
            accent: '#666666',
            ring: 'rgba(102, 102, 102, 0.22)',
            wash: 'rgba(239, 239, 239, 0.7)',
            surface: 'linear-gradient(135deg, #d2d4d7 0%, #ffffff 100%)',
            text: '#27272b',
        },
        festival: {
            accent: '#f7c8ed',
            ring: 'rgba(247, 200, 237, 0.5)',
            wash: 'rgba(247, 200, 237, 0.32)',
            surface: 'linear-gradient(135deg, #f7c8ed 0%, #e4e9ff 100%)',
            text: '#27272b',
        },
        sports: {
            accent: '#27272b',
            ring: 'rgba(39, 39, 43, 0.24)',
            wash: 'rgba(228, 231, 237, 0.58)',
            surface: 'linear-gradient(135deg, #27272b 0%, #000000 100%)',
            text: '#ffffff',
        },
        networking: {
            accent: '#5551ff',
            ring: 'rgba(85, 81, 255, 0.18)',
            wash: 'rgba(228, 233, 255, 0.52)',
            surface: 'linear-gradient(135deg, #5551ff 0%, #e4e9ff 100%)',
            text: '#ffffff',
        },
        exhibition: {
            accent: '#007aff',
            ring: 'rgba(0, 122, 255, 0.2)',
            wash: 'rgba(228, 231, 237, 0.64)',
            surface: 'linear-gradient(135deg, #007aff 0%, #e4e9ff 100%)',
            text: '#ffffff',
        },
    })[type ?? ''] ?? {
        accent: '#5551ff',
        ring: 'rgba(85, 81, 255, 0.22)',
        wash: 'rgba(228, 233, 255, 0.64)',
        surface: 'linear-gradient(135deg, #e4e9ff 0%, #ffffff 100%)',
        text: '#27272b',
    };

const eventAccent = (event: EventItem): string => event.is_past ? '#bdbdbd' : eventTone(event.type).accent;

const eventSurface = (event: EventItem): string => event.is_past
    ? 'linear-gradient(135deg, #e4e7ed 0%, #ffffff 100%)'
    : eventTone(event.type).surface;

const eventCardStyle = (event: EventItem, selected: boolean): Record<string, string> => {
    const tone = eventTone(event.type);

    if (event.is_past && !selected) {
        return {
            backgroundColor: '#f7f7f8',
            borderColor: '#e4e7ed',
        };
    }

    if (!selected) {
        return {};
    }

    if (event.is_past) {
        return {
            backgroundColor: '#f1f1f2',
            borderColor: '#bdbdbd',
            boxShadow: '0 0 0 2px rgba(189, 189, 189, 0.35)',
        };
    }

    return {
        backgroundColor: tone.wash,
        borderColor: tone.accent,
        boxShadow: `0 0 0 2px ${tone.ring}`,
    };
};

const detailTone = computed(() => eventTone(displayedEvent.value?.type));

const detailAccent = computed(() => {
    if (displayedEvent.value?.is_past) {
        return '#d2d4d7';
    }

    return detailTone.value.text === '#ffffff' ? '#e4e9ff' : detailTone.value.accent;
});

const detailSurface = computed(() => displayedEvent.value?.is_past
    ? 'linear-gradient(135deg, #d2d4d7 0%, #ffffff 100%)'
    : detailTone.value.surface);

const textSwapDuration = (): number => {
    const value = getComputedStyle(document.documentElement).getPropertyValue('--text-swap-dur').trim();

    if (value.endsWith('ms')) {
        return parseFloat(value);
    }

    if (value.endsWith('s')) {
        return parseFloat(value) * 1000;
    }

    return parseFloat(value) || 150;
};

watch(
    () => props.events,
    () => {
        selectedId.value = initialSelectedId();
        displayedEvent.value = props.events.find((event) => event.id === selectedId.value) ?? props.events[0] ?? null;
    },
);

watch(selectedEvent, (event) => {
    if (!event) {
        displayedEvent.value = null;

        return;
    }

    if (!displayedEvent.value || displayedEvent.value.id === event.id) {
        displayedEvent.value = event;

        return;
    }

    if (detailSwapTimer) {
        clearTimeout(detailSwapTimer);
    }

    detailSwapState.value = 'is-exit';
    detailSwapTimer = setTimeout(() => {
        displayedEvent.value = event;
        detailSwapState.value = 'is-enter-start';

        requestAnimationFrame(() => {
            if (detailPanel.value) {
                void detailPanel.value.offsetHeight;
            }

            detailSwapState.value = '';
        });
    }, textSwapDuration());
});

onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => {
            const visibleEntry = entries
                .filter((entry) => entry.isIntersecting)
                .sort((a, b) => {
                    const center = window.innerHeight * 0.45;

                    return Math.abs(a.boundingClientRect.top - center) - Math.abs(b.boundingClientRect.top - center);
                })[0];

            if (!visibleEntry) {
                return;
            }

            selectedId.value = visibleEntry.target.getAttribute('data-event-id');
        },
        {
            rootMargin: '-35% 0px -45% 0px',
            threshold: 0.2,
        },
    );

    document.querySelectorAll<HTMLElement>('[data-event-id]').forEach((element) => observer?.observe(element));

    requestAnimationFrame(() => {
        document.querySelector<HTMLElement>('[data-today-marker]')?.scrollIntoView({
            block: 'center',
        });
    });
});

onBeforeUnmount(() => {
    observer?.disconnect();

    if (detailSwapTimer) {
        clearTimeout(detailSwapTimer);
    }
});
</script>

<template>
    <Head title="Event Timeline" />

    <main class="min-h-screen bg-white text-[#000000]">
        <section class="mx-auto flex w-full max-w-[1200px] flex-col gap-10 px-5 py-8 md:px-8 lg:py-12">
            <header class="flex flex-col gap-6 border-b border-[#e4e7ed] pb-8 lg:mr-[452px] lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <p class="mb-4 text-xs font-semibold uppercase tracking-normal text-[#27272b]">Timeline centered on today</p>
                    <h1 class="max-w-3xl text-4xl leading-tight font-semibold tracking-normal text-[#000000] md:text-6xl">
                        Browse past and future events on a moving
                        <span class="text-[#a95ef8]">timeline</span>.
                    </h1>
                </div>

                <div class="flex flex-wrap gap-3">
                    <span class="whitespace-nowrap rounded-full border border-[#d2d4d7] bg-white px-5 py-3 text-sm font-medium text-[#27272b]">
                        {{ visibleCount }} events
                    </span>
                    <span class="whitespace-nowrap rounded-full border border-[#d2d4d7] bg-white px-5 py-3 text-sm font-medium text-[#666666]">
                        {{ upcomingCount }} upcoming · {{ pastCount }} past
                    </span>
                    <Link
                        href="/events"
                        class="whitespace-nowrap rounded-full bg-[#27272b] px-5 py-3 text-sm font-semibold text-white transition duration-200 hover:bg-[#000000]"
                    >
                        Table view
                    </Link>
                </div>
            </header>

            <div v-if="events.length > 0" class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_420px] lg:items-start">
                <div class="relative">
                    <div class="absolute top-0 bottom-0 left-4 hidden w-px bg-[#d2d4d7] md:block"></div>

                    <div class="flex flex-col gap-5">
                        <template v-for="row in timelineRows" :key="row.id">
                            <div
                                v-if="row.kind === 'today'"
                                class="relative scroll-mt-32 md:ml-10"
                                data-today-marker
                            >
                                <div class="absolute top-1/2 -left-[45px] hidden h-5 w-5 -translate-y-1/2 rounded-full border-4 border-white bg-[#000000] md:block"></div>
                                <div class="rounded-full border border-[#000000] bg-white px-5 py-3 text-sm font-semibold text-[#000000]">
                                    Today · {{ todayLabel }}
                                </div>
                            </div>

                            <article
                                v-else
                                :data-event-id="row.event.id"
                                :aria-current="selectedEvent?.id === row.event.id ? 'true' : undefined"
                                class="group relative grid scroll-mt-32 gap-4 overflow-hidden rounded-xl border border-[#e4e7ed] bg-white p-4 transition duration-200 hover:border-[#5551ff] md:ml-10 md:grid-cols-[150px_minmax(0,1fr)] md:p-5"
                                :class="{ 'grayscale': row.event.is_past }"
                                :style="eventCardStyle(row.event, selectedEvent?.id === row.event.id)"
                                @click="selectedId = row.event.id"
                            >
                                <div
                                    v-if="selectedEvent?.id === row.event.id"
                                    class="absolute top-0 bottom-0 left-0 w-1"
                                    :style="{ backgroundColor: eventAccent(row.event) }"
                                ></div>

                                <button
                                    type="button"
                                    class="absolute top-5 -left-[47px] hidden rounded-full border-4 border-white transition duration-200 group-hover:scale-125 md:block"
                                    :class="selectedEvent?.id === row.event.id ? 'h-6 w-6 -translate-x-1' : 'h-4 w-4'"
                                    :style="{ backgroundColor: eventAccent(row.event) }"
                                    :aria-label="`Select ${row.event.title}`"
                                ></button>

                                <div class="relative flex h-36 items-end overflow-hidden rounded-xl p-3">
                                    <img
                                        v-if="row.event.images[0]"
                                        :src="row.event.images[0]"
                                        :alt="row.event.title"
                                        class="absolute inset-0 h-full w-full object-cover"
                                        loading="lazy"
                                    />
                                    <div
                                        v-else
                                        class="absolute inset-0"
                                        :style="{ background: eventSurface(row.event) }"
                                    ></div>
                                    <div class="absolute inset-0 bg-[#000000]/10"></div>
                                    <div
                                        class="relative w-full rounded-lg bg-white/90 p-3 text-xs font-semibold"
                                        :style="{ color: eventAccent(row.event) }"
                                    >
                                        {{ typeLabel(row.event.type) }}
                                    </div>
                                </div>

                                <div class="flex min-w-0 flex-col gap-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            v-if="selectedEvent?.id === row.event.id"
                                            class="rounded-full px-3 py-1 text-xs font-semibold"
                                            :style="{ backgroundColor: eventAccent(row.event), color: row.event.is_past ? '#27272b' : eventTone(row.event.type).text }"
                                        >
                                            Selected
                                        </span>
                                        <span
                                            v-if="row.event.is_past"
                                            class="rounded-full border border-[#d2d4d7] bg-white px-3 py-1 text-xs font-semibold text-[#666666]"
                                        >
                                            Past
                                        </span>
                                        <span class="rounded-full border px-3 py-1 text-xs font-semibold" :class="statusClasses(row.event.status)">
                                            {{ row.event.status.replaceAll('_', ' ') }}
                                        </span>
                                        <span class="text-sm text-[#666666]">{{ row.event.user?.name ?? 'Independent organizer' }}</span>
                                    </div>

                                    <div>
                                        <h2 class="text-2xl leading-tight font-semibold tracking-normal text-[#000000]">{{ row.event.title }}</h2>
                                        <p class="mt-2 line-clamp-2 text-sm leading-6 text-[#2d2d2d]">{{ row.event.description }}</p>
                                    </div>

                                    <div class="grid gap-2 text-sm text-[#666666] sm:grid-cols-2">
                                        <div class="flex items-center gap-2">
                                            <CalendarDays class="h-4 w-4" :style="{ color: eventAccent(row.event) }" />
                                            <span>{{ formatDate(row.event.starts_at, row.event.timezone) }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <MapPin class="h-4 w-4" :style="{ color: eventAccent(row.event) }" />
                                            <span class="truncate">{{ row.event.location }}</span>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>
                </div>

                <aside class="lg:relative">
                    <div class="rounded-xl bg-[#27272b] p-5 text-white lg:fixed lg:top-24 lg:right-8 lg:max-h-[calc(100vh-7rem)] lg:w-[420px] lg:overflow-y-auto">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="overflow-hidden rounded-xl">
                                <img
                                    v-if="displayedEvent?.images[0]"
                                    :src="displayedEvent.images[0]"
                                    :alt="displayedEvent.title"
                                    class="h-36 w-full object-cover"
                                />
                                <div v-else class="h-36" :style="{ background: detailSurface }"></div>
                            </div>
                            <div class="overflow-hidden rounded-xl bg-[#ffffff]">
                                <img
                                    v-if="displayedEvent?.images[1]"
                                    :src="displayedEvent.images[1]"
                                    :alt="`${displayedEvent.title} secondary image`"
                                    class="h-36 w-full object-cover"
                                />
                            </div>
                        </div>

                        <div
                            v-if="displayedEvent"
                            ref="detailPanel"
                            class="t-text-swap w-full"
                            :class="detailSwapState"
                        >
                            <div class="mt-6 flex flex-col gap-5">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-normal" :style="{ color: detailAccent }">Event details</p>
                                    <h2 class="mt-3 text-3xl leading-tight font-semibold tracking-normal">{{ displayedEvent.title }}</h2>
                                    <p class="mt-4 text-sm leading-6 text-white/80">{{ displayedEvent.description }}</p>
                                </div>

                                <div class="grid gap-3 text-sm">
                                    <div class="flex gap-3 rounded-xl border border-white/15 p-4">
                                        <CalendarDays class="mt-0.5 h-5 w-5" :style="{ color: detailAccent }" />
                                        <div>
                                            <p class="font-semibold">{{ formatDate(displayedEvent.starts_at, displayedEvent.timezone) }}</p>
                                            <p class="text-white/65">{{ formatTime(displayedEvent.starts_at, displayedEvent.timezone) }}</p>
                                        </div>
                                    </div>

                                    <div class="flex gap-3 rounded-xl border border-white/15 p-4">
                                        <MapPin class="mt-0.5 h-5 w-5" :style="{ color: detailAccent }" />
                                        <div>
                                            <p class="font-semibold">{{ displayedEvent.location }}</p>
                                            <p class="text-white/65">Readable address placeholder</p>
                                        </div>
                                    </div>

                                    <div class="flex gap-3 rounded-xl border border-white/15 p-4">
                                        <Clock class="mt-0.5 h-5 w-5" :style="{ color: detailAccent }" />
                                        <div>
                                            <p class="font-semibold">{{ formatTime(displayedEvent.starts_at, displayedEvent.timezone) }}</p>
                                            <p class="text-white/65">Ends {{ formatTime(displayedEvent.ends_at, displayedEvent.timezone) }}</p>
                                        </div>
                                    </div>

                                    <div class="flex gap-3 rounded-xl border border-white/15 p-4">
                                        <Ticket class="mt-0.5 h-5 w-5" :style="{ color: detailAccent }" />
                                        <div>
                                            <p class="font-semibold">{{ typeLabel(displayedEvent.type) }}</p>
                                            <p class="text-white/65">{{ displayedEvent.status.replaceAll('_', ' ') }}</p>
                                        </div>
                                    </div>
                                </div>

                                <Link
                                    :href="`/events/${displayedEvent.id}`"
                                    class="inline-flex h-12 items-center justify-center rounded-full bg-white px-6 text-sm font-semibold text-[#27272b] transition duration-200 hover:bg-[#e4e9ff]"
                                >
                                    Open full record
                                </Link>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>

            <div v-else class="rounded-xl border border-[#e4e7ed] bg-[#e4e9ff] p-8 text-center">
                <h2 class="text-2xl font-semibold tracking-normal">No upcoming events found</h2>
                <p class="mt-2 text-sm text-[#666666]">The timeline will appear once event records are available.</p>
            </div>
        </section>
    </main>
</template>
