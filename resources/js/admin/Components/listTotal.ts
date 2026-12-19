import type { InjectionKey, Ref } from 'vue'

/**
 * Provided by <ListPage> so a nested <InfinitePagination> can report the server's total for
 * the current filters. Without it the count keeps the total from the initial page load.
 */
export const listTotalKey: InjectionKey<Ref<number | null>> = Symbol('listTotal')
