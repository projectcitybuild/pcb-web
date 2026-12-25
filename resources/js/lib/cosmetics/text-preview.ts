import type { Cosmetic } from './cosmetic'
import { drawLetters, widthOf } from './pixel-font'
import type { Letter } from './pixel-font'

/** The same as in `ColorStyle.kt` of PCBridge, so the preview has the same steps as the game. */
const MAX_SEGMENTS = 24
const SAMPLE_NAME = 'YourName'
const PLAIN_COLOR = '#FFFFFF'
const SAMPLE_MESSAGE = 'Hello from Project City Build!'
/** Shows that the new message is a part of a chat. */
const EARLIER_MESSAGES = ['Alex: Anyone up for a tour?', 'Robin: On my way']

const parseColor = (color: string): number[] => [1, 3, 5].map(start => parseInt(color.slice(start, start + 2), 16))

const mixColors = (from: string, to: string, amount: number): string => {
    const target = parseColor(to)
    const channels = parseColor(from).map((channel, index) => Math.round(channel + (target[index] - channel) * amount))

    return `rgb(${channels.join(', ')})`
}

export const colorAt = (colors: string[], position: number, length: number): string => {
    if (colors.length === 1) {
        return colors[0]
    }

    const segments = Math.min(length, MAX_SEGMENTS)
    const segment = Math.floor(position * segments / length)
    const progress = segment / Math.max(1, segments - 1) * (colors.length - 1)
    const index = Math.min(Math.floor(progress), colors.length - 2)

    return mixColors(colors[index], colors[index + 1], progress - index)
}

const styled = (text: string, colors: string[]): Letter[] => {
    const letters = Array.from(text)

    return letters.map((letter, index) => ({ text: letter, color: colorAt(colors, index, letters.length) }))
}

const plain = (text: string, color = PLAIN_COLOR) => styled(text, [color])

/** The format of `AsyncChatListener.kt` in PCBridge. */
const chatLine = (parts: { before?: Letter[], name?: Letter[], message?: Letter[] }): Letter[] => [
    ...(parts.before ? [...parts.before, ...plain(' ')] : []),
    ...(parts.name ?? plain(SAMPLE_NAME)),
    ...plain(': '),
    ...(parts.message ?? plain(SAMPLE_MESSAGE)),
]

const connectionLine = (settings: Record<string, any>): Letter[] => [
    ...plain(settings.before ?? '', settings.color),
    ...plain(SAMPLE_NAME, settings.name_color),
    ...plain(settings.after ?? '', settings.color),
]

/** Breaks a line between words. As in the game, the next lines start with a space. */
const wrap = (letters: Letter[], maxWidth: number): Letter[][] => {
    const lines: Letter[][] = []
    let rest = letters
    while (widthOf(rest) > maxWidth) {
        let end = rest.length
        while (end > 1 && widthOf(rest.slice(0, end)) > maxWidth) {
            end--
        }
        const space = rest.slice(0, end + 1).findLastIndex(({ text }, index) => text === ' ' && index > 0)
        const isBetweenWords = space > 0
        lines.push(rest.slice(0, isBetweenWords ? space : end))
        rest = [...plain(' '), ...rest.slice(isBetweenWords ? space + 1 : end)]
    }

    return [...lines, rest]
}

// The sizes of the interface in Minecraft 26.2, in its own pixels
const WIDTH = 160
const HEIGHT = 120
const LINE_HEIGHT = 9
const CHAT_MARGIN = 4
/** The space for the hotbar below the chat. */
const CHAT_BOTTOM = HEIGHT - 40
const TAB_LIST_TOP = 10
const TAB_HEAD_WIDTH = 9
const TAB_PING_WIDTH = 13
/** Pixels of the canvas for each pixel of the interface. An even number, because symbols have half pixels. */
const SCALE = 6

const createCanvas = (label: string, draw: (context: CanvasRenderingContext2D) => void): HTMLCanvasElement => {
    const canvas = document.createElement('canvas')
    canvas.width = WIDTH * SCALE
    canvas.height = HEIGHT * SCALE
    canvas.setAttribute('role', 'img')
    canvas.setAttribute('aria-label', label)
    const context = canvas.getContext('2d')!
    context.scale(SCALE, SCALE)
    draw(context)

    return canvas
}

