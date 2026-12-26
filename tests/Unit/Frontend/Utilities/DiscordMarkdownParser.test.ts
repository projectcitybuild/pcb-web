import assert from 'node:assert/strict'
import test from 'node:test'
import { parseDiscordMarkdown, type DiscordMarkdownNode } from '../../../../resources/js/admin/Utilities/DiscordMarkdownParser.ts'

function escape(value: string): string {
    return value.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
}

/** The HTML that DiscordMarkdown.ts renders for the nodes, without the classes and the fixed link attributes. */
function render(nodes: DiscordMarkdownNode[]): string {
    return nodes.map((node) => {
        if (node.type === 'text') {
            return escape(node.value)
        }

        const href = node.href === undefined ? '' : ` href="${node.href}"`

        return `<${node.tag}${href}>${render(node.children)}</${node.tag}>`
    }).join('')
}

function testEach(name: string, cases: [content: string, expected: string][]) {
    for (const [content, expected] of cases) {
        test(`${name}: ${JSON.stringify(content)}`, () => {
            assert.equal(render(parseDiscordMarkdown(content)), expected)
        })
    }
}

function testUnchanged(name: string, contents: string[]) {
    testEach(name, contents.map((content) => [content, `<p>${escape(content)}</p>`]))
}

testEach('links web addresses', [
    ['[the **rules**](https://example.com/rules)', '<p><a href="https://example.com/rules">the <strong>rules</strong></a></p>'],
    ['See http://example.com/a, or (https://example.com/b).', '<p>See <a href="http://example.com/a">http://example.com/a</a>, or (<a href="https://example.com/b">https://example.com/b</a>).</p>'],
    ['https://example.com/snake_case_name?a=**b**', '<p><a href="https://example.com/snake_case_name?a=**b**">https://example.com/snake_case_name?a=**b**</a></p>'],
    ['(https://example.com/Foo_(bar))', '<p>(<a href="https://example.com/Foo_(bar)">https://example.com/Foo_(bar)</a>)</p>'],
    ['([foo](https://example.com/Foo_(bar)))', '<p>(<a href="https://example.com/Foo_(bar)">foo</a>)</p>'],
    ['https://example.com/a(b [c](https://example.com/a(b)', '<p><a href="https://example.com/a(b">https://example.com/a(b</a> <a href="https://example.com/a(b">c</a></p>'],
    ['**https://example.com/a**', '<p><strong><a href="https://example.com/a">https://example.com/a</a></strong></p>'],
])

testUnchanged('does not link other schemes or relative addresses', [
    '[click](javascript:alert(1))',
    '[click](JavaScript:alert(1))',
    '[click]( javascript:alert(1))',
    '[click](data:text/html;base64,PHNjcmlwdD4=)',
    '[click](vbscript:msgbox(1))',
    '[click](//example.com)',
    '[click](/logout)',
    'javascript:alert(1)',
])

testUnchanged('shows HTML as text', [
    '<script>alert(1)</script>',
    '<img src=x onerror=alert(1)>',
    '&lt;b&gt;',
])

testEach('formats the text between markers', [
    ['**a** __b__ ~~c~~ *d* _e_ ||f||', '<p><strong>a</strong> <u>b</u> <s>c</s> <em>d</em> <em>e</em> <span>f</span></p>'],
    ['***a***', '<p><em><strong>a</strong></em></p>'],
    ['||a ~~b **c *d* e** f~~ g||', '<p><span>a <s>b <strong>c <em>d</em> e</strong> f</s> g</span></p>'],
    ['**a\nb**', '<p><strong>a\nb</strong></p>'],
])

testEach('formats bold and italics inside each other', [
    ['*a **b** c*', '<p><em>a <strong>b</strong> c</em></p>'],
    ['***a** b*', '<p><em><strong>a</strong> b</em></p>'],
    ['*a **b***', '<p><em>a <strong>b</strong></em></p>'],
    ['***a* b**', '<p><strong><em>a</em> b</strong></p>'],
    ['**a *b***', '<p><strong>a <em>b</em></strong></p>'],
    ['_a __b__ c_', '<p><em>a <u>b</u> c</em></p>'],
    ['__a _b___', '<p><u>a <em>b</em></u></p>'],
])

