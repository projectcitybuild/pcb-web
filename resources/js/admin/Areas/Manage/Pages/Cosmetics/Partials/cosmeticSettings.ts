type Field = App.Http.Data.Admin.Manage.Shop.AdminCosmeticFieldData
export type Settings = Record<string, any>

/** What a new cosmetic starts with, so its preview shows something from the beginning. */
const startingValues: Record<string, unknown> = {
    icon: '★',
    colors: ['#FFC15E', '#F7729F'],
    color: '#FFD166',
    name_color: '#64D8FF',
    type: 'dust',
    speed: 0,
    item: 'cake',
}

const startingValue = ({ name, max, options }: Field): unknown => {
    // The limits are higher for an effect that shows only once, such as a teleport
    switch (name) {
        case 'count':
            return Math.ceil(max / 4)
        case 'spread':
            return max * 0.15
        default:
            return startingValues[name] ?? options[0] ?? ''
    }
}

/** Fills in the settings that `saved` doesn't have. Optional ones start empty. */
export const editableSettings = (fields: Field[], saved: Settings = {}): Settings =>
    Object.fromEntries(fields.map(field => {
        if (field.kind === 'particle') {
            return [field.name, editableSettings(field.fields, saved[field.name])]
        }

        const initial = field.is_required ? startingValue(field) : ''

        return [field.name, saved[field.name] ?? initial]
    }))

/** Only dust has colors. */
export const visibleFields = (fields: Field[], settings: Settings): Field[] =>
    fields.filter(({ name }) => name !== 'colors' || settings.type === undefined || settings.type === 'dust')

/** Leaves out what the server refuses: empty optional settings, and the colors of a particle that has none. */
export const submittedSettings = (fields: Field[], settings: Settings): Settings =>
    Object.fromEntries(visibleFields(fields, settings)
        .filter(({ name, is_required }) => is_required || settings[name] !== '')
        .map(({ name, kind, fields: children }) =>
            [name, kind === 'particle' ? submittedSettings(children, settings[name]) : settings[name]]))

const isColor = (value: unknown): boolean => typeof value === 'string' && /^#[0-9a-f]{6}$/i.test(value)

/** Whether a preview can show these settings, which come from `submittedSettings`. The server has the final say. */
export const canPreview = (fields: Field[], settings: Settings): boolean =>
    visibleFields(fields, settings).every(field => {
        const value = settings[field.name]
        if (value === undefined) {
            return !field.is_required
        }

        switch (field.kind) {
            case 'particle':
                return canPreview(field.fields, value)
            case 'color':
                return isColor(value)
            case 'colors':
                return value.length >= field.min && value.length <= field.max && value.every(isColor)
            case 'integer':
            case 'number':
                return typeof value === 'number' && value >= field.min && value <= field.max
                    && (field.kind === 'number' || Number.isInteger(value))
            case 'choice':
                return field.options.includes(value)
            default:
                return value !== '' && Array.from(String(value)).length <= field.max
        }
    })
