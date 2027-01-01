import { closeDismissibleMenus } from './menu-toggles'

const closeDelay = 280
const edgeMargin = 12
const slideDistance = 50

const wideScreen = window.matchMedia('(min-width: 64rem)')

/**
 * The menus of the navigation bar. On wide screens they open on hover, and one shared background glides
 * between them. On small screens they fold out inside the main menu.
 */
const mountNavbarMenus = (navbar: HTMLElement, pane: HTMLElement): void => {
    const toggles = Array.from(navbar.querySelectorAll<HTMLButtonElement>('[data-navbar-menu]'))
    let openToggle: HTMLButtonElement | null = null
    let isPinned = false // Opened with a click, so it stays open when the pointer leaves
    let closeTimer: number | undefined

    const getPanel = (toggle: HTMLButtonElement): HTMLElement => {
        const panel = document.getElementById(toggle.getAttribute('aria-controls') ?? '')

        if (!panel) {
            throw new Error('A navigation menu is missing its panel.')
        }

        return panel
    }

    const getPanelX = (toggle: HTMLButtonElement, panel: HTMLElement): number => {
        const navbarLeft = navbar.getBoundingClientRect().left
        const { left, width } = toggle.getBoundingClientRect()
        const centred = left - navbarLeft + width / 2 - panel.offsetWidth / 2

        return Math.max(edgeMargin, Math.min(navbar.clientWidth - panel.offsetWidth - edgeMargin, centred))
    }

    const setX = (element: HTMLElement, x: number): void => {
        element.style.setProperty('--navbar-x', `${x}px`)
    }

    const placeWithoutAnimation = (element: HTMLElement, x: number): void => {
        element.style.transition = 'none'
        setX(element, x)
        void element.offsetWidth // Applies the position before the animation is turned back on
        element.style.transition = ''
    }

    const close = (): void => {
        window.clearTimeout(closeTimer)
        isPinned = false

        if (openToggle) {
            openToggle.setAttribute('aria-expanded', 'false')
            getPanel(openToggle).classList.remove('is-open')
            pane.classList.remove('is-open')
            openToggle = null
        }
    }

    const open = (toggle: HTMLButtonElement): void => {
        if (toggle === openToggle) {
            return
        }

        const previousToggle = openToggle
        const panel = getPanel(toggle)

        if (wideScreen.matches) {
            const x = getPanelX(toggle, panel)

            closeDismissibleMenus()

            if (previousToggle) {
                const previousPanel = getPanel(previousToggle)
                const direction = toggles.indexOf(toggle) > toggles.indexOf(previousToggle) ? 1 : -1

                placeWithoutAnimation(panel, getPanelX(previousToggle, previousPanel) + direction * slideDistance)
                setX(previousPanel, x - direction * slideDistance)
            } else {
                placeWithoutAnimation(panel, x)
            }

            setX(panel, x)
            setX(pane, x)
            pane.style.setProperty('--navbar-width', `${panel.offsetWidth}px`)
            pane.style.setProperty('--navbar-height', `${panel.offsetHeight}px`)
            pane.classList.add('is-open')
        }

        if (previousToggle) {
            previousToggle.setAttribute('aria-expanded', 'false')
            getPanel(previousToggle).classList.remove('is-open')
        }

        toggle.setAttribute('aria-expanded', 'true')
        panel.classList.add('is-open')
        openToggle = toggle
    }

    const closeSoon = (): void => {
        window.clearTimeout(closeTimer)
        closeTimer = window.setTimeout(() => {
            if (!isPinned) {
                close()
            }
        }, closeDelay)
    }

    toggles.forEach(toggle => {
        toggle.addEventListener('click', () => {
            if (toggle === openToggle && isPinned) {
                close()

                return
            }

            open(toggle)
            isPinned = true
        })
    })

    navbar.addEventListener('pointerover', event => {
        if (event.pointerType !== 'mouse' || !wideScreen.matches || !(event.target instanceof Element)) {
            return
        }

        window.clearTimeout(closeTimer)

        const toggle = event.target.closest<HTMLButtonElement>('[data-navbar-menu]')

        if (toggle) {
            open(toggle)
        } else if (event.target.closest('[data-navbar-link]')) {
            close()
        } else if (!event.target.closest('.navbar-panel')) {
            closeSoon()
        }
    })

    navbar.addEventListener('pointerleave', () => {
        if (wideScreen.matches) {
            closeSoon()
        }
    })

    navbar.addEventListener('focusout', event => {
        if (wideScreen.matches && event.relatedTarget instanceof Node && !navbar.contains(event.relatedTarget)) {
            close()
        }
    })

    document.addEventListener('click', event => {
        if (
            wideScreen.matches
            && openToggle
            && event.target instanceof Node
            && !openToggle.contains(event.target)
            && !getPanel(openToggle).contains(event.target)
        ) {
            close()
        }
    })

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !openToggle || !wideScreen.matches) {
            return
        }

        const toggle = openToggle
        const hadFocus = toggle === document.activeElement || getPanel(toggle).contains(document.activeElement)

        close()

        if (hadFocus) {
            toggle.focus()
        }
    })

    // A click inside an iframe, such as the live map, does not reach this page. It only takes the focus away
    window.addEventListener('blur', () => {
        if (wideScreen.matches) {
            close()
        }
    })
    window.addEventListener('resize', () => {
        if (wideScreen.matches) {
            close()
        }
    })
    wideScreen.addEventListener('change', close)
}

/** One highlight that glides between the rows of a menu. */
const mountRowHighlight = (container: HTMLElement): void => {
    const highlight = document.createElement('span')
    highlight.setAttribute('aria-hidden', 'true')
    highlight.className = 'navbar-highlight'
    container.prepend(highlight)
    container.classList.add('has-navbar-highlight')

    const moveTo = (row: HTMLElement): void => {
        const isFirstRow = !highlight.classList.contains('is-visible')
        const containerBounds = container.getBoundingClientRect()
        const rowBounds = row.getBoundingClientRect()

        if (isFirstRow) {
            highlight.style.transition = 'none'
        }

        highlight.style.width = `${rowBounds.width}px`
        highlight.style.height = `${rowBounds.height}px`
        highlight.style.transform = `translate(${rowBounds.left - containerBounds.left}px, ${rowBounds.top - containerBounds.top + container.scrollTop}px)`

        if (isFirstRow) {
            void highlight.offsetWidth // Applies the position before the animation is turned back on
            highlight.style.transition = ''
        }

        highlight.classList.add('is-visible')
    }

    container.addEventListener('pointerover', event => {
        const row = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-navbar-item]') : null

        if (row && event.pointerType === 'mouse') {
            moveTo(row)
        }
    })
    container.addEventListener('pointerleave', () => {
        highlight.classList.remove('is-visible')
    })
}

document.querySelectorAll<HTMLElement>('[data-navbar-menus]').forEach(navbar => {
    const pane = navbar.querySelector<HTMLElement>('[data-navbar-pane]')

    if (!pane) {
        throw new Error('The navigation bar is missing its menu background.')
    }

    mountNavbarMenus(navbar, pane)
    navbar.querySelectorAll<HTMLElement>('[data-navbar-rows]').forEach(mountRowHighlight)
})
