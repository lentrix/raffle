<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import DangerButton from '@/Components/DangerButton.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {
    isMuted,
    playFanfare,
    setMuted,
    startDrumRoll,
    stopDrumRoll,
} from '@/utils/drawSounds';
import { formatPeso, pluralize } from '@/utils/format';
import { deleteJson, postJson } from '@/utils/http';
import { Head, Link, router } from '@inertiajs/vue3';
import confetti from 'canvas-confetti';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    raffle: { type: Object, required: true },
    prizes: { type: Array, required: true },
    recentWinners: { type: Array, required: true },
    counts: { type: Object, required: true },
    namePools: { type: Object, required: true },
});

// How long names flash at full speed, then the delays (ms) of the slowdown.
const SPIN_MS = 3200;
const SPIN_INTERVAL_MS = 60;
const SLOWDOWN_MS = [90, 120, 160, 210, 270, 340, 430];

const remaining = (prize) => prize.quantity - prize.won_draws_count;

// ---- Prize selection -----------------------------------------------------

const firstOpenPrize = () => props.prizes.find((prize) => remaining(prize) > 0);

const selectedPrizeId = ref((firstOpenPrize() ?? props.prizes[0])?.id ?? null);

const selectedPrize = computed(
    () => props.prizes.find((prize) => prize.id === selectedPrizeId.value) ?? null,
);
const selectedIndex = computed(() =>
    props.prizes.findIndex((prize) => prize.id === selectedPrizeId.value),
);
const prizeComplete = computed(
    () => selectedPrize.value !== null && remaining(selectedPrize.value) <= 0,
);
const allPrizesComplete = computed(
    () => props.prizes.length > 0 && props.prizes.every((prize) => remaining(prize) <= 0),
);

// The next prize in drawing order that still needs winners (wrapping around).
const nextOpenPrize = computed(() => {
    const count = props.prizes.length;

    for (let step = 1; step <= count; step++) {
        const prize = props.prizes[(selectedIndex.value + step) % count];

        if (remaining(prize) > 0) {
            return prize;
        }
    }

    return null;
});

const selectPrize = (id) => {
    if (phase.value === 'drawing') {
        return;
    }

    selectedPrizeId.value = id;
    resetStage();
};

const stepPrize = (offset) => {
    const target = selectedIndex.value + offset;

    if (target >= 0 && target < props.prizes.length) {
        selectPrize(props.prizes[target].id);
    }
};

// ---- Entry pool ----------------------------------------------------------

const pool = ref('non-winning');
const includeDisqualified = ref(false);

// The pool values are what the server expects ('non-winning' / 'all'); the
// counts and name lists are keyed 'nonWinning' / 'all', with the suffix
// 'WithDisqualified' when disqualified entries are included.
const baseKey = computed(() => (pool.value === 'all' ? 'all' : 'nonWinning'));
const keySuffix = computed(() => (includeDisqualified.value ? 'WithDisqualified' : ''));

const nonWinningCount = computed(() => props.counts[`nonWinning${keySuffix.value}`]);
const allCount = computed(() => props.counts[`all${keySuffix.value}`]);
const eligibleCount = computed(() =>
    pool.value === 'all' ? allCount.value : nonWinningCount.value,
);
const onlyDisqualifiedLeft = computed(
    () => eligibleCount.value === 0 && props.counts[`${baseKey.value}WithDisqualified`] > 0,
);

const flashNames = computed(() => {
    const names = props.namePools[baseKey.value + keySuffix.value];

    return names.length ? names : ['?'];
});

// ---- Drawing -------------------------------------------------------------

// idle: waiting for a draw; drawing: names flashing; revealed: winner shown.
const phase = ref('idle');
const displayName = ref('');
const winner = ref(null);
const message = ref(null);

const canDraw = computed(
    () =>
        phase.value !== 'drawing' &&
        selectedPrize.value !== null &&
        !prizeComplete.value &&
        eligibleCount.value > 0,
);

const resetStage = () => {
    phase.value = 'idle';
    winner.value = null;
    message.value = null;
};

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const randomName = () =>
    flashNames.value[Math.floor(Math.random() * flashNames.value.length)];

let spinTimer = null;

