import { loadMailMiniMessage, renderMailMiniMessage } from '../lib/mail-minimessage'

/**
 * Formats player mail written with MiniMessage.
 *
 * - `data-minimessage="<text>"`: shows the formatted text. The server puts the
 *   plain text in the element, which stays if the parser cannot load.
 * - `data-minimessage-preview="<field name>"`: shows a live preview of the
 *   form field with the same name.
 */
const displayElements = document.querySelectorAll<HTMLElement>('[data-minimessage]')
const previewElements = document.querySelectorAll<HTMLElement>('[data-minimessage-preview]')

if (displayElements.length > 0 || previewElements.length > 0) {
    loadMailMiniMessage()
        .then(miniMessage => {
            displayElements.forEach(element => {
                renderMailMiniMessage(miniMessage, element, element.dataset.minimessage ?? '')
            })

            previewElements.forEach(preview => {
                const form = preview.closest('form')
                const source = form?.querySelector<HTMLTextAreaElement | HTMLInputElement>(
                    `[name="${preview.dataset.minimessagePreview}"]`,
                )

                if (!source) {
                    console.error('The MiniMessage preview has no source field.', preview)

                    return
                }

                const update = () => renderMailMiniMessage(miniMessage, preview, source.value)
                source.addEventListener('input', update)
                update()
            })
        })
        .catch(error => {
            console.error('Unable to load the MiniMessage parser. Mail shows without formatting.', error)
        })
}
