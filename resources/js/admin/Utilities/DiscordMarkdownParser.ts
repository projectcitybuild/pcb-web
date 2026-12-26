export type DiscordMarkdownTag =
    | 'p'
    | 'h1'
    | 'h2'
    | 'h3'
    | 'small'
    | 'blockquote'
    | 'ul'
    | 'li'
    | 'pre'
    | 'code'
    | 'strong'
    | 'em'
    | 'u'
    | 's'
    | 'span'
    | 'a'

export type DiscordMarkdownNode =
    | { type: 'text', value: string }
    | { type: 'element', tag: DiscordMarkdownTag, children: DiscordMarkdownNode[], className?: string, href?: string }

interface InlineRule {
    pattern: RegExp,
    build: (match: RegExpExecArray, previous: string | undefined) => DiscordMarkdownNode | null,
}

const SPOILER_CLASS = 'cursor-pointer rounded bg-surface-muted text-transparent select-none hover:text-foreground'
const MENTION_CLASS = 'font-medium text-primary-active'
const LINK_CLASS = 'break-all text-primary-active underline-offset-2 hover:underline'

const BLOCK_START_PATTERNS = [/^>>> /, /^> /, /^#{1,3} /, /^-# /, /^[-*] /]

const INLINE_CODE_CLASS = 'rounded bg-surface-muted px-1 py-0.5 font-mono text-[0.85em]'
const CODE_BLOCK_CLASS = 'my-1 overflow-x-auto rounded-md bg-surface-muted p-2 font-mono text-xs whitespace-pre'
const HEADING_CLASSES: Record<'h1' | 'h2' | 'h3', string> = {
    h1: 'text-lg font-semibold',
    h2: 'text-base font-semibold',
    h3: 'text-sm font-semibold',
}

const TIMESTAMP_FORMATS: Record<string, Intl.DateTimeFormatOptions> = {
    t: { timeStyle: 'short' },
    T: { timeStyle: 'medium' },
    d: { dateStyle: 'short' },
    D: { dateStyle: 'long' },
    f: { dateStyle: 'long', timeStyle: 'short' },
    F: { dateStyle: 'full', timeStyle: 'short' },
}

const RELATIVE_UNITS: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 31536000],
    ['month', 2592000],
    ['day', 86400],
    ['hour', 3600],
    ['minute', 60],
    ['second', 1],
]

const text = (value: string): DiscordMarkdownNode => ({ type: 'text', value })

function element(
    tag: DiscordMarkdownTag,
    children: DiscordMarkdownNode[],
    attributes: { className?: string, href?: string } = {},
): DiscordMarkdownNode {
    return { type: 'element', tag, children, ...attributes }
}

function isWordChar(char: string | undefined): boolean {
    return char !== undefined && /\w/.test(char)
}

function formatRelative(date: Date): string {
    const seconds = Math.round((date.getTime() - Date.now()) / 1000)
    const [unit, size] = RELATIVE_UNITS.find(([, unitSize]) => Math.abs(seconds) >= unitSize) ?? RELATIVE_UNITS[RELATIVE_UNITS.length - 1]

    return new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' }).format(Math.round(seconds / size), unit)
}

function formatTimestamp(seconds: string, style: string = 'f'): string | null {
    const date = new Date(Number(seconds) * 1000)

    if (Number.isNaN(date.getTime())) {
        return null
    }

    if (style === 'R') {
        return formatRelative(date)
    }

    return new Intl.DateTimeFormat(undefined, TIMESTAMP_FORMATS[style]).format(date)
}

