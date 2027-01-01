import { createApp } from 'vue'
import DonationDialog from './donate/DonationDialog.vue'
import InstagramCarousel from './home/InstagramCarousel.vue'

// Inform Vite where static assets are located
import.meta.glob([
    '../../images/**',
]);

import './forms/player-report-form'
import './forms/staff-application-form'

import './site/menu-toggles'
import './site/navbar-menus'
import './site/sticky-navbar'
import './home/home-hero-background'
import './home/home-reveal'
import './site/server-address-copy'
import './forms/mfa-code-input'
import './vote/vote-countdown'
import './mail/mail-minimessage'
import './mail/mail-recipient-lookup'

document.querySelectorAll<HTMLElement>('[data-session-activity-scroll]').forEach(scrollContainer => {
    scrollContainer.scrollLeft = scrollContainer.scrollWidth
})

const cosmeticPreviewContainers = document.querySelectorAll<HTMLElement>('[data-cosmetic]')

if (cosmeticPreviewContainers.length > 0) {
    void import('./shop/cosmetic-preview')
        .then(({ mountCosmeticPreview }) => {
            cosmeticPreviewContainers.forEach(mountCosmeticPreview)
        })
        .catch(error => {
            console.error('Unable to load the cosmetic previews.', error)
        })
}

const playerSkinViewerContainer = document.querySelector<HTMLElement>('[data-player-skin-viewer]')

if (playerSkinViewerContainer) {
    void import('./profile/player-skin-viewer')
        .then(({ mountPlayerSkinViewer }) => {
            mountPlayerSkinViewer(playerSkinViewerContainer)
        })
        .catch(error => {
            console.error('Unable to load the 3D player skin viewer.', error)

            const fallback = playerSkinViewerContainer.querySelector<HTMLImageElement>('[data-player-skin-fallback]')
            const status = playerSkinViewerContainer.querySelector<HTMLElement>('[data-player-skin-status]')

            if (fallback) {
                fallback.hidden = false
                fallback.classList.remove('hidden')
            }

            if (status) {
                status.textContent = '3D preview unavailable. Showing a static preview.'
            }
        })
}

document.querySelectorAll<HTMLFormElement>('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault()
        }
    })
})

const instagramCarouselElement = document.querySelector<HTMLElement>('#instagram-carousel-app')

if (instagramCarouselElement) {
    createApp(InstagramCarousel).mount(instagramCarouselElement)
}

const donationDialogElement = document.querySelector<HTMLElement>('#donation-dialog-app')

if (donationDialogElement) {
    const { authenticated, checkoutUrl, csrfToken, loginUrl } = donationDialogElement.dataset

    if (authenticated === undefined || !checkoutUrl || !csrfToken || !loginUrl) {
        throw new Error('The donation dialog is missing required configuration.')
    }

    createApp(DonationDialog, {
        authenticated: authenticated === 'true',
        checkoutUrl,
        csrfToken,
        loginUrl,
    }).mount(donationDialogElement)
}
