<script setup lang="ts">
import DangerZone from '../../../../resources/js/admin/Components/Forms/DangerZone.vue'
import FormActions from '../../../../resources/js/admin/Components/Forms/FormActions.vue'
import FormPreview from '../../../../resources/js/admin/Components/Forms/FormPreview.vue'
import ManageFormPage from '../../../../resources/js/admin/Components/Page/ManageFormPage.vue'
import Button from '../../../../resources/js/admin/Components/Ui/Button.vue'
import Input from '../../../../resources/js/admin/Components/Ui/Input.vue'
</script>

<template>
    <ManageFormPage title="Edit badge" description="Change how the badge looks to players.">
        <template #actions>
            <Button variant="outline">View players</Button>
        </template>

        <Input label="Name" model-value="Founding Member" />
        <DangerZone description="Players with the badge lose it." confirm-message="Delete this badge?" />
        <FormActions cancel-href="/manage/badges" sticky />

        <template #preview>
            <div class="grid gap-4">
                <FormPreview title="Preview" description="As players see it." live>★ Founding Member</FormPreview>
                <FormPreview title="Icon" empty />
            </div>
        </template>
    </ManageFormPage>
</template>
