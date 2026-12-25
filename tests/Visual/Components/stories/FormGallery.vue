<script setup lang="ts">
import ChoiceCard from '../../../../resources/js/admin/Components/Forms/ChoiceCard.vue'
import CoordinateFields from '../../../../resources/js/admin/Components/Forms/CoordinateFields.vue'
import FormActions from '../../../../resources/js/admin/Components/Forms/FormActions.vue'
import FormField from '../../../../resources/js/admin/Components/Forms/FormField.vue'
import FormSection from '../../../../resources/js/admin/Components/Forms/FormSection.vue'
import Input from '../../../../resources/js/admin/Components/Ui/Input.vue'
import SvgIcon, { Icons } from '../../../../resources/js/admin/Components/Ui/SvgIcon.vue'
</script>

<template>
    <div class="grid gap-6">
        <FormSection title="Location" description="Where players arrive." divider>
            <template #icon>
                <SvgIcon :svg="Icons.cube" class="size-5" />
            </template>
            <FormField id="name" v-slot="field" label="Name" description="Players type this." error="The name is already in use." required>
                <Input v-bind="field" model-value="spawn" />
            </FormField>
            <CoordinateFields group="coordinates" :model-value="{ x: 120.5, y: 64, z: -300 }" :errors="{ y: 'Must be above the void.' }" />
        </FormSection>

        <FormSection title="Ban length" framed>
            <ChoiceCard name="length" value="permanent" model-value="permanent" title="Permanent" description="Until staff remove it." />
            <ChoiceCard name="length" value="temporary" model-value="permanent" title="Temporary" description="Ends on a date.">
                <template #icon>
                    <SvgIcon :svg="Icons.info" class="size-4" />
                </template>
            </ChoiceCard>
            <ChoiceCard name="length" value="ip" model-value="permanent" title="IP address" description="Not available for this player." disabled />
        </FormSection>

        <FormActions cancel-href="/manage/warps" />
        <FormActions processing />
    </div>
</template>