// Each draw is an attempt; cancelling moves on to a new attempt, so the
// running one stops at its next step.
let attempt = 0;
// The saved draw of the running attempt, once the server has replied.
let pendingDraw = null;

const draw = async () => {
    if (!canDraw.value) {
        return;
    }

    const thisAttempt = ++attempt;
    const cancelled = () => thisAttempt !== attempt;

    resetStage();
    phase.value = 'drawing';
    displayName.value = randomName();
    startDrumRoll();

    const started = performance.now();
    spinTimer = setInterval(() => (displayName.value = randomName()), SPIN_INTERVAL_MS);

    let result;

    try {
        // The server picks and saves the winner; the animation only reveals it.
        result = await postJson(route('raffles.draws.store', props.raffle.id), {
            prize_id: selectedPrize.value.id,
            pool: pool.value,
            include_disqualified: includeDisqualified.value,
        });
    } catch (error) {
        if (cancelled()) {
            return;
        }

        clearInterval(spinTimer);
        stopDrumRoll();
        phase.value = 'idle';
        message.value = { type: 'error', text: error.message };

        return;
    }

    if (cancelled()) {
        // Cancelled while the server was picking: undo the draw now.
        voidDraw(result.draw);

        return;
    }

    pendingDraw = result.draw;

    await wait(Math.max(0, SPIN_MS - (performance.now() - started)));

    if (cancelled()) {
        return;
    }

    clearInterval(spinTimer);

    for (const delay of SLOWDOWN_MS) {
        displayName.value = randomName();
        await wait(delay);

        if (cancelled()) {
            return;
        }
    }

    pendingDraw = null;
    winner.value = result.draw;
    displayName.value = result.draw.entry.name;
    phase.value = 'revealed';
    playFanfare();
    celebrate();

    // Only now update the lists, so they can't give the winner away early.
    router.reload({ only: ['prizes', 'recentWinners', 'counts', 'namePools'] });
};

// Stop a running draw: no winner is shown and the saved draw is deleted.
const cancelDraw = () => {
    if (phase.value !== 'drawing') {
        return;
    }

    attempt++;
    clearInterval(spinTimer);
    stopDrumRoll();
    phase.value = 'idle';
    winner.value = null;
    message.value = { type: 'info', text: 'Draw cancelled. No winner was drawn.' };

    if (pendingDraw) {
        voidDraw(pendingDraw);
        pendingDraw = null;
    }
};

const voidDraw = (savedDraw) => {
    deleteJson(route('raffles.draws.destroy', [props.raffle.id, savedDraw.id])).catch(
        (error) => {
            message.value = {
                type: 'error',
                text: `The draw could not be cancelled: ${error.message} ${savedDraw.entry.name} is listed as a winner; disqualify them if needed.`,
            };
            router.reload({ only: ['prizes', 'recentWinners', 'counts', 'namePools'] });
        },
    );
};

const celebrate = () => {
    const colors = ['#ffffff', '#93affd', '#fcd34d', '#1338be', '#f472b6'];

    confetti({ particleCount: 160, spread: 100, origin: { y: 0.55 }, colors, zIndex: 60 });

    const end = Date.now() + 1800;
    const sideCannons = () => {
        confetti({ particleCount: 6, angle: 60, spread: 60, origin: { x: 0, y: 0.7 }, colors, zIndex: 60 });
        confetti({ particleCount: 6, angle: 120, spread: 60, origin: { x: 1, y: 0.7 }, colors, zIndex: 60 });

        if (Date.now() < end) {
            requestAnimationFrame(sideCannons);
        }
    };
    sideCannons();
};

// ---- Disqualifying -------------------------------------------------------

const toDisqualify = ref(null);
const disqualifying = ref(false);

const disqualify = () => {
    const target = toDisqualify.value;

    router.post(
        route('raffles.draws.disqualification.store', [props.raffle.id, target.id]),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (disqualifying.value = true),
            onSuccess: (page) => {
                if (page.props.flash.error) {
                    message.value = { type: 'error', text: page.props.flash.error };

                    return;
                }

                if (winner.value?.id === target.id) {
                    resetStage();
                }

                message.value = {
                    type: 'info',
                    text: `${target.name} was disqualified. Press Draw to pick another winner.`,
                };
            },
            onFinish: () => {
                disqualifying.value = false;
                toDisqualify.value = null;
            },
        },
    );
};

