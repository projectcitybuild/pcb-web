# Game Server Events

When something changes on the website that a Minecraft server needs to know about, such as a new ban, the web app sends that server an event. __An event is an HTTP `POST` from a queued job to the server's web port.__ On the other end is [PCBridge](https://github.com/projectcitybuild/pcbridge), our Minecraft server plugin, which runs a small web server to receive them.

This page covers events going from the web app to a server. For the other direction, where servers report votes, kills and stats to us, read [server event idempotency](server-event-idempotency.md).

## How an event travels

```mermaid
flowchart LR
    Code[Your code] -->|dispatches| Event[Laravel event]
    Event --> Bus[MinecraftEventBusServiceProvider]
    Bus -->|one job per server| Job[Notify... job]
    Job -->|HTTP POST + server token| PCBridge
```

Suppose an admin bans a player:

1. The ban is saved and `MinecraftUuidBanned` is dispatched.
2. `MinecraftEventBusServiceProvider` listens for it and queues one `NotifyUuidBannedJob` for each server.
3. The job posts the ban to `events/ban/uuid` on that server.
4. If the player is online there, PCBridge kicks them.

The code that creates the ban knows nothing about servers or HTTP. It only dispatches the Laravel event. Everything after that lives in `app/Domains/MinecraftEventBus`.

## The events

| Laravel event | Sent when | Path | What PCBridge does |
|---|---|---|---|
| `MinecraftPlayerUpdated` | A player's account link, roles, perks, badges, trophies or social relationships change | `events/player/sync` | Fetches the player's data again from our API, if they're online |
| `MinecraftUuidBanned` | A player ban is created or edited, and is still active | `events/ban/uuid` | Kicks the player, if they're online |
| `IpAddressBanned` | An IP address is banned | `events/ban/ip` | Kicks everyone online from that address |
| `MinecraftConfigUpdated` | An admin saves the Minecraft config | `events/config` | Replaces its config with the one in the event |
| `PlayerMailReceived` | A player receives in-game mail | `events/mail/received` | Shows the player a chat message, if they're online |

The player sync event carries only a UUID. It means "this player is out of date", and PCBridge asks the API for the rest. This lets several quick changes to one player share a single job, because it doesn't matter which change triggered it.

## Which servers receive an event

Every server with a `web_port` set receives every event. A server without one is ignored.

Mail is the exception. It only goes to servers where one of the recipients is currently online.

The job authenticates with the server's token, which must match `web_server.token` in PCBridge's `config.json`. See [server tokens](server-tokens.md) for how those are managed.

## When a server is offline

An event is a prompt to act now, not a guaranteed delivery. If the server is unreachable or returns an error, the queue worker tries the job up to 3 times in total. The retries aren't delayed, so they won't outlast a server restart. Mail is only tried once.

After that the job is marked as failed. This is usually harmless, because PCBridge asks the API for current data at other times:

| Missed event | How the server catches up |
|---|---|
| Player sync | Player data is fetched when the player next joins |
| Ban | Bans are checked whenever a player joins. A player who is already online stays until they leave |
| Config | Fetched when PCBridge starts, or when someone runs `/config reload` in-game |
| Mail | Players are told about mail when they next join |

Keep this in mind when you add an event. __The server should always have another way to get the same information.__

## Adding a new event

1. Create the Laravel event in `MinecraftEventBus/Events`, and dispatch it from the code that makes the change.
2. Create a job in `MinecraftEventBus/Jobs` that calls `PostEventToServer`. Copy an existing job, and choose a [queue](queues-and-scheduled-tasks.md#choosing-a-queue).
3. Listen for the event in `MinecraftEventBusServiceProvider`, and dispatch the job for each server.
4. In PCBridge, add a `WebhookRoute` for the path and a listener that handles it.

Release the PCBridge side first. Otherwise the server responds with a 404 and the jobs fail.

## Things to watch for

- **Dispatch after the database commit.** The job runs in another process, and may start before your transaction has finished. Have the Laravel event implement `ShouldDispatchAfterCommit`, as `MinecraftUuidBanned` does.
- **A missing token doesn't fail the job.** The event is skipped with a log warning, and the job counts as successful. If a server receives nothing but no jobs have failed, check its token first.
- **Only send active bans.** PCBridge kicks the player without checking whether the ban has ended. `PlayerBanService` checks this before it sends the event.
- **`events/warps/sync` is never sent.** PCBridge accepts it, but nothing in the web app sends it.

To find failed events, look for the `Notify...` jobs on the [background jobs page](queues-and-scheduled-tasks.md#the-background-jobs-page).