const textOf = (letters: Letter[]): string => letters.map(({ text }) => text).join('')

/** Shows messages at the lower left, with the newest at the bottom. */
const chat = (message: Letter[]): HTMLCanvasElement => createCanvas(textOf(message), context => {
    const lines = [...EARLIER_MESSAGES.map(it => plain(it)), message].flatMap(it => wrap(it, WIDTH - CHAT_MARGIN * 2))
    const top = CHAT_BOTTOM - lines.length * LINE_HEIGHT

    context.fillStyle = 'rgba(0, 0, 0, 0.5)'
    context.fillRect(0, top, WIDTH, lines.length * LINE_HEIGHT)
    lines.forEach((line, index) => drawLetters(context, line, CHAT_MARGIN, top + index * LINE_HEIGHT + 1))
})

const drawHead = (context: CanvasRenderingContext2D, left: number, top: number, [hair, skin]: [string, string]): void => {
    context.fillStyle = skin
    context.fillRect(left, top, 8, 8)
    context.fillStyle = hair
    context.fillRect(left, top, 8, 2)
    context.fillRect(left, top + 2, 1, 1)
    context.fillRect(left + 7, top + 2, 1, 1)
    ;[1, 5].forEach(eye => {
        context.fillStyle = '#FFFFFF'
        context.fillRect(left + eye, top + 4, 2, 1)
        context.fillStyle = '#2F5D8C'
        context.fillRect(left + (eye === 1 ? 2 : 5), top + 4, 1, 1)
    })
}

const drawPing = (context: CanvasRenderingContext2D, left: number, top: number): void => {
    for (let bar = 0; bar < 5; bar++) {
        context.fillStyle = '#0A5C0A'
        context.fillRect(left + bar * 2, top + 5 - bar, 2, bar + 3)
        context.fillStyle = '#1FE01F'
        context.fillRect(left + bar * 2, top + 5 - bar, 1, bar + 2)
    }
}

/** Shows the list that opens with the Tab key. */
const tabList = (name: Letter[]): HTMLCanvasElement => createCanvas(textOf(name), context => {
    const players: { name: Letter[], head: [hair: string, skin: string] }[] = [
        { name: plain('Alex'), head: ['#C9702B', '#EFC5A0'] },
        { name: plain('Robin'), head: ['#2B2B30', '#8A5A3C'] },
        { name, head: ['#4A2F22', '#C98F68'] },
    ]
    const nameWidth = Math.max(...players.map(it => widthOf(it.name)))
    const width = TAB_HEAD_WIDTH + nameWidth + TAB_PING_WIDTH
    const left = Math.floor((WIDTH - width) / 2)

    context.fillStyle = 'rgba(0, 0, 0, 0.5)'
    context.fillRect(left - 1, TAB_LIST_TOP - 1, width + 2, players.length * LINE_HEIGHT + 1)
    players.forEach((player, index) => {
        const top = TAB_LIST_TOP + index * LINE_HEIGHT
        context.fillStyle = 'rgba(255, 255, 255, 0.125)'
        context.fillRect(left, top, width, LINE_HEIGHT - 1)
        drawHead(context, left, top, player.head)
        drawLetters(context, player.name, left + TAB_HEAD_WIDTH, top)
        drawPing(context, left + width - 11, top)
    })
})

/**
 * Shows a cosmetic that changes text as in the game, or returns null if a cosmetic of this slot isn't text.
 */
export const createTextPreview = ({ slot, settings }: Cosmetic): HTMLCanvasElement | null => {
    switch (slot) {
        case 'name_color':
            return chat(chatLine({ name: styled(SAMPLE_NAME, settings.colors) }))
        case 'tab_name':
            return tabList(styled(`${settings.prefix ?? ''}${SAMPLE_NAME}${settings.suffix ?? ''}`, settings.colors))
        case 'title':
            return chat(chatLine({ before: styled(`[${settings.text}]`, settings.colors) }))
        case 'chat_icon':
            return chat(chatLine({ before: styled(settings.icon, settings.colors) }))
        case 'chat_color':
            return chat(chatLine({ message: styled(SAMPLE_MESSAGE, settings.colors) }))
        case 'join_message':
        case 'leave_message':
            return chat(connectionLine(settings))
        default:
            return null
    }
}
