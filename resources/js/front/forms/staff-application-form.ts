import { initMultiStepForm } from './multi-step-form'

const form = document.querySelector<HTMLFormElement>('[data-staff-application-form]')

if (form) {
    const conditionalSections = Array.from(form.querySelectorAll<HTMLElement>('[data-show-when]'))
    const requiredGroups = Array.from(form.querySelectorAll<HTMLElement>('[data-required-group]'))

    /**
     * Shows a section only while its controlling field has the given value (`data-show-when="name=value"`).
     * Hidden fields are disabled so they are neither validated nor submitted.
     */
    function updateConditionalSections(): void {
        conditionalSections.forEach(section => {
            const [name, value] = (section.dataset.showWhen ?? '').split('=')
            const selected = form?.querySelector<HTMLInputElement>(`[name="${name}"]:checked`)
            const isVisible = selected?.value === value

            section.hidden = !isVisible
            section.querySelectorAll<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>('input, textarea, select')
                .forEach(field => {
                    field.disabled = !isVisible
                })
        })
    }

    /**
     * Native validation cannot require one checkbox of a group, so the first checkbox carries the error.
     */
    function updateRequiredGroups(): void {
        requiredGroups.forEach(group => {
            const checkboxes = Array.from(group.querySelectorAll<HTMLInputElement>('input[type="checkbox"]'))
            const isSatisfied = checkboxes.some(checkbox => checkbox.checked)

            checkboxes.forEach((checkbox, index) => {
                checkbox.setCustomValidity(!isSatisfied && index === 0 ? group.dataset.requiredGroup ?? 'Select at least one option.' : '')
            })
        })
    }

    form.addEventListener('change', () => {
        updateConditionalSections()
        updateRequiredGroups()
    })

    updateConditionalSections()
    updateRequiredGroups()

    initMultiStepForm(form, {
        step: '[data-form-step]',
        previous: '[data-form-previous]',
        next: '[data-form-next]',
        submit: '[data-form-submit]',
    })
}
