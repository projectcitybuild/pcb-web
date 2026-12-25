<script setup lang="ts">
import Button from '../../../../resources/js/admin/Components/Ui/Button.vue'
import LinkButton from '../../../../resources/js/admin/Components/Ui/LinkButton.vue'
import OutlinedButton from '../../../../resources/js/admin/Components/Ui/OutlinedButton.vue'
import SvgIcon, { Icons } from '../../../../resources/js/admin/Components/Ui/SvgIcon.vue'
import type { ButtonVariant } from '../../../../resources/js/admin/Components/Ui/buttonStyles'

const variants: ButtonVariant[] = ['primary', 'secondary', 'outline', 'ghost', 'danger', 'link']
const outlinedVariants = ['primary', 'secondary', 'danger'] as const
const sizes = ['sm', 'md', 'lg'] as const
</script>

<template>
    <div class="flex flex-col gap-3">
        <div v-for="size in sizes" :key="size" class="flex flex-wrap items-center gap-2">
            <Button v-for="variant in variants" :key="variant" :variant="variant" :size="size">
                {{ variant }}
            </Button>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <Button disabled>
                Disabled
            </Button>
            <Button loading>
                Loading
            </Button>
            <Button variant="outline" icon-only aria-label="Add">
                +
            </Button>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <OutlinedButton v-for="variant in outlinedVariants" :key="variant" :variant="variant">
                Outlined {{ variant }}
            </OutlinedButton>
            <LinkButton href="/manage/badges/create">
                <template #leading>
                    <SvgIcon :svg="Icons.plus" class="size-4" />
                </template>
                Link
            </LinkButton>
        </div>
    </div>
</template>
