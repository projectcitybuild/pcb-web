<script setup lang="ts">
import Card from '../../../../../Components/Card.vue'
import SvgIcon from '../../../../../Components/SvgIcon.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
</script>

<template>
    <Card variant="warning">
        <h2 class="mb-2 flex items-center gap-2 text-base font-semibold text-warning">
            <SvgIcon :svg="Icons.hourglass" class="size-6" aria-hidden="true" />
            Review in progress
        </h2>

        <p class="text-sm leading-6 text-foreground">
            Discuss the submission with the council, then record the final decision in the review panel.
        </p>
    </Card>
</template>