// ---- Starting a new round ------------------------------------------------

const confirmingRound = ref(false);
const startingRound = ref(false);

// Everyone who isn't disqualified has won in this round, and prizes are left.
const canStartRound = computed(
    () =>
        phase.value !== 'drawing' &&
        pool.value === 'non-winning' &&
        props.counts.nonWinning === 0 &&
        props.counts.all > 0 &&
        !allPrizesComplete.value,
);

const startRound = () => {
    router.post(
        route('raffles.rounds.store', props.raffle.id),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (startingRound.value = true),
            onSuccess: (page) => {
                const { error, success } = page.props.flash;

                resetStage();
                message.value = error
                    ? { type: 'error', text: error }
                    : { type: 'info', text: success };
            },
            onFinish: () => {
                startingRound.value = false;
                confirmingRound.value = false;
            },
        },
    );
};

// ---- Presentation mode, sound and keyboard -----------------------------

const presenting = ref(false);

const togglePresentation = () => {
    if (presenting.value) {
        presenting.value = false;

        if (document.fullscreenElement) {
            document.exitFullscreen();
        }

        return;
    }

    presenting.value = true;
    document.documentElement
        .requestFullscreen?.()
        // In full screen the browser takes Esc for itself. Where supported
        // (Chrome, Edge), keep Esc for the page so it can cancel a draw; holding
        // Esc still leaves full screen.
        .then(() => navigator.keyboard?.lock?.(['Escape']))
        .catch(() => {});
};

const onFullscreenChange = () => {
    if (!document.fullscreenElement) {
        presenting.value = false;
        navigator.keyboard?.unlock?.();
    }
};

const muted = ref(isMuted());
watch(muted, (value) => setMuted(value));

const onKeydown = (event) => {
    if (toDisqualify.value || confirmingRound.value || event.repeat) {
        return;
    }

    const tag = event.target.tagName;

    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || event.target.isContentEditable) {
        return;
    }

    if (event.key === ' ') {
        event.preventDefault();
        draw();
    } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        stepPrize(1);
    } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        stepPrize(-1);
    } else if (event.key === 'f' || event.key === 'F') {
        togglePresentation();
    } else if (event.key === 'Escape') {
        if (phase.value === 'drawing') {
            event.preventDefault();
            cancelDraw();
        } else if (presenting.value) {
            togglePresentation();
        }
    }
};

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
    document.addEventListener('fullscreenchange', onFullscreenChange);
});

onUnmounted(() => {
    // Leaving the page during a draw cancels it, so no unrevealed winner is left.
    cancelDraw();
    window.removeEventListener('keydown', onKeydown);
    document.removeEventListener('fullscreenchange', onFullscreenChange);
    clearInterval(spinTimer);
    stopDrumRoll();

    if (document.fullscreenElement) {
        document.exitFullscreen();
    }
});
</script>

