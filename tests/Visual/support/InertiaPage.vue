<script setup lang="ts">
import { App as InertiaApp } from '@inertiajs/vue3'
import type { Page } from '@inertiajs/core'
import { shallowRef, type DefineComponent } from 'vue'
import { resolveAdminPage } from '../../../resources/js/admin/Navigation/resolveAdminPage'

/**
 * Renders an admin page the way the Inertia app boots it from a server response: the page is
 * resolved from its area and wrapped in the admin layout, with the given props as page props.
 */
const props = defineProps<{
    component: string,
    url: string,
    pageProps: Record<string, unknown>,
}>()

const initialPage: Page = {
    component: props.component,
    url: props.url,
    props: props.pageProps as Page['props'],
    version: null,
    clearHistory: false,
    encryptHistory: false,
    rememberedState: {},
    rescuedProps: [],
    flash: {},
}

const pageComponent = shallowRef<DefineComponent>()

void resolveAdminPage(initialPage.component, initialPage).then((component) => {
    pageComponent.value = component
})
</script>

<template>
    <InertiaApp
        v-if="pageComponent"
        :initial-page="initialPage"
        :initial-component="pageComponent"
        :resolve-component="resolveAdminPage"
        :server-rendered="false"
    />
</template>
