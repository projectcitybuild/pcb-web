<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

interface Props {
    authenticated: boolean,
    checkoutUrl: string,
    csrfToken: string,
    loginUrl: string,
}

type PaymentType = 'subscription' | 'one_time'

const props = defineProps<Props>()

const MIN_MONTHS = 1
const MAX_MONTHS = 999
const monthPresets = [1, 3, 6, 12]

const dialog = ref<HTMLDialogElement | null>(null)
const tierName = ref('')
const tierAccentClass = ref('text-amber-300')
const monthlyPrice = ref<number | null>(null)
const subscriptionPriceId = ref('')
const oneTimePriceId = ref('')
const paymentType = ref<PaymentType>('subscription')
const months = ref(1)
const isPublic = ref(true)
const isSubmitting = ref(false)

let openButton: HTMLButtonElement | null = null

const currencyFormatter = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
})

const isSubscription = computed(() => paymentType.value === 'subscription')

const selectedPriceId = computed(() => isSubscription.value ? subscriptionPriceId.value : oneTimePriceId.value)

const totalDueToday = computed(() => {
    if (monthlyPrice.value === null) {
        return null
    }

    return monthlyPrice.value * (isSubscription.value ? 1 : months.value)
})

function formatMoney(amount: number): string {
    return currencyFormatter.format(amount)
}

function pluralizeMonths(count: number): string {
    return count === 1 ? '1 month' : `${count} months`
}

function clampMonths(value: number): number {
    if (!Number.isFinite(value)) {
        return MIN_MONTHS
    }

    return Math.min(MAX_MONTHS, Math.max(MIN_MONTHS, Math.round(value)))
}

function changeMonthsBy(amount: number): void {
    months.value = clampMonths(months.value + amount)
}

function normalizeMonths(): void {
    months.value = clampMonths(months.value)
}

function openDonationDialog(event: MouseEvent): void {
    if (!(event.target instanceof Element)) {
        return
    }

    const button = event.target.closest<HTMLButtonElement>('[data-donation-dialog-open]')

    if (!button) {
        return
    }

    const dialogElement = dialog.value

    if (!dialogElement) {
        throw new Error('The donation dialog is not available.')
    }

    const parsedPrice = Number.parseFloat(button.dataset.tierPrice ?? '')

    tierName.value = button.dataset.tierName ?? 'Donation'
    tierAccentClass.value = button.dataset.tierAccent ?? 'text-amber-300'
    monthlyPrice.value = Number.isFinite(parsedPrice) ? parsedPrice : null
    subscriptionPriceId.value = button.dataset.subscriptionPriceId ?? ''
    oneTimePriceId.value = button.dataset.oneTimePriceId ?? ''
    paymentType.value = 'subscription'
    months.value = 1
    isPublic.value = true
    isSubmitting.value = false
    openButton = button
    dialogElement.showModal()
}

function closeDonationDialog(): void {
    dialog.value?.close()
}

function handleDialogClick(event: MouseEvent): void {
    if (event.target === dialog.value) {
        closeDonationDialog()
    }
}

function handleDialogClose(): void {
    openButton?.focus()
    openButton = null
}

function handleCheckoutSubmit(): void {
    normalizeMonths()
    isSubmitting.value = true
}

/**
 * Re-enables the checkout button when the visitor returns from Stripe with the back button,
 * since the browser may restore this page from its back/forward cache.
 */
function handlePageShow(event: PageTransitionEvent): void {
    if (event.persisted) {
        isSubmitting.value = false
    }
}

onMounted(() => {
    document.addEventListener('click', openDonationDialog)
    window.addEventListener('pageshow', handlePageShow)
})

onBeforeUnmount(() => {
    document.removeEventListener('click', openDonationDialog)
    window.removeEventListener('pageshow', handlePageShow)
})
</script>