const INLINE_RULES: InlineRule[] = [
    // Escaped punctuation such as \* renders as the literal character.
    { pattern: /^\\([!-\/:-@\[-`{-~])/, build: (match) => text(match[1]) },
    { pattern: /^(`+)(?!`)([\s\S]*?[^`])\1(?!`)/, build: (match) => element('code', [text(match[2])], { className: INLINE_CODE_CLASS }) },
    // Brackets that open and close inside a URL belong to it, e.g. https://en.wikipedia.org/wiki/Creeper_(Minecraft).
    { pattern: /^\[([^\]\n]+)\]\((https?:\/\/(?:\([^\s()]*\)|[^\s)])+)\)/, build: (match) => element('a', parseInline(match[1]), { href: match[2], className: LINK_CLASS }) },
    { pattern: /^https?:\/\/(?:\([^\s<>()]*\)|\((?![^\s<>()]*\))|[^\s<>(])*(?:\([^\s<>()]*\)|[^\s<>.,!?;:()])/, build: (match) => element('a', [text(match[0])], { href: match[0], className: LINK_CLASS }) },
    { pattern: /^\|\|([\s\S]+?)\|\|/, build: (match) => element('span', parseInline(match[1]), { className: SPOILER_CLASS }) },
    { pattern: /^\*\*\*([\s\S]+?)\*\*\*/, build: (match) => element('em', [element('strong', parseInline(match[1]))]) },
    // In bold and italics, an escaped marker is part of the text, and the inner marker of a run such as *** closes first.
    // The first lookahead leaves "***a** b*" to the italics rule, because its bold part closes before its italic part.
    { pattern: /^\*\*(?!\*[^*]+\*\*(?!\*))((?:\\[\s\S]|[^\\])+?)\*\*(?!\*)/, build: (match) => element('strong', parseInline(match[1])) },
    { pattern: /^__((?:\\[\s\S]|[^\\])+?)__(?!_)/, build: (match) => element('u', parseInline(match[1])) },
    { pattern: /^~~([\s\S]+?)~~/, build: (match) => element('s', parseInline(match[1])) },
    { pattern: /^\*(?=\S)((?:\*\*|\\[\s\S]|\s+(?:\*\*|\\[\s\S]|[^\s*\\])|[^\s*\\])+?)\*(?!\*)/, build: (match) => element('em', parseInline(match[1])) },
    {
        // Underscores inside words (e.g. snake_case_name) are not emphasis.
        pattern: /^_(?=\S)((?:__|\\[\s\S]|[^\\_])+?)_(?!\w)/,
        build: (match, previous) => (isWordChar(previous) ? null : element('em', parseInline(match[1]))),
    },
    { pattern: /^<@[!&]?(\d+)>/, build: (match) => element('span', [text(`@${match[1]}`)], { className: MENTION_CLASS }) },
    { pattern: /^<#(\d+)>/, build: (match) => element('span', [text(`#${match[1]}`)], { className: MENTION_CLASS }) },
    { pattern: /^<a?:(\w+):\d+>/, build: (match) => text(`:${match[1]}:`) },
    { pattern: /^<t:(-?\d+)(?::([tTdDfFR]))?>/, build: (match) => text(formatTimestamp(match[1], match[2]) ?? match[0]) },
]

function parseInline(input: string): DiscordMarkdownNode[] {
    const nodes: DiscordMarkdownNode[] = []
    let plain = ''
    let index = 0

    while (index < input.length) {
        const rest = input.slice(index)
        const previous = input[index - 1]
        let matched = false

        for (const rule of INLINE_RULES) {
            const match = rule.pattern.exec(rest)

            if (match === null) {
                continue
            }

            const node = rule.build(match, previous)

            if (node === null) {
                continue
            }

            if (plain !== '') {
                nodes.push(text(plain))
                plain = ''
            }

            nodes.push(node)
            index += match[0].length
            matched = true
            break
        }

        if (!matched) {
            plain += input[index]
            index++
        }
    }

    if (plain !== '') {
        nodes.push(text(plain))
    }

    return nodes
}

function parseCodeBlock(raw: string): DiscordMarkdownNode {
    // A leading "language" line (e.g. ```php) is dropped; it is not displayed.
    const withoutLanguage = raw.replace(/^\w*\n/, '')

    return element('pre', [element('code', [text(withoutLanguage.replace(/\n$/, ''))])], { className: CODE_BLOCK_CLASS })
}

function startsBlock(line: string): boolean {
    return BLOCK_START_PATTERNS.some((pattern) => pattern.test(line))
}

function parseProse(prose: string): DiscordMarkdownNode[] {
    const lines = prose.split('\n')
    const blocks: DiscordMarkdownNode[] = []
    let index = 0

    while (index < lines.length) {
        const line = lines[index]

        if (line.trim() === '') {
            index++
            continue
        }

        if (line.startsWith('>>> ')) {
            const quoted = [line.slice(4), ...lines.slice(index + 1)]
            blocks.push(element('blockquote', parseInline(quoted.join('\n')), { className: 'border-l-4 border-border pl-2 text-muted' }))
            break
        }

        if (line.startsWith('> ')) {
            const quoted: string[] = []

            while (index < lines.length && lines[index].startsWith('> ')) {
                quoted.push(lines[index].slice(2))
                index++
            }

            blocks.push(element('blockquote', parseInline(quoted.join('\n')), { className: 'border-l-4 border-border pl-2 text-muted' }))
            continue
        }

        const heading = /^(#{1,3}) (.+)$/.exec(line)

        if (heading !== null) {
            const tag = heading[1].length === 1 ? 'h1' : heading[1].length === 2 ? 'h2' : 'h3'
            const className = HEADING_CLASSES[tag]
            blocks.push(element(tag, parseInline(heading[2]), { className }))
            index++
            continue
        }

        const subtext = /^-# (.+)$/.exec(line)

        if (subtext !== null) {
            blocks.push(element('small', parseInline(subtext[1]), { className: 'text-xs text-muted' }))
            index++
            continue
        }

        if (/^[-*] /.test(line)) {
            const items: DiscordMarkdownNode[] = []

            while (index < lines.length && /^[-*] /.test(lines[index])) {
                items.push(element('li', parseInline(lines[index].slice(2))))
                index++
            }

            blocks.push(element('ul', items, { className: 'list-disc pl-5' }))
            continue
        }

        // The first line is always consumed so the loop can't stall on a line that starts a block but fails its pattern.
        const paragraph = [line]
        index++

        while (index < lines.length && lines[index].trim() !== '' && !startsBlock(lines[index])) {
            paragraph.push(lines[index])
            index++
        }

        blocks.push(element('p', parseInline(paragraph.join('\n')), { className: 'mt-2 first:mt-0' }))
    }

    return blocks
}

/**
 * Parses Discord's message markdown into a tree of nodes.
 *
 * The output is plain data: no HTML is produced, so rendering the nodes cannot inject markup.
 */
export function parseDiscordMarkdown(content: string): DiscordMarkdownNode[] {
    const blocks: DiscordMarkdownNode[] = []
    let cursor = 0

    for (const match of content.matchAll(/(?<!\\)```([\s\S]*?)```/g)) {
        const start = match.index

        blocks.push(...parseProse(content.slice(cursor, start)))
        blocks.push(parseCodeBlock(match[1]))
        cursor = start + match[0].length
    }

    blocks.push(...parseProse(content.slice(cursor)))

    return blocks
}
