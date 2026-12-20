export interface MultiStepFormSelectors {
    step: string
    previous: string
    next: string
    submit: string
}

/**
 * Splits a form into steps shown one at a time. Each step must pass native constraint validation before the
 * next is shown, and after a failed server-side validation the first step with an error is shown.
 */
export function initMultiStepForm(form: HTMLFormElement, selectors: MultiStepFormSelectors): void {
    const steps = Array.from(form.querySelectorAll<HTMLElement>(selectors.step))
    const previousButton = form.querySelector<HTMLButtonElement>(selectors.previous)
    const nextButton = form.querySelector<HTMLButtonElement>(selectors.next)
    const submitButton = form.querySelector<HTMLButtonElement>(selectors.submit)
    const counter = form.querySelector<HTMLElement>('[data-step-counter]')
    const progress = form.querySelector<HTMLElement>('[data-step-progress]')
    let activeStep = 0

    form.noValidate = true

    function showStep(index: number, focus = false): void {
        activeStep = index

        steps.forEach((step, stepIndex) => {
            step.hidden = stepIndex !== activeStep
        })

        if (previousButton) {
            previousButton.hidden = activeStep === 0
        }

        if (nextButton) {
            nextButton.hidden = activeStep === steps.length - 1
        }

        if (submitButton) {
            submitButton.hidden = activeStep !== steps.length - 1
        }

        if (counter) {
            counter.textContent = `Step ${activeStep + 1} of ${steps.length}`
        }

        if (progress) {
            progress.style.width = `${((activeStep + 1) / steps.length) * 100}%`
        }

        if (focus) {
            steps[activeStep]?.querySelector<HTMLElement>('input, textarea, select, button')?.focus()
        }
    }

    function focusFirstInvalidField(): boolean {
        const invalidField = form.querySelector<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>(':invalid')
        if (!invalidField) {
            return false
        }

        const stepIndex = steps.findIndex(step => step.contains(invalidField))
        if (stepIndex >= 0) {
            showStep(stepIndex)
        }

        invalidField.reportValidity()
        return true
    }

    nextButton?.addEventListener('click', () => {
        const invalidField = steps[activeStep]?.querySelector<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>(':invalid')
        if (invalidField) {
            invalidField.reportValidity()
            return
        }

        showStep(Math.min(activeStep + 1, steps.length - 1), true)
    })

    previousButton?.addEventListener('click', () => {
        showStep(Math.max(activeStep - 1, 0), true)
    })

    form.addEventListener('submit', event => {
        if (focusFirstInvalidField()) {
            event.preventDefault()
        }
    })

    const firstErrorStep = steps.findIndex(step => step.querySelector('[aria-invalid="true"], .form-field__error, .text-red-600'))
    showStep(form.dataset.hasErrors === '1' && firstErrorStep >= 0 ? firstErrorStep : 0)
}