<template>
    <dialog
        ref="dialog"
        aria-labelledby="donation-dialog-title"
        class="m-auto max-h-[calc(100dvh-2rem)] w-[min(32rem,calc(100%-2rem))] overflow-y-auto rounded-2xl border border-gray-700 bg-gray-900 p-0 text-gray-100 shadow-2xl shadow-black/50 backdrop:bg-gray-950/80 backdrop:backdrop-blur-sm motion-safe:transition-[opacity,translate,display,overlay] motion-safe:transition-discrete motion-safe:duration-200 opacity-0 translate-y-2 open:opacity-100 open:translate-y-0 starting:open:opacity-0 starting:open:translate-y-2"
        @click="handleDialogClick"
        @close="handleDialogClose"
    >
        <header class="relative overflow-hidden border-b border-gray-800 px-6 pt-6 pb-5 sm:px-8">
            <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-16 size-56 rounded-full bg-amber-500/10 blur-3xl"></div>

            <button
                type="button"
                aria-label="Close dialog"
                class="absolute top-4 right-4 flex size-9 cursor-pointer items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-800 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300"
                @click="closeDonationDialog"
            >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-5" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>

            <template v-if="authenticated">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Support PCB</p>
                <h2 id="donation-dialog-title" class="mt-2 pr-10 font-display text-4xl leading-none text-white">
                    <span :class="tierAccentClass">{{ tierName }}</span>
                </h2>
                <p v-if="monthlyPrice !== null" class="mt-2 text-sm text-gray-400">
                    {{ formatMoney(monthlyPrice) }} per month of perks
                </p>
            </template>
            <template v-else>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">One more step</p>
                <h2 id="donation-dialog-title" class="mt-2 pr-10 font-display text-4xl leading-none text-white">
                    Log in to donate
                </h2>
            </template>
        </header>

        <form
            v-if="authenticated"
            :action="props.checkoutUrl"
            method="POST"
            class="px-6 py-6 sm:px-8"
            @submit="handleCheckoutSubmit"
        >
            <input type="hidden" name="_token" :value="props.csrfToken">
            <input type="hidden" name="price_id" :value="selectedPriceId">

            <fieldset>
                <legend class="text-sm font-semibold text-white">How would you like to pay?</legend>

                <div class="mt-3 grid gap-3">
                    <label class="group relative flex cursor-pointer gap-4 rounded-xl border border-gray-700 bg-gray-950/40 p-4 transition hover:border-gray-500 has-checked:border-amber-500 has-checked:bg-amber-500/5 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-amber-300">
                        <input v-model="paymentType" type="radio" name="payment_type" value="subscription" class="sr-only">
                        <span aria-hidden="true" class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border-2 border-gray-600 transition group-has-checked:border-amber-400">
                            <span class="size-2.5 scale-0 rounded-full bg-amber-400 transition group-has-checked:scale-100"></span>
                        </span>
                        <span class="flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-white">Monthly subscription</span>
                                <span class="rounded-full bg-amber-400/15 px-2 py-0.5 text-[0.65rem] font-bold uppercase tracking-wider text-amber-300">Recommended</span>
                            </span>
                            <span class="mt-1 block text-sm leading-6 text-gray-400">
                                Renews automatically so your perks never lapse. Cancel anytime.
                            </span>
                        </span>
                    </label>

                    <label class="group relative flex cursor-pointer gap-4 rounded-xl border border-gray-700 bg-gray-950/40 p-4 transition hover:border-gray-500 has-checked:border-amber-500 has-checked:bg-amber-500/5 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-amber-300">
                        <input v-model="paymentType" type="radio" name="payment_type" value="one_time" class="sr-only">
                        <span aria-hidden="true" class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border-2 border-gray-600 transition group-has-checked:border-amber-400">
                            <span class="size-2.5 scale-0 rounded-full bg-amber-400 transition group-has-checked:scale-100"></span>
                        </span>
                        <span class="flex-1">
                            <span class="font-semibold text-white">One-time payment</span>
                            <span class="mt-1 block text-sm leading-6 text-gray-400">
                                Pay up front for a set number of months. Nothing renews.
                            </span>
                        </span>
                    </label>
                </div>
            </fieldset>

            <div v-if="!isSubscription" class="mt-6">
                <label for="donation-quantity" class="text-sm font-semibold text-white">Number of months</label>

                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <div class="flex items-center rounded-xl border border-gray-700 bg-gray-950/40 focus-within:border-amber-500">
                        <button
                            type="button"
                            aria-label="Remove a month"
                            class="flex size-11 cursor-pointer items-center justify-center rounded-l-xl text-gray-300 transition hover:bg-gray-800 hover:text-white disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="months <= MIN_MONTHS"
                            @click="changeMonthsBy(-1)"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true">
                                <path fill-rule="evenodd" d="M4 10a.75.75 0 0 1 .75-.75h10.5a.75.75 0 0 1 0 1.5H4.75A.75.75 0 0 1 4 10Z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <input
                            id="donation-quantity"
                            v-model.number="months"
                            name="quantity"
                            type="number"
                            inputmode="numeric"
                            :min="MIN_MONTHS"
                            :max="MAX_MONTHS"
                            step="1"
                            required
                            class="h-11 w-16 border-x border-gray-700 bg-transparent text-center font-semibold text-white [appearance:textfield] focus:outline-none [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                            @blur="normalizeMonths"
                        >
                        <button
                            type="button"
                            aria-label="Add a month"
                            class="flex size-11 cursor-pointer items-center justify-center rounded-r-xl text-gray-300 transition hover:bg-gray-800 hover:text-white disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="months >= MAX_MONTHS"
                            @click="changeMonthsBy(1)"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true">
                                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                            </svg>
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-2" role="group" aria-label="Quick month choices">
                        <button
                            v-for="preset in monthPresets"
                            :key="preset"
                            type="button"
                            :aria-pressed="months === preset"
                            class="cursor-pointer rounded-full border px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300"
                            :class="months === preset
                                ? 'border-amber-500 bg-amber-500/10 text-amber-200'
                                : 'border-gray-700 text-gray-300 hover:border-gray-500 hover:text-white'"
                            @click="months = preset"
                        >
                            {{ preset }} mo
                        </button>
                    </div>
                </div>
            </div>

            <div class="mt-6 rounded-xl border border-gray-800 bg-gray-950/60 p-4" aria-live="polite">
                <div class="flex items-baseline justify-between gap-4">
                    <span class="text-sm text-gray-400">Donation</span>
                    <span v-if="totalDueToday !== null" class="text-3xl font-bold tracking-tight text-white">
                        {{ formatMoney(totalDueToday) }}
                    </span>
                </div>
                <p class="mt-2 text-xs leading-5 text-gray-400">
                    <template v-if="isSubscription && monthlyPrice !== null">
                        Then {{ formatMoney(monthlyPrice) }} every month until you cancel.
                    </template>
                    <template v-else-if="isSubscription">
                        Renews every month until you cancel.
                    </template>
                    <template v-else>
                        Covers {{ pluralizeMonths(months) }} of {{ tierName }} perks. Stacks with any perks you already have.
                    </template>
                </p>
            </div>

            <label class="group mt-6 flex cursor-pointer items-start gap-3 rounded-xl border border-gray-700 bg-gray-950/40 p-4 transition hover:border-gray-500 has-checked:border-amber-500 has-checked:bg-amber-500/5 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-amber-300">
                <input v-model="isPublic" type="checkbox" name="is_public" value="1" class="sr-only">
                <span aria-hidden="true" class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md border-2 border-gray-600 transition group-has-checked:border-amber-400 group-has-checked:bg-amber-400">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-3.5 scale-0 text-gray-950 transition group-has-checked:scale-100">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                    </svg>
                </span>
                <span class="flex-1">
                    <span class="font-semibold text-white">Show my donation publicly</span>
                    <span class="mt-1 block text-sm leading-6 text-gray-400">
                        Your username will appear next to your donation in the supporters list on this page. Otherwise it's listed as Anonymous.
                    </span>
                </span>
            </label>

            <button
                type="submit"
                class="mt-6 flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-amber-400 px-6 py-4 font-bold text-gray-950 shadow-lg shadow-black/20 transition hover:bg-amber-300 active:bg-amber-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300 disabled:cursor-wait disabled:opacity-70"
                :disabled="isSubmitting || !selectedPriceId"
            >
                <svg v-if="isSubmitting" class="size-5 motion-safe:animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                </svg>
                <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-5" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                </svg>
                {{ isSubmitting ? 'Redirecting to Stripe…' : 'Continue to secure checkout' }}
            </button>

            <p class="mt-3 text-center text-xs text-gray-500">
                You'll complete payment on Stripe. We never see or store your card details.
            </p>
        </form>

        <div v-else class="px-6 py-6 sm:px-8">
            <p class="leading-7 text-gray-300">
                Donor perks are linked to your PCB account, so you'll need to log in before donating.
            </p>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    class="cursor-pointer rounded-xl border border-gray-700 px-5 py-3 text-sm font-semibold text-gray-200 transition hover:border-gray-500 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300"
                    @click="closeDonationDialog"
                >
                    Not now
                </button>
                <a
                    :href="props.loginUrl"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-400 px-5 py-3 text-sm font-bold text-gray-950 shadow-lg shadow-black/20 transition hover:bg-amber-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300"
                >
                    Log in
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true">
                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                    </svg>
                </a>
            </div>
        </div>
    </dialog>
</template>
