# Server Tokens

A server token is the credential that ties an API request to a Minecraft server. Game servers (and trusted first-party tools like PCBridge) use it to call the `/v3/server` endpoints, and the web app uses the same token when it sends events back to a server. Everything about a server's identity on the API side comes from its token.

Tokens are not user accounts or Passport clients. They are plain bearer credentials stored in the `server_tokens` table, one or more per server.

## The model

Data is represented as a `ServerToken` model.

Each row in `server_tokens` links a token string to a server:

| Column | Purpose |
|---|---|
| `token` | The secret string sent in the `Authorization` header |
| `server_id` | The server this token acts for |
| `description` | Free text noting what consumes the token (for example, "PCBridge") |
| `allowed_ips` | Optional comma-separated list of IPs allowed to use the token |

Admins create and manage tokens in the admin area under the server token pages. Creating a token requires the `web.manage.server_tokens.edit` permission. The form pre-fills a random value, but an admin can type their own.

## Inbound requests: servers calling the API

Requests from a game server must send the token as a bearer header:

```
Authorization: Bearer <token>
```

The `require-server-token` middleware (`RequireServerToken`) runs before each `/v3/server` route. It does three things:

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

## Outbound events: the web app calling a server

The relationship also works in reverse. When the web app needs to push something to a game server, `PostEventToServer` sends the server's token as a bearer header to the server's web port.

Note that this lookup is simpler than the inbound one. It finds the first token that matches the server, with no ordering:

```php-inline
ServerToken::where('server_id', $server->id)->first();
```

If no token exists, the event is skipped and a warning is logged. Nothing fails loudly, so check the logs if a server stops receiving events.

## Things to watch for

- **Tokens are stored in plaintext.** The database holds the actual secret, so treat database access as access to every server credential.
- **Outbound and inbound share the same row.** Changing or deleting a token affects both directions, so check what the game server expects before rotating it.
- **Outbound picks an arbitrary token.** If a server has more than one token, the one used for outbound calls isn't guaranteed. Keep one token per server unless you have a reason not to.
- **New tokens are attached to the first server.** `ServerTokenController::store()` still has a `TODO: remove server_id column` and assigns `Server::first()`, because the form doesn't ask for a server. Only one server is supported in practice until that's resolved.
- **Don't put the token in a URL or request body.** Only the `Authorization` header is accepted. Query strings and bodies are never checked for a token.