<template>
    <Head :title="`Draw · ${raffle.title}`" />

    <AuthenticatedLayout :raffle="raffle">
        <div
            class="flex flex-col bg-gradient-to-br from-marian-950 via-marian-900 to-marian-700 text-white"
            :class="presenting ? 'fixed inset-0 z-40 h-screen' : 'h-[calc(100vh-4rem)]'"
        >
            <!-- Controls -->
            <div class="flex flex-wrap items-center gap-3 border-b border-white/10 px-4 py-3 lg:px-6">
                <div class="mr-auto flex min-w-0 items-center gap-3">
                    <img
                        v-if="raffle.logo_url"
                        :src="raffle.logo_url"
                        alt=""
                        class="h-10 max-w-[10rem] rounded bg-white/90 object-contain p-1 lg:h-12"
                    />
                    <h1 class="truncate text-lg font-semibold lg:text-xl">
                        {{ raffle.title }}
                    </h1>
                    <span
                        v-if="raffle.current_round > 1"
                        class="shrink-0 rounded-full bg-amber-400 px-3 py-1 text-sm font-semibold text-marian-950"
                    >
                        Round {{ raffle.current_round }}
                    </span>
                </div>

                <select
                    v-if="prizes.length"
                    :value="selectedPrizeId"
                    :disabled="phase === 'drawing'"
                    aria-label="Prize to draw"
                    class="max-w-xs rounded-md border-white/20 bg-white/10 text-sm text-white focus:border-white focus:ring-white disabled:opacity-50"
                    @change="selectPrize(Number($event.target.value)); $event.target.blur()"
                >
                    <option
                        v-for="(prize, index) in prizes"
                        :key="prize.id"
                        :value="prize.id"
                        class="text-gray-900"
                    >
                        {{ index + 1 }}. {{ prize.name }}
                        {{ remaining(prize) <= 0 ? '✓ done' : `(${prize.won_draws_count}/${prize.quantity})` }}
                    </option>
                </select>

                <div class="flex rounded-md bg-white/10 p-0.5 text-sm" role="group" aria-label="Draw from">
                    <button
                        type="button"
                        class="rounded px-3 py-1.5"
                        :class="pool === 'non-winning' ? 'bg-white font-semibold text-marian-900' : 'text-white/80 hover:text-white'"
                        :disabled="phase === 'drawing'"
                        @click="pool = 'non-winning'"
                    >
                        Non-winners ({{ nonWinningCount.toLocaleString() }})
                    </button>
                    <button
                        type="button"
                        class="rounded px-3 py-1.5"
                        :class="pool === 'all' ? 'bg-white font-semibold text-marian-900' : 'text-white/80 hover:text-white'"
                        :disabled="phase === 'drawing'"
                        @click="pool = 'all'"
                    >
                        All entries ({{ allCount.toLocaleString() }})
                    </button>
                </div>

                <!-- Blurred after a change, so Space draws instead of toggling it again. -->
                <label
                    class="flex items-center gap-2 text-sm text-white/90"
                    :class="phase === 'drawing' ? 'opacity-50' : 'cursor-pointer'"
                >
                    <Checkbox
                        v-model:checked="includeDisqualified"
                        :disabled="phase === 'drawing'"
                        @change="$event.target.blur()"
                    />
                    Include disqualified entries
                </label>

                <button
                    type="button"
                    class="rounded-md bg-white/10 px-3 py-1.5 text-sm hover:bg-white/20"
                    :aria-pressed="muted"
                    @click="muted = !muted"
                >
                    {{ muted ? '🔇 Sound off' : '🔊 Sound on' }}
                </button>
                <button
                    type="button"
                    class="rounded-md bg-white/10 px-3 py-1.5 text-sm hover:bg-white/20"
                    @click="togglePresentation"
                >
                    {{ presenting ? 'Exit full screen' : '⛶ Full screen' }}
                </button>
            </div>

            <!-- No prizes yet -->
            <div v-if="!prizes.length" class="flex flex-1 flex-col items-center justify-center gap-4 p-6 text-center">
                <p class="text-2xl">This raffle has no prizes yet.</p>
                <Link
                    :href="route('raffles.prizes.create', raffle.id)"
                    class="rounded-md bg-white px-5 py-2 font-semibold text-marian-900 hover:bg-marian-50"
                >
                    Add a prize
                </Link>
            </div>

            <div v-else class="grid min-h-0 flex-1 gap-4 p-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:gap-6 lg:p-6">
                <!-- Prize -->
                <section class="flex min-h-0 flex-col rounded-2xl bg-white/10 p-4 lg:p-6">
                    <div class="flex min-h-0 flex-1 items-center justify-center overflow-hidden rounded-xl bg-white/5">
                        <img
                            v-if="selectedPrize.photo_url"
                            :src="selectedPrize.photo_url"
                            :alt="selectedPrize.name"
                            class="max-h-full max-w-full object-contain"
                        />
                        <span v-else class="text-7xl opacity-40" aria-hidden="true">🎁</span>
                    </div>

                    <div class="mt-4 shrink-0">
                        <p class="text-sm uppercase tracking-widest text-marian-200">
                            Prize {{ selectedIndex + 1 }} of {{ prizes.length }}
                        </p>
                        <h2 class="mt-1 text-3xl font-bold leading-tight lg:text-4xl">
                            {{ selectedPrize.name }}
                        </h2>
                        <p class="mt-1 text-marian-100">
                            <span v-if="selectedPrize.value">{{ formatPeso(selectedPrize.value) }}</span>
                            <span v-if="selectedPrize.value && selectedPrize.donor"> · </span>
                            <span v-if="selectedPrize.donor">Donated by {{ selectedPrize.donor }}</span>
                        </p>
                        <p class="mt-2 font-medium">
                            {{ selectedPrize.won_draws_count }} of
                            {{ pluralize(selectedPrize.quantity, 'winner') }} drawn
                        </p>

                        <ul v-if="selectedPrize.won_draws.length" class="mt-2 flex max-h-28 flex-wrap gap-2 overflow-y-auto">
                            <li
                                v-for="draw in selectedPrize.won_draws"
                                :key="draw.id"
                                class="flex items-center gap-1 rounded-full bg-white/15 py-1 pl-3 pr-1 text-sm"
                            >
                                {{ draw.entry.name }}
                                <button
                                    type="button"
                                    class="rounded-full px-1.5 text-white/60 hover:bg-red-500 hover:text-white"
                                    :aria-label="`Disqualify ${draw.entry.name}`"
                                    title="Disqualify"
                                    :disabled="phase === 'drawing'"
                                    @click="toDisqualify = { id: draw.id, name: draw.entry.name }"
                                >
                                    ✕
                                </button>
                            </li>
                        </ul>
                    </div>
                </section>

                <!-- Stage -->
                <section class="flex min-h-0 flex-col items-center justify-center rounded-2xl bg-white/5 p-6 text-center">
                    <div class="flex min-h-0 w-full flex-1 flex-col items-center justify-center">
                        <template v-if="phase === 'drawing'">
                            <p class="mb-4 text-lg uppercase tracking-[0.3em] text-marian-200">Drawing…</p>
                            <p class="stage-name break-words font-extrabold leading-tight opacity-90">
                                {{ displayName }}
                            </p>
                        </template>

                        <template v-else-if="phase === 'revealed' && winner">
                            <p class="mb-4 text-lg uppercase tracking-[0.3em] text-amber-300">
                                Congratulations!
                            </p>
                            <p class="stage-name winner-pop break-words font-extrabold leading-tight text-white">
                                {{ winner.entry.name }}
                            </p>
                            <p
                                v-if="winner.entry.reference || winner.entry.description"
                                class="mt-4 text-xl text-marian-100 lg:text-2xl"
                            >
                                {{ [winner.entry.reference, winner.entry.description].filter(Boolean).join(' · ') }}
                            </p>
                        </template>

                        <template v-else>
                            <p v-if="allPrizesComplete" class="text-3xl font-semibold lg:text-4xl">
                                All prizes have been drawn! 🎉
                            </p>
                            <p v-else-if="prizeComplete" class="text-2xl text-marian-100 lg:text-3xl">
                                All winners of this prize have been drawn.
                            </p>
                            <p v-else-if="canStartRound && eligibleCount === 0" class="text-2xl text-marian-100 lg:text-3xl">
                                Everyone has won in this round. Start a new round to give them
                                one more chance.
                            </p>
                            <p v-else-if="onlyDisqualifiedLeft" class="text-2xl text-marian-100 lg:text-3xl">
                                Only disqualified entries are left. Tick “Include disqualified
                                entries” to draw from them.
                            </p>
                            <p v-else-if="eligibleCount === 0" class="text-2xl text-marian-100 lg:text-3xl">
                                {{
                                    counts.allWithDisqualified > 0
                                        ? 'Every entry has already won. Switch to “All entries” to keep drawing.'
                                        : 'This raffle has no entries yet.'
                                }}
                            </p>
                            <p v-else class="text-2xl text-marian-100 lg:text-3xl">
                                Press <strong class="text-white">Draw</strong> to pick a winner for
                                <strong class="text-white">{{ selectedPrize.name }}</strong>
                            </p>
                        </template>

                        <p
                            v-if="message"
                            class="mt-6 rounded-lg px-4 py-2 text-lg"
                            :class="message.type === 'error' ? 'bg-red-500/90' : 'bg-white/15'"
                            role="status"
                        >
                            {{ message.text }}
                        </p>
                    </div>

                    <div class="mt-6 flex shrink-0 flex-wrap items-center justify-center gap-3">
                        <button
                            v-if="prizeComplete && nextOpenPrize && phase !== 'drawing'"
                            type="button"
                            class="rounded-xl bg-white px-10 py-4 text-2xl font-bold text-marian-900 shadow-lg transition hover:bg-marian-50"
                            @click="selectPrize(nextOpenPrize.id)"
                        >
                            Next prize →
                        </button>
                        <button
                            v-else
                            type="button"
                            class="rounded-xl bg-amber-400 px-14 py-4 text-3xl font-extrabold uppercase tracking-wider text-marian-950 shadow-lg transition hover:bg-amber-300 disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="!canDraw"
                            @click="draw"
                        >
                            {{ phase === 'drawing' ? 'Drawing…' : phase === 'revealed' ? 'Draw again' : 'Draw' }}
                        </button>
                        <button
                            v-if="canStartRound"
                            type="button"
                            class="rounded-xl border-2 border-white/60 px-6 py-4 text-lg font-semibold text-white transition hover:bg-white/15"
                            @click="confirmingRound = true"
                        >
                            Start new round
                        </button>
                        <button
                            v-if="phase === 'drawing'"
                            type="button"
                            class="rounded-xl border-2 border-white/60 px-6 py-4 text-lg font-semibold text-white transition hover:bg-white/15"
                            @click="cancelDraw"
                        >
                            Cancel
                        </button>
                        <button
                            v-if="phase === 'revealed' && winner"
                            type="button"
                            class="rounded-xl border-2 border-red-300 px-6 py-4 text-lg font-semibold text-red-100 transition hover:bg-red-500 hover:text-white"
                            @click="toDisqualify = { id: winner.id, name: winner.entry.name }"
                        >
                            Disqualify winner
                        </button>
                    </div>
                    <p class="mt-3 hidden text-xs text-marian-200 lg:block">
                        Space: draw · Esc: cancel a running draw · ← →: change prize · F: full screen
                    </p>
                </section>
            </div>

            <!-- Recent winners -->
            <div
                v-if="recentWinners.length"
                class="flex shrink-0 items-center gap-3 overflow-hidden border-t border-white/10 px-4 py-3 text-sm lg:px-6"
            >
                <span class="shrink-0 font-semibold uppercase tracking-wider text-marian-200">Recent winners</span>
                <ul class="flex gap-2 overflow-hidden">
                    <li
                        v-for="draw in recentWinners"
                        :key="draw.id"
                        class="shrink-0 whitespace-nowrap rounded-full bg-white/10 px-3 py-1"
                    >
                        <strong>{{ draw.entry.name }}</strong>
                        <span class="text-marian-200"> · {{ draw.prize.name }}</span>
                    </li>
                </ul>
            </div>
        </div>

        <Modal :show="toDisqualify !== null" max-width="md" @close="toDisqualify = null">
            <div v-if="toDisqualify" class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    Disqualify {{ toDisqualify.name }}?
                </h2>
                <p class="mt-1 text-sm text-gray-600">
                    They lose this prize and the prize can be drawn again. The
                    draw is kept in the history, and {{ toDisqualify.name }} won't
                    be drawn again unless you reinstate them on the Entries page or
                    tick “Include disqualified entries”.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="toDisqualify = null">Cancel</SecondaryButton>
                    <DangerButton :disabled="disqualifying" @click="disqualify">
                        Disqualify
                    </DangerButton>
                </div>
            </div>
        </Modal>

        <Modal :show="confirmingRound" max-width="md" @close="confirmingRound = false">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    Start round {{ raffle.current_round + 1 }}?
                </h2>
                <p class="mt-1 text-sm text-gray-600">
                    Everyone except disqualified entries can win once more, but not
                    the same prize twice. Winners keep the prizes they already won.
                    This can't be undone.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="confirmingRound = false">Cancel</SecondaryButton>
                    <PrimaryButton :disabled="startingRound" @click="startRound">
                        Start new round
                    </PrimaryButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

<style scoped>
.stage-name {
    font-size: clamp(2.5rem, 6.5vw, 7rem);
}

.winner-pop {
    animation: winner-pop 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
    text-shadow: 0 0 40px rgba(252, 211, 77, 0.6);
}

@keyframes winner-pop {
    from {
        opacity: 0;
        transform: scale(0.5);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}
</style>
