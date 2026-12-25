<script setup lang="ts">
import Checkbox from '../../../../resources/js/admin/Components/Ui/Checkbox.vue'
import Input from '../../../../resources/js/admin/Components/Ui/Input.vue'
import Select from '../../../../resources/js/admin/Components/Ui/Select.vue'
import Textarea from '../../../../resources/js/admin/Components/Ui/Textarea.vue'
</script>

<template>
    <div class="grid grid-cols-3 items-start gap-4">
        <Input label="Username" placeholder="Enter a username" description="Shown on the public profile." />
        <Input label="Username" model-value="Notch" error="This username is already taken." />
        <div class="grid gap-4">
            <Input label="Disabled" model-value="Notch" disabled />
            <Input label="Read-only" model-value="Notch" readonly />
        </div>

        <Select label="Server" placeholder="Choose a server" model-value="" description="Where the warp is.">
            <option value="1">Survival</option>
        </Select>
        <Select label="Server" model-value="1" error="This server is offline.">
            <option value="1">Survival</option>
        </Select>
        <Select label="Disabled" model-value="1" disabled>
            <option value="1">Survival</option>
        </Select>

        <Textarea label="Reason" placeholder="Explain the reason" description="The player can read this." />
        <Textarea label="Reason" model-value="Griefing" error="Give more detail." />
        <Textarea label="Disabled" model-value="Griefing" disabled />

        <Checkbox label="Hide from lists" description="Only staff can see it." />
        <Checkbox label="Hide from lists" model-value error="A public badge cannot be hidden." />
        <Checkbox label="Disabled" model-value disabled />
    </div>
</template>