testUnchanged('shows markers without a partner', ['**a', '*a', '__a', '_a', '~~a', '||a', '`a', '```a', '[a](https:', '**a __b ~~c'])

testUnchanged('does not format words and sums that contain markers', ['snake_case_name', '_private_name', 'Steve_Smith_', '2 * 3 * 4'])

testEach('shows escaped markers', [
    ['\\*a\\* \\`b\\` \\|\\|c\\|\\|', '<p>*a* `b` ||c||</p>'],
    ['*a\\*b* **c\\** d** _e\\_f_', '<p><em>a*b</em> <strong>c** d</strong> <em>e_f</em></p>'],
    ['*a\\* _b\\_', '<p>*a* _b_</p>'],
    ['\\# a', '<p># a</p>'],
    ['¯\\_(ツ)_/¯', '<p>¯_(ツ)_/¯</p>'],
])

testEach('does not format code', [
    ['`**a** <@1> https://example.com`', '<p><code>**a** &lt;@1&gt; https://example.com</code></p>'],
    ['``a ` b``', '<p><code>a ` b</code></p>'],
    ['```\n# a\n> **b**\n\n<b>- c</b>\n```', '<pre><code># a\n&gt; **b**\n\n&lt;b&gt;- c&lt;/b&gt;</code></pre>'],
])

testEach('hides the language of a code block, but not its only line', [
    ['```php\necho 1;\n```', '<pre><code>echo 1;</code></pre>'],
    ['```hello```', '<pre><code>hello</code></pre>'],
])

testEach('keeps the text around a code block', [
    ['**a**\n```\nb\n```\n- c', '<p><strong>a</strong></p><pre><code>b</code></pre><ul><li>c</li></ul>'],
])

testEach('shows mentions and custom emoji', [
    ['<@1> <@!2> <@&3> <#4> <:pog:5> <a:dance:6>', '<p><span>@1</span> <span>@2</span> <span>@3</span> <span>#4</span> :pog: :dance:</p>'],
])

testUnchanged('shows tokens that are not complete', ['<@1', '<@abc>', '<#>', '<:pog:>'])

test('shows timestamps as dates', () => {
    const shown = (content: string) => render(parseDiscordMarkdown(content))

    // Mid-November in every timezone.
    assert.match(shown('<t:1700000000>'), /2023/)
    assert.match(shown('<t:1700000000:D>'), /2023/)
    assert.doesNotMatch(shown('<t:1700000000:t>'), /2023|&lt;/)
})

test('shows relative timestamps in the largest whole unit', (context) => {
    const now = 1_700_000_000
    context.mock.timers.enable({ apis: ['Date'], now: now * 1000 })
    const expected = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' })

    for (const [offset, value, unit] of [
        [-59, -59, 'second'],
        [-60, -1, 'minute'],
        [0, 0, 'second'],
        [3 * 3600, 3, 'hour'],
        [2 * 86400, 2, 'day'],
    ] as const) {
        assert.equal(render(parseDiscordMarkdown(`<t:${now + offset}:R>`)), `<p>${expected.format(value, unit)}</p>`)
    }
})

testUnchanged('shows timestamps that are not valid', ['<t:99999999999999999>', '<t:99999999999999999:R>', '<t:1700000000:X>', '<t:abc>'])

testEach('splits a message into blocks', [
    ['a\nb\n\nc', '<p>a\nb</p><p>c</p>'],
    ['# a\n## b\n### c\n-# d', '<h1>a</h1><h2>b</h2><h3>c</h3><small>d</small>'],
    ['a\n- b\n* **c**\nd', '<p>a</p><ul><li>b</li><li><strong>c</strong></li></ul><p>d</p>'],
    ['a\n> b\n> **c**\nd', '<p>a</p><blockquote>b\n<strong>c</strong></blockquote><p>d</p>'],
    ['a\n>>> b\n\n# c', '<p>a</p><blockquote>b\n\n# c</blockquote>'],
])

testUnchanged('shows lines that only look like the start of a block', ['#a', '#### a', '# ', '-a', '>a', '-# '])
