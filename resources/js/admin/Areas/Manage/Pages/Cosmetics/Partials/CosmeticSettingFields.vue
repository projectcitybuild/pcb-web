<script setup lang="ts">
import { computed } from 'vue'
import FormField from '@/admin/Components/Forms/FormField.vue'
import Input from '@/admin/Components/Ui/Input.vue'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'
import Select from '@/admin/Components/Ui/Select.vue'
import { itemNames } from '@/lib/cosmetics/models/items'
import ColorInput from './ColorInput.vue'
import { visibleFields } from './cosmeticSettings'
import type { Settings } from './cosmeticSettings'

type Field = App.Http.Data.Admin.Manage.Shop.AdminCosmeticFieldData

interface Props {
    fields: Field[],
    /** Where the settings are in the form, such as `settings.particle`. */
    path: string,
    errors: Record<string, string | undefined>,
}

const props = defineProps<Props>()
const settings = defineModel<Settings>({ required: true })
const emit = defineEmits<{
    /** The user finished a change to the setting at this path. */
    change: [path: string],
}>()

const shownFields = computed(() => visibleFields(props.fields, settings.value))

const labels: Record<string, string> = {
    type: 'Particle',
    impact: 'When the arrow hits something',
    before: 'Text before the name',
    after: 'Text after the name',
    name_color: 'Name color',
}
const descriptions: Record<string, string> = {
    item: 'The Minecraft ID, such as cake. The suggestions have a 3D preview.',
    sound: 'The Minecraft ID, such as entity.enderman.teleport. The preview is silent.',
    before: 'Include the space before the name.',
    after: 'Include the space after the name.',
}

const pathOf = (field: Field): string => `${props.path}.${field.name}`
const readable = (name: string): string => {
    const words = name.replaceAll('_', ' ')

    return words.charAt(0).toUpperCase() + words.slice(1)
}
const labelOf = ({ name }: Field): string => labels[name] ?? readable(name)
const stepOf = ({ kind }: Field): number => kind === 'integer' ? 1 : 0.01

function descriptionOf({ name, kind, min, max }: Field): string | undefined {
    switch (kind) {
        case 'integer':
        case 'number':
            return `From ${min} to ${max}.`
        case 'text':
            return [`Up to ${max} characters.`, descriptions[name]].filter(Boolean).join(' ')
        default:
            return descriptions[name]
    }
}

/** An error can be on one color of the list. */
function errorOf(field: Field): string | undefined {
    const path = pathOf(field)

    return props.errors[path] ?? Object.entries(props.errors).find(([key]) => key.startsWith(`${path}.`))?.[1]
}

function set(field: Field, value: unknown): void {
    settings.value = { ...settings.value, [field.name]: value }
}

function setColor(field: Field, index: number, color: string): void {
    set(field, settings.value[field.name].with(index, color))
}

function addColor(field: Field): void {
    const colors: string[] = settings.value[field.name]
    set(field, [...colors, colors.at(-1) ?? '#FFFFFF'])
    emit('change', pathOf(field))
}

function removeColor(field: Field, index: number): void {
    set(field, settings.value[field.name].toSpliced(index, 1))
    emit('change', pathOf(field))
}
</script>

<template>
    <div class="grid items-start gap-4 sm:grid-cols-2">
        <template v-for="field in shownFields" :key="field.name">
            <fieldset v-if="field.kind === 'particle'" class="min-w-0 sm:col-span-2">
                <!-- Most cosmetics have one particle, which needs no title -->
                <legend v-if="field.name !== 'particle'" class="mb-3 text-sm font-semibold text-foreground">{{ labelOf(field) }}</legend>
                <CosmeticSettingFields
                    :fields="field.fields"
                    :path="pathOf(field)"
                    :errors="props.errors"
                    :model-value="settings[field.name]"
                    @update:model-value="set(field, $event)"
                    @change="emit('change', $event)"
                />
            </fieldset>

            <fieldset v-else-if="field.kind === 'colors'" class="grid gap-2 sm:col-span-2">
                <legend class="mb-1.5 text-sm font-medium text-foreground">Colors</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    <div v-for="(color, index) in (settings[field.name] as string[])" :key="index" class="flex items-center gap-2">
                        <ColorInput
                            :id="`${pathOf(field)}.${index}`"
                            class="flex-1"
                            :label="`Color ${index + 1}`"
                            :error="props.errors[`${pathOf(field)}.${index}`]"
                            :model-value="color"
                            @update:model-value="setColor(field, index, $event)"
                            @change="emit('change', `${pathOf(field)}.${index}`)"
                        />
                        <OutlinedButton
                            type="button"
                            variant="danger"
                            size="sm"
                            :disabled="settings[field.name].length <= field.min"
                            :aria-label="`Remove color ${index + 1}`"
                            @click="removeColor(field, index)"
                        >
                            Remove
                        </OutlinedButton>
                    </div>
                </div>
                <div>
                    <OutlinedButton type="button" variant="secondary" size="sm" :disabled="settings[field.name].length >= field.max" @click="addColor(field)">
                        Add color
                    </OutlinedButton>
                </div>
                <p class="text-sm text-muted">Up to {{ field.max }}. More than one makes a gradient.</p>
                <p v-if="errorOf(field)" class="text-sm text-danger" role="alert">{{ errorOf(field) }}</p>
            </fieldset>

            <FormField
                v-else
                :id="pathOf(field)"
                :label="labelOf(field)"
                :description="descriptionOf(field)"
                :error="errorOf(field)"
                :required="field.is_required"
                v-slot="control"
            >
                <ColorInput
                    v-if="field.kind === 'color'"
                    :id="control.id"
                    :label="labelOf(field)"
                    :error="control.error"
                    :model-value="settings[field.name]"
                    @update:model-value="set(field, $event)"
                    @change="emit('change', pathOf(field))"
                />
                <Select
                    v-else-if="field.kind === 'choice'"
                    v-bind="control"
                    :model-value="settings[field.name]"
                    @update:model-value="set(field, $event)"
                    @change="emit('change', pathOf(field))"
                >
                    <option v-for="option in field.options" :key="option" :value="option">{{ readable(option) }}</option>
                </Select>
                <div v-else-if="field.kind === 'integer' || field.kind === 'number'" class="flex items-center gap-3">
                    <input
                        type="range"
                        class="min-w-0 flex-1 accent-primary"
                        :aria-label="`${labelOf(field)} slider`"
                        :min="field.min"
                        :max="field.max"
                        :step="stepOf(field)"
                        :value="settings[field.name] === '' ? field.min : settings[field.name]"
                        @input="set(field, Number(($event.target as HTMLInputElement).value))"
                        @change="emit('change', pathOf(field))"
                    >
                    <div class="w-20 shrink-0">
                        <Input
                            v-bind="control"
                            type="number"
                            step="any"
                            :model-value="settings[field.name]"
                            @update:model-value="set(field, $event)"
                            @change="emit('change', pathOf(field))"
                        />
                    </div>
                </div>
                <template v-else>
                    <Input
                        v-bind="control"
                        :list="field.name === 'item' ? `${control.id}-options` : undefined"
                        :model-value="settings[field.name]"
                        @update:model-value="set(field, $event)"
                        @change="emit('change', pathOf(field))"
                    />
                    <datalist v-if="field.name === 'item'" :id="`${control.id}-options`">
                        <option v-for="name in itemNames" :key="name" :value="name" />
                    </datalist>
                </template>
            </FormField>
        </template>
    </div>
</template>
