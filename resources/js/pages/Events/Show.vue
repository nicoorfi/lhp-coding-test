<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

interface EventAttendee {
    id: number;
    name: string;
    email: string;
}

interface EventDetail {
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
    attendees_count?: number;
    attendees?: EventAttendee[];
}

const props = defineProps<{ event: EventDetail }>();

const form = useForm({
    name: '',
    email: '',
});

const formatDateTime = (value: string | null, timezone: string): string => {
    if (! value) {
        return 'Date pending';
    }

    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: timezone,
    }).format(new Date(value));
};

const submitAttendance = (): void => {
    form.post(`/events/${props.event.id}/attendees`, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head :title="event.title" />

    <main class="min-h-screen bg-[#f7f7f8] text-[#27272b]">
        <section class="mx-auto flex w-full max-w-5xl flex-col gap-8 px-4 py-6 sm:px-6 lg:px-8">
            <Link href="/events" class="text-sm font-semibold text-[#5551ff] hover:underline">Back to events</Link>

            <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
                <article class="min-w-0">
                    <div class="overflow-hidden rounded-lg bg-white">
                        <img
                            v-if="event.images[0]"
                            :src="event.images[0]"
                            :alt="event.title"
                            class="h-72 w-full object-cover"
                        />
                    </div>

                    <div class="mt-6">
                        <div class="mb-3 flex flex-wrap gap-2">
                            <span class="rounded-full border border-[#d2d4d7] bg-white px-3 py-1 text-xs font-semibold capitalize text-[#666666]">
                                {{ event.type }}
                            </span>
                            <span class="rounded-full border border-[#5551ff] bg-[#e4e9ff] px-3 py-1 text-xs font-semibold capitalize text-[#27272b]">
                                {{ event.status.replaceAll('_', ' ') }}
                            </span>
                        </div>

                        <h1 class="text-4xl leading-tight font-bold tracking-normal text-[#27272b]">{{ event.title }}</h1>
                        <p class="mt-4 text-base leading-7 text-[#666666]">{{ event.description }}</p>

                        <dl class="mt-6 grid gap-4 text-sm text-[#666666] sm:grid-cols-2">
                            <div class="rounded-lg border border-[#e4e7ed] bg-white p-4">
                                <dt class="font-semibold text-[#27272b]">When</dt>
                                <dd class="mt-1">{{ formatDateTime(event.starts_at, event.timezone) }} · {{ event.timezone }}</dd>
                            </div>
                            <div class="rounded-lg border border-[#e4e7ed] bg-white p-4">
                                <dt class="font-semibold text-[#27272b]">Where</dt>
                                <dd class="mt-1">{{ event.location || 'Location pending' }}</dd>
                            </div>
                        </dl>
                    </div>
                </article>

                <aside class="flex flex-col gap-5">
                    <form class="rounded-lg border border-[#e4e7ed] bg-white p-5" @submit.prevent="submitAttendance">
                        <h2 class="text-xl font-bold text-[#27272b]">Attend this event</h2>
                        <p class="mt-1 text-sm text-[#666666]">{{ event.attendees_count ?? 0 }} people interested</p>

                        <div class="mt-5 flex flex-col gap-4">
                            <label class="flex flex-col gap-1 text-sm font-semibold text-[#27272b]">
                                Name
                                <input
                                    v-model="form.name"
                                    type="text"
                                    class="h-10 rounded-lg border border-[#d2d4d7] bg-white px-3 text-sm font-normal"
                                />
                                <span v-if="form.errors.name" class="text-xs font-medium text-red-600">{{ form.errors.name }}</span>
                            </label>

                            <label class="flex flex-col gap-1 text-sm font-semibold text-[#27272b]">
                                Email
                                <input
                                    v-model="form.email"
                                    type="email"
                                    class="h-10 rounded-lg border border-[#d2d4d7] bg-white px-3 text-sm font-normal"
                                />
                                <span v-if="form.errors.email" class="text-xs font-medium text-red-600">{{ form.errors.email }}</span>
                            </label>

                            <button
                                type="submit"
                                class="inline-flex h-10 items-center justify-center rounded-full bg-[#27272b] px-5 text-sm font-semibold text-white transition duration-200 hover:bg-black disabled:opacity-60"
                                :disabled="form.processing"
                            >
                                Join attendee list
                            </button>
                        </div>
                    </form>

                    <section class="rounded-lg border border-[#e4e7ed] bg-white p-5">
                        <h2 class="text-xl font-bold text-[#27272b]">Attendees</h2>

                        <div v-if="event.attendees?.length" class="mt-4 flex flex-col divide-y divide-[#e4e7ed]">
                            <div v-for="attendee in event.attendees" :key="attendee.id" class="py-3">
                                <p class="font-semibold text-[#27272b]">{{ attendee.name }}</p>
                                <p class="text-sm text-[#666666]">{{ attendee.email }}</p>
                            </div>
                        </div>

                        <p v-else class="mt-4 text-sm text-[#666666]">No attendees yet.</p>
                    </section>
                </aside>
            </div>
        </section>
    </main>
</template>
