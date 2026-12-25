const homeHero = document.querySelector<HTMLElement>('.home-hero')

if (homeHero) {
    const markBackgroundLoaded = (): void => {
        homeHero.classList.add('is-background-loaded')
    }

    const backgroundImage = getComputedStyle(homeHero, '::before').backgroundImage
    const backgroundImageUrl = backgroundImage.match(/url\(["']?(.*?)["']?\)/)?.[1]

    if (!backgroundImageUrl) {
        markBackgroundLoaded()
    } else {
        const image = new Image()

        image.addEventListener('load', markBackgroundLoaded, { once: true })
        image.addEventListener('error', markBackgroundLoaded, { once: true })
        image.src = backgroundImageUrl

        if (image.complete) {
            markBackgroundLoaded()
        }
    }
}
