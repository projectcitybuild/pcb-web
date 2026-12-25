<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import axios from 'axios'
import OutlinedButton from '../Ui/OutlinedButton.vue'

type AccountOption = App.Http.Data.Admin.Manage.Accounts.AdminAccountOptionData

interface Props {
    id: string,
    /** Returns the accounts that match a `search` query parameter. */
    searchUrl: string,
    invalid?: boolean,
}

const props = defineProps<Props>()
const account = defineModel<AccountOption | null>({ required: true })

const MIN_SEARCH_LENGTH = 2

const search = ref('')
const results = ref<AccountOption[]>([])
const isOpen = ref(false)
const isSearching = ref(false)
const error = ref<string | null>(null)
const activeIndex = ref(-1)
const input = ref<HTMLInputElement | null>(null)

watch(search, (value, _, onCleanup) => {
    const text = value.trim()

    results.value = []
    error.value = null
    activeIndex.value = -1
    isOpen.value = text.length >= MIN_SEARCH_LENGTH
    isSearching.value = isOpen.value

    if (!isOpen.value) {
        return
    }

    const controller = new AbortController()
    const timeout = setTimeout(async () => {
        try {
            const response = await axios.get<AccountOption[]>(props.searchUrl, {
                params: { search: text },
                signal: controller.signal,
            })
            results.value = response.data
        } catch {
            if (!controller.signal.aborted) {
                error.value = 'Unable to search accounts.'
            }
        } finally {
            if (!controller.signal.aborted) {
                isSearching.value = false
            }
        }
    }, 250)

    onCleanup(() => {
        clearTimeout(timeout)
        controller.abort()
    })
})

function select(option: AccountOption): void {
    account.value = option
    search.value = ''
}

async function clear(): Promise<void> {
    account.value = null
    await nextTick()
    input.value?.focus()
}

function moveActive(step: 1 | -1): void {
    const count = results.value.length

    if (count > 0) {
        isOpen.value = true
        activeIndex.value = activeIndex.value < 0 && step < 0
            ? count - 1
            : (activeIndex.value + step + count) % count
    }
}

function selectActive(): void {
    const option = results.value[activeIndex.value]

    if (isOpen.value && option) {
        select(option)
    }
}
</script>

<template>
    <div
        v-if="account"
        class="flex items-center justify-between gap-4 rounded-[var(--radius-md)] border border-border px-3 py-2"
    >
        <p class="min-w-0 truncate text-sm font-medium text-foreground">
            {{ account.username }} <span class="font-normal text-muted">(#{{ account.id }})</span>
        </p>
        <OutlinedButton variant="secondary" type="button" @click="clear">Change</OutlinedButton>
    </div>
    <div v-else class="relative">
        <!-- Enter picks a result, and must not submit the form around the picker -->
        <input
            :id="id"
            ref="input"
            v-model="search"
            type="search"
            role="combobox"
            aria-autocomplete="list"
            :aria-controls="`${id}-results`"
            :aria-expanded="isOpen"
            :aria-busy="isSearching"
            :aria-invalid="invalid ? 'true' : undefined"
            :aria-activedescendant="activeIndex >= 0 ? `${id}-option-${activeIndex}` : undefined"
            autocomplete="off"
            placeholder="Search by username or player name"
            class="block min-h-10 w-full rounded-[var(--radius-md)] border border-border-strong bg-surface px-3 py-2 text-sm text-foreground placeholder:text-subtle focus-visible:border-primary focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
            @focus="isOpen = search.trim().length >= MIN_SEARCH_LENGTH"
            @blur="isOpen = false"
            @keydown.down.prevent="moveActive(1)"
            @keydown.up.prevent="moveActive(-1)"
            @keydown.enter.prevent="selectActive"
            @keydown.esc="isOpen = false"
        />
        <div
            v-if="isOpen"
            class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-lg border border-border bg-surface shadow-lg"
        >
            <p v-if="isSearching" class="px-3 py-2 text-sm text-muted" role="status">Searching accounts...</p>
            <p v-else-if="error" class="px-3 py-2 text-sm text-danger" role="alert">{{ error }}</p>
            <p v-else-if="results.length === 0" class="px-3 py-2 text-sm text-muted" role="status">No accounts found.</p>
            <ul v-else :id="`${id}-results`" role="listbox" class="py-1">
                <!-- mousedown.prevent keeps focus in the input, so the list stays open until the click -->
                <li
                    v-for="(option, index) in results"
                    :id="`${id}-option-${index}`"
                    :key="option.id"
                    role="option"
                    :aria-selected="activeIndex === index"
                    class="cursor-pointer px-3 py-2 text-sm text-foreground"
                    :class="{ 'bg-surface-muted': activeIndex === index }"
                    @mouseenter="activeIndex = index"
                    @mousedown.prevent
                    @click="select(option)"
                >
                    {{ option.username }} <span class="text-muted">(#{{ option.id }})</span>
                </li>
            </ul>
        </div>
    </div>
</template>
