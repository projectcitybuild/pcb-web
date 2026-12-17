# Discord role sync

The website decides which Discord roles each linked account should have. A separate Discord bot applies those roles, so the web app never calls the Discord API for role changes.

The flow looks like this:

```text
Web app ──signed request: "sync user X"──▶ Discord bot
Discord bot ──reads desired roles (Passport client token)──▶ Web app
Discord bot ──adds/removes roles──▶ Discord
```

The web app sends a signed request to the bot whenever a linked account changes. The bot then reads the user's desired roles from the web app and makes the Discord calls itself. The rest of this page is the one-time setup for both sides.

## 1. Create a Passport client

The bot reads role data from the web app using a client credentials token, so it needs its own Passport client. Create one with:

```shell
php artisan passport:client --client --name="Discord"
```

Passport shows the client secret only once. It's stored hashed, as Passport 13 always hashes client secrets. Keep the client ID, since you'll need it for `DISCORD_PASSPORT_CLIENT_ID` in step 4.

## 2. Create a webhook secret

Generate a random string and set it on both the web app and the bot. The web app uses it to sign every request it sends to the bot: it computes an HMAC-SHA256 over `timestamp.body` and sends the result in the `X-Discord-Signature` header, along with `X-Discord-Timestamp`. The bot recomputes the signature with the same secret to confirm the request came from the web app.

## 3. Configure Discord login and callback

Create a Discord application if one doesn't already exist.

Register this callback URI in the Discord application:

```text
<base url>/account/settings/discord/callback
```

Replace `<base url>` with `http://localhost` for local development. In production, use `https://projectcitybuild.com`. The value must match `DISCORD_REDIRECT_URI` exactly.

## 4. Configure .env variables

| Variable | Source/purpose |
| --- | --- |
| `DISCORD_CLIENT_ID` | OAuth client ID from the Discord application |
| `DISCORD_CLIENT_SECRET` | OAuth client secret from the Discord application |
| `DISCORD_REDIRECT_URI` | The callback URI from step 3 |
| `DISCORD_GUILD_ID` | The Discord server ID. In Discord, right-click the server and choose **Copy Server ID** |
| `DISCORD_PASSPORT_CLIENT_ID` | The client ID of the Passport client from step 1. This is the ID, not the secret. |
| `DISCORD_BOT_CALLBACK_URL` | The bot's webhook endpoint. Typically `http://pcb-discord-bot:3000/webhooks/discord/role-sync` when both run as containers on the same network. |
| `DISCORD_CALLBACK_SECRET` | The secret from step 2 |

Also set `SESSION_CONNECTION=default`. The defaults for all of these are listed in `.env.example`.

Outside local and testing environments, `DISCORD_BOT_CALLBACK_URL` must use HTTPS. The one exception is plain `http://` to the internal `pcb-discord-bot` host, which the web app allows so the bot can run as a sibling container. Requests to any other plain-HTTP URL fail before they're sent.

## 5. Map roles and set bot permissions

1. In the manage area, open **Roles** and switch to the **Discord Role Mappings** tab.
2. Add a mapping for each website role and its matching Discord role.
3. Give the bot the **Manage Roles** permission in Discord.
4. Place the bot's highest role above every mapped role. Discord won't let a bot assign a role that is equal to or higher than its own.
