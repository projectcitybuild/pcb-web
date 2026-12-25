<script setup lang="ts" generic="T">
import { Paginated } from '@/admin/Data/Paginated'
import { inject, onBeforeMount, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue'
import axios from 'axios'
import { useIntersectionObserver, watchDebounced } from '@vueuse/core'
import Button from '../Ui/Button.vue'
import Spinner from '../Ui/Spinner.vue'
import TableSkeleton from './TableSkeleton.vue'
import CardListSkeleton from '../Ui/CardListSkeleton.vue'
import { listTotalKey } from './listTotal'
import { nextTableSort, type TableSortDirection } from '@/admin/Composables/useTableSorting'

type QueryValue = string | number | boolean | null | undefined

interface Props {
    initial?: Paginated<T>,
    query?: Record<string, QueryValue>,
    path?: string,
    sort?: string | null,
    direction?: TableSortDirection | null,
    /** Placeholder shown while the first page loads with nothing to display yet. */
    skeleton?: 'table' | 'cards',
}
const props = withDefaults(defineProps<Props>(), {
    initial: undefined,
    query: undefined,
    path: undefined,
    sort: undefined,
    direction: undefined,
    skeleton: 'table',
})

const MAX_AUTOMATIC_PAGES = 5

const itemCount = defineModel<number>('count', { default: 0 })
const listTotal = inject(listTotalKey, null)

if (listTotal && props.initial) {
    listTotal.value = props.initial.total
}

const items = shallowRef<T[]>(props.initial?.data ?? [])
const currentPage = ref(props.initial?.current_page ?? 1)
const reachedEnd = ref(props.initial?.next_page_url == null)
const lastElement = ref<HTMLDivElement | null>(null)
const loading = ref(false)
const forbidden = ref(false)
const error = ref<string | null>(null)
const failedPage = ref<number | null>(null)
const sentinelVisible = ref(false)
/** True while a new filter or sort loads and the previous results stay on screen until it arrives. */
const refreshing = ref(false)
const sort = ref(props.sort ?? null)
const direction = ref(props.direction ?? null)
let latestRequestId = 0
let activeController: AbortController | null = null
let automaticPageLoads = 0

watchDebounced(
    () => props.query,
    () => {
        void loadFirstPage()
    },
    { debounce: 500 },
)

watch(
    () => props.query,
    () => {
        invalidateRequest()
        refreshing.value = items.value.length > 0
        loading.value = true
    },
)

function query(page: number): URLSearchParams {
    const params = new URLSearchParams()

    Object.entries(props.query ?? {}).forEach(([key, value]) => {
        if (value !== null && value !== undefined) {
            params.set(key, String(value))
        }
    })

    if (sort.value !== null && direction.value !== null) {
        params.set('sort', sort.value)
        params.set('direction', direction.value)
    }

    if (page > 1) {
        params.set('page', String(page))
    }

    return params
}

function pagePath(page: number): string {
    const base = props.path ?? props.initial?.path
    const params = query(page)

    if (!base) {
        throw new Error('InfinitePagination requires a path when no initial page is provided.')
    }

    if (params.size == 0) {
        return base
    }
    return base + '?' + params.toString()
}

function invalidateRequest(): void {
    latestRequestId += 1
    activeController?.abort()
    activeController = null
    loading.value = false
}

const load = async (page: number): Promise<{ requestId: number, data: Paginated<T> } | null> => {
    const controller = new AbortController()
    const requestId = ++latestRequestId
    activeController = controller
    loading.value = true
    error.value = null
    failedPage.value = null

    try {
        const response = await axios.get<Paginated<T>>(pagePath(page), { signal: controller.signal })

        if (requestId !== latestRequestId) {
            return null
        }

        return { requestId, data: response.data }
    } catch (caughtError) {
        if (requestId !== latestRequestId || controller.signal.aborted || axios.isCancel(caughtError)) {
            return null
        }

        if (axios.isAxiosError(caughtError) && caughtError.response?.status === 403) {
            forbidden.value = true
            reachedEnd.value = true
        } else {
            failedPage.value = page
            error.value = 'Unable to load results. Please try again.'
        }
    } finally {
        if (requestId === latestRequestId) {
            activeController = null
            loading.value = false
        }
    }

    return null
}

const loadFirstPage = async (): Promise<void> => {
    invalidateRequest()
    automaticPageLoads = 0
    forbidden.value = false
    refreshing.value = items.value.length > 0

    const result = await load(1)

    if (result === null) {
        // A failed first page (or a 403) must not leave stale results on screen.
        // A superseded request is left alone: the newer one settles the state.
        if (failedPage.value === 1 || forbidden.value) {
            refreshing.value = false
            items.value = []
            itemCount.value = 0

            if (listTotal) {
                listTotal.value = 0
            }
        }

        return
    }

    if (result.requestId !== latestRequestId) {
        return
    }

    refreshing.value = false
    currentPage.value = 1
    reachedEnd.value = result.data.next_page_url == null
    items.value = result.data.data ?? []
    itemCount.value = items.value.length

    if (listTotal) {
        listTotal.value = result.data.total
    }

    void loadVisiblePages()
}

const loadNextPage = async (): Promise<void> => {
    if (loading.value || reachedEnd.value || forbidden.value || failedPage.value !== null) {
        return
    }

    const page = currentPage.value + 1
    const result = await load(page)

    if (result === null || result.requestId !== latestRequestId) {
        return
    }

    currentPage.value = page
    reachedEnd.value = result.data.next_page_url == null
    items.value = [...items.value, ...(result.data.data ?? [])]
    itemCount.value = items.value.length
}

async function loadVisiblePages(): Promise<void> {
    while (
        sentinelVisible.value
        && automaticPageLoads < MAX_AUTOMATIC_PAGES
        && !loading.value
        && !reachedEnd.value
        && !forbidden.value
        && failedPage.value === null
    ) {
        const pageBeforeLoad = currentPage.value
        await loadNextPage()

        if (currentPage.value === pageBeforeLoad) {
            return
        }

        automaticPageLoads += 1
    }
}

function onSort(key: string): void {
    const next = nextTableSort({ sort: sort.value, direction: direction.value }, key)
    sort.value = next.sort
    direction.value = next.direction
    void loadFirstPage()
}

async function retry(): Promise<void> {
    if (failedPage.value === 1) {
        await loadFirstPage()
    } else if (failedPage.value !== null) {
        failedPage.value = null
        await loadNextPage()
        void loadVisiblePages()
    }
}

useIntersectionObserver(
    lastElement,
    ([{ isIntersecting }]) => {
        sentinelVisible.value = isIntersecting

        if (isIntersecting) {
            void loadVisiblePages()
        } else {
            automaticPageLoads = 0
        }
    },
)

onMounted(() => {
    if (props.initial == null) {
        void loadFirstPage()
    }
})

onBeforeMount(() => itemCount.value = items.value.length)
onBeforeUnmount(() => invalidateRequest())
</script>

<template>
    <div class="infinite-pagination relative">
        <Transition name="app-fade">
            <div
                v-if="refreshing"
                class="pointer-events-none absolute inset-x-0 top-0 z-10 h-0.5 overflow-hidden"
                aria-hidden="true"
            >
                <div class="app-indeterminate h-full w-1/3 bg-accent" />
            </div>
        </Transition>

        <template v-if="loading && items.length === 0 && !forbidden && !error">
            <CardListSkeleton v-if="skeleton === 'cards'" />
            <TableSkeleton v-else :rows="5" />
        </template>

        <div
            v-else
            class="transition-opacity duration-base"
            :class="refreshing ? 'opacity-60' : 'opacity-100'"
            :aria-busy="refreshing ? 'true' : undefined"
        >
            <slot :data="items" :loading="loading" :refreshing="refreshing" :sort="sort" :direction="direction" :on-sort="onSort" :forbidden="forbidden" :error="error" :retry="retry" />
        </div>

        <!-- Invisible element to trigger loading next page -->
        <div ref="lastElement" class="-translate-y-32"></div>

        <div v-if="error && !forbidden" class="flex items-center justify-between gap-3 border-x border-b border-danger bg-danger-soft p-3 text-xs text-danger" role="alert">
            <span>{{ error }}</span>
            <Button variant="outline" size="sm" @click="retry">Retry</Button>
        </div>

        <div
            v-else-if="loading && !refreshing && items.length > 0 && !forbidden"
            class="pagination-spinner flex min-h-11 items-center justify-center gap-2 border-x border-b border-border-table text-xs text-muted"
        >
            <Spinner />
            Loading more
        </div>

        <!-- Only worth saying once someone has scrolled through more than one page. -->
        <div
            v-else-if="reachedEnd && !forbidden && !refreshing && currentPage > 1"
            class="pagination-end flex items-center justify-center border-x border-b border-border-table p-3 text-xs text-subtle"
        >
            End of results
        </div>
    </div>
</template>

<style scoped>
.infinite-pagination :deep(.table-frame) {
    border-bottom: 0;
}
</style>
