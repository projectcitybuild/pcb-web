import type { MiniMessage } from 'minimessage-js'
import miniMessageModuleUrl from 'minimessage-js/dist/minimessage.esm.js?url'

let mailMiniMessage: Promise<MiniMessage> | undefined

/**
 * Loads a MiniMessage parser that only accepts the tags allowed in player mail.
 *
 * Players write mail, so the parser does not accept tags that make text interactive
 * (click, hover, insertion) or that load other content (heads, sprites, NBT).
 * Unsupported tags show as plain text.
 *
 * Keep this tag list the same as MailMiniMessage in PCBridge, so that mail shows the
 * same on the website and in-game.
 */
export function loadMailMiniMessage(): Promise<MiniMessage> {
    mailMiniMessage ??= import(/* @vite-ignore */ miniMessageModuleUrl)
        .then(({ MiniMessage, StandardTags, TagResolver }) => MiniMessage.builder()
            .tags(
                TagResolver.builder()
                    .resolvers(
                        StandardTags.color(),
                        StandardTags.decorations(),
                        StandardTags.gradient(),
                        StandardTags.rainbow(),
                        StandardTags.transition(),
                        StandardTags.reset(),
                        StandardTags.newline(),
                    )
                    .build(),
            )
            .build())

    return mailMiniMessage
}

/**
 * Shows the MiniMessage text in the element. If the text cannot be parsed, the
 * element shows the text without formatting.
 */
export function renderMailMiniMessage(miniMessage: MiniMessage, element: HTMLElement, text: string): void {
    element.replaceChildren()

    try {
        miniMessage.toHTML(miniMessage.deserialize(text), element)
    } catch {
        element.textContent = text
    }
}
