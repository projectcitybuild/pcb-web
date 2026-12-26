# Logging In to Other Services

Our website can act as the login for other services, such as our wiki. A user clicks "log in" on the other service, signs in with their website account, and is sent back. __The other service never sees their password.__

This uses OpenID Connect (OIDC), a standard login layer on top of OAuth 2. If you've used "Sign in with Google", our website plays the part of Google here.

The protocol is handled by two packages: Laravel Passport for OAuth, and `admin9/laravel-oidc-server` for the OIDC parts. Our own code connects them to our accounts, 2FA and account activation.

!!! note

    This isn't related to linking a Discord account, where Discord is the login provider and we are the other service. See [Discord role sync](../deployment/discord-integration.md) for that.

## How a login works

```mermaid
sequenceDiagram
    participant User
    participant Service as Other service
    participant Web as Our website
    User->>Service: Clicks "log in"
    Service->>Web: Redirects the user to /oauth/authorize
    Web->>User: Asks for login and 2FA, if needed
    Web->>User: Asks to approve access, unless the service is trusted
    Web->>Service: Redirects back with a short-lived code
    Service->>Web: Exchanges the code for tokens
    Service->>Service: Reads who the user is and logs them in
```

Before showing the approval page, the website makes sure that the login is complete. An account that isn't activated is sent to activate first, and one with 2FA must enter its code. The user then continues where they left off.

A service can also insist on a fresh login, even if the user is already signed in to the website. That's what the separate `/oidc/reauth` page is for.

## What the other service learns

The service requests scopes, and each scope reveals certain details:

| Scope | Details |
|---|---|
| `openid` | `sub`, the account ID |
| `profile` | `name`, `nickname` and `preferred_username`, which are all the username |
| `email` | `email` |

Services should identify users by `sub`. Usernames and email addresses can change, but the account ID doesn't.

To add a detail, list it under a scope in `config/oidc-server.php` and return its value from `Account::resolveOidcClaim()`.

## Connecting a new service

1. In the manage area, open **OAuth Clients** and create a client with the authorization code grant type. Enter the callback URL that the service gives you.

    If we run the service ourselves, select **Trusted service**. Users then aren't asked to approve access.

    Save the client secret straight away, because it's only shown once.

2. Give the service its client ID, its secret and our discovery URL. Most services find everything else from there:

    ```text
    https://projectcitybuild.com/.well-known/openid-configuration
    ```

3. Turn on PKCE with the `S256` method in the service's settings. PKCE is an OAuth protection against stolen login codes, and we reject logins without it.

If a service only supports plain OAuth 2, it can get the user's details from `/oauth/me` instead. That endpoint exists for older integrations, so use OIDC where you can. PKCE is required either way.

## Requirements for our website

Login attempts are tracked in Redis, so OIDC refuses to run without a suitable setup:

- Sessions and the cache must both use Redis, on the same Redis server.
- `SESSION_CONNECTION` and `OIDC_FRESHNESS_REDIS_CONNECTION` must name the same connection.
- In production, `OIDC_ISSUER` must start with `https://`. It defaults to `APP_URL`.

The defaults in `.env.example` meet these for local development.

## Troubleshooting

| Problem | Likely cause |
|---|---|
| 503, "OIDC requires shared Redis-backed sessions..." | One of the requirements above isn't met |
| 503, "OIDC is unavailable while MFA verification bypass is enabled" | The account has 2FA and `TOTP_BYPASS=true`, which is the local default. Set it to `false`, or use an account without 2FA |
| 400, "Authorization code requests require a PKCE S256 challenge" | PKCE isn't turned on in the other service |

## Things to watch for

- **Users approve access on every login, unless the service is trusted.** Approval isn't remembered. As a result, silent login (`prompt=none`) only works for trusted services. Others always get `consent_required`.
- **Only trust services that we run.** A trusted service receives the user's details, including their email, without asking them.
- **We don't say whether an email is verified.** `email_verified` is left out on purpose. Some services require it, or have a setting to trust emails without it.
- **New ways to log in must be recorded.** After a login is fully complete, including 2FA, call `AuthenticationRecorder::markAuthenticated()` as `LoginController` does. Otherwise OIDC doesn't count the user as logged in, and asks them to log in again.

## Where things live

| Concern | Location |
|---|---|
| Scopes and routes | `config/oidc-server.php` |
| Token lifetimes | `app/Core/Support/Passport/PassportServiceProvider.php` |
| Account details | `app/Models/Account.php` |
| Trusted services | `app/Models/OAuthClient.php` |
| PKCE, activation and 2FA checks | `app/Http/Middleware/OidcAuthorizationAccess.php` |
| Redis and HTTPS checks | `app/Http/Middleware/OidcSharedState.php` |
| Fresh login page | `app/Http/Controllers/Front/Auth/OidcReauthenticationController.php` |
| Tests | `tests/Integration/Core/Support/Passport` |
