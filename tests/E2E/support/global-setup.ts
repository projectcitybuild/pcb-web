import { prepareDonationCatalogue } from './app'

/**
 * Runs once before the end-to-end tests, so parallel tests don't race to create the same tiers.
 */
export default function globalSetup(): void {
    prepareDonationCatalogue()
}
