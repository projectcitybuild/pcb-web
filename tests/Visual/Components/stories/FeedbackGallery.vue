<script setup lang="ts">
import FormErrorSummary from '../../../../resources/js/admin/Components/Forms/FormErrorSummary.vue'
import FormNotice from '../../../../resources/js/admin/Components/Forms/FormNotice.vue'
import ErrorAlert from '../../../../resources/js/admin/Components/Ui/ErrorAlert.vue'

const types = ['info', 'success', 'warning', 'danger'] as const
const errors = { name: 'The name is required.', expires_at: 'The expiry must be in the future.' }
</script>

<template>
    <div class="grid gap-4">
        <div class="grid grid-cols-2 gap-4">
            <FormNotice v-for="type in types" :key="type" :type="type" :title="`A ${type} notice`">
                More about what happened.
            </FormNotice>
        </div>
        <FormNotice>A notice without a title.</FormNotice>
        <FormErrorSummary :errors="errors" />
        <ErrorAlert :errors="errors" />
    </div>
</template>
