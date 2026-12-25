import { h, type FunctionalComponent, type VNode } from 'vue'
import { parseDiscordMarkdown, type DiscordMarkdownNode } from '@/admin/Utilities/DiscordMarkdownParser'

function renderNode(node: DiscordMarkdownNode): VNode | string {
    if (node.type === 'text') {
        return node.value
    }

    const isLink = node.href !== undefined

    return h(
        node.tag,
        {
            class: node.className,
            href: node.href,
            target: isLink ? '_blank' : undefined,
            rel: isLink ? 'noopener noreferrer' : undefined,
        },
        node.children.map(renderNode),
    )
}

export const DiscordMarkdown: FunctionalComponent<{ content: string }> = (props) => parseDiscordMarkdown(props.content).map(renderNode)

DiscordMarkdown.props = {
    content: { type: String, required: true },
}
