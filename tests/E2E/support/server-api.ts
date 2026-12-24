import { request } from 'node:http'
import type { ServerToken } from './app'

/** The domain the API routes answer on, as config('app.api_url') has it. */
const API_HOST = process.env.E2E_API_HOST ?? 'api.localhost'

/**
 * Calls the app as a game server does, and returns the response status.
 *
 * fetch() can't be used because it doesn't let the Host header be set.
 */
export function callServerApi(
    baseURL: string,
    serverToken: ServerToken,
    method: 'POST' | 'PUT',
    path: string,
    body: Record<string, string>,
): Promise<number> {
    const payload = JSON.stringify(body)

    return new Promise((resolve, reject) => {
        const call = request(new URL(path, baseURL), {
            method,
            headers: {
                'host': API_HOST,
                'authorization': `Bearer ${serverToken.token}`,
                'accept': 'application/json',
                'content-type': 'application/json',
                'content-length': Buffer.byteLength(payload),
            },
        }, response => {
            response.resume()
            response.on('end', () => resolve(response.statusCode!))
        })
        call.on('error', reject)
        call.end(payload)
    })
}
