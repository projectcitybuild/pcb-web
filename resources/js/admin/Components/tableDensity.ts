import type { InjectionKey, Ref } from 'vue'

export type TableDensity = 'default' | 'compact'

/** Provided by <Table> so header and body cells size themselves to match without extra props. */
export const tableDensityKey: InjectionKey<Ref<TableDensity>> = Symbol('tableDensity')
