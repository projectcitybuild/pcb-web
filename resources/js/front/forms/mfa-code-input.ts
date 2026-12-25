const mfaCodeInputContainer = document.querySelector<HTMLElement>('[data-mfa-code-input]')

if (mfaCodeInputContainer) {
    const form = mfaCodeInputContainer.closest('form')
    const hiddenCodeInput = mfaCodeInputContainer.querySelector<HTMLInputElement>('input[name="code"]')
    const digitInputs = Array.from(mfaCodeInputContainer.querySelectorAll<HTMLInputElement>('[data-mfa-code-digit]'))

    if (form && hiddenCodeInput && digitInputs.length > 0) {
        const syncHiddenCode = (): void => {
            hiddenCodeInput.value = digitInputs.map(digitInput => digitInput.value).join('')
        }

        // Autofill and pasted codes can arrive as one value, so spread them across the boxes from the given index.
        const distributeDigits = (startIndex: number, digits: string): void => {
            const characters = digits.slice(0, digitInputs.length - startIndex).split('')

            characters.forEach((character, offset) => {
                digitInputs[startIndex + offset].value = character
            })

            const focusIndex = Math.min(startIndex + characters.length, digitInputs.length - 1)
            digitInputs[focusIndex].focus()
            digitInputs[focusIndex].select()
        }

        digitInputs.forEach((digitInput, index) => {
            digitInput.addEventListener('focus', () => {
                digitInput.select()
            })

            digitInput.addEventListener('input', () => {
                const digits = digitInput.value.replace(/\D/g, '')

                if (digits === '') {
                    digitInput.value = ''
                } else {
                    distributeDigits(index, digits)
                }

                syncHiddenCode()
            })

            digitInput.addEventListener('paste', event => {
                const pastedDigits = event.clipboardData?.getData('text').replace(/\D/g, '') ?? ''

                if (pastedDigits === '') {
                    return
                }

                event.preventDefault()
                distributeDigits(index, pastedDigits)
                syncHiddenCode()
            })

            digitInput.addEventListener('keydown', event => {
                if (event.key === 'Backspace' && digitInput.value === '' && index > 0) {
                    event.preventDefault()
                    digitInputs[index - 1].value = ''
                    digitInputs[index - 1].focus()
                    syncHiddenCode()
                } else if (event.key === 'ArrowLeft' && index > 0) {
                    event.preventDefault()
                    digitInputs[index - 1].focus()
                } else if (event.key === 'ArrowRight' && index < digitInputs.length - 1) {
                    event.preventDefault()
                    digitInputs[index + 1].focus()
                }
            })
        })

        form.addEventListener('submit', syncHiddenCode)
    }
}
