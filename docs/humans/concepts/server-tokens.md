# Server Tokens

A server token is the credential that ties an API request to a Minecraft server. Game servers (and trusted first-party tools like PCBridge) use it to call the `/v3` endpoints. This includes fetching the events that the web app has for the server. Everything about a server's identity on the API side comes from its token.

Tokens are not user accounts or Passport clients. They are plain bearer credentials stored in the `minecraft_server_tokens` table, one or more per server.

## The model

Data is represented as a `ServerToken` model.

Each row in `minecraft_server_tokens` links a token string to a server:

| Column | Purpose |
|---|---|
| `token` | The secret string, encrypted at rest |
| `token_hash` | SHA-256 hash of the secret. Requests are matched against this column |
| `server_id` | The server this token acts for |
| `description` | Free text noting what consumes the token (for example, "PCBridge") |
| `allowed_ips` | Optional comma-separated list of IPs allowed to use the token |

Admins create and manage tokens in the admin area under the server token pages. Creating a token requires the `web.manage.server_tokens.edit` permission. The form pre-fills a random value, but an admin can type their own. The token is shown once, on the list page straight after creation, and can't be viewed again. The list and edit pages never display it. To rotate a token, delete it and create a new one.

## Calling the API

Requests from a game server must send the token as a bearer header:

```
Authorization: Bearer <token>
```

The `require-server-token` middleware (`RequireServerToken`) runs before every `/v3` route, reads included, because the responses contain private data such as the last location of a player. The only exception is `/v3/discord`, which has [its own authentication](../deployment/discord-integration.md). The middleware is on one route group in [routes/api.php](../../../routes/api.php), so a new route inside that group needs no extra setup.

The middleware does three things:

1. Reads the `Bearer` value from the header. A missing or malformed header returns `401`.
2. Looks up the token. An unknown token returns `401`.
3. Checks the caller's IP against `allowed_ips`, if set. A disallowed IP returns `403`.

If all three pass, the middleware stores the token's `server_id` on the request. Controllers read it from there, never from the request body:

```php-inline
$serverId = (int) $request->attributes->get(
    RequireServerToken::SERVER_ID_ATTRIBUTE,
);
```

This is what makes the server identity trustworthy. A server can't claim to be a different server by changing a field in its payload. It can only act for the server its token belongs to. The same rule underpins the [server event idempotency](server-event-idempotency.md) receipts, which are keyed by this `server_id`.

### IP allowlisting

Leave `allowed_ips` empty to accept the token from any address. When it's set, the check happens after the token is validated, so a wrong IP gets a `403` rather than a `401`. Use it for any token whose server has a fixed address, as this adds additional security.

## Things to watch for

- **Give each server its own token.** The token decides which server receives an event, so two servers that share a token would each miss events. See [game server events](game-server-events.md).
- **A server without a token receives no events.** The web app doesn't save events for it, and doesn't log a warning.
- **Tokens are encrypted as well as hashed.** `token` is stored with Laravel's `encrypted` cast, and `token_hash` (SHA-256) handles lookups. Database access alone doesn't reveal the token, but anyone with the database and `APP_KEY` can decrypt it.
- **Don't put the token in a URL or request body.** Only the `Authorization` header is accepted. Query strings and bodies are never checked for a token.
