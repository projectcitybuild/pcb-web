# Game Server Events

When something changes on the website that a Minecraft server needs to know about, such as a new ban, the web app saves an event for that server. __The server asks for its events every 5 seconds. The web app never connects to a server.__ On the server, [PCBridge](https://github.com/projectcitybuild/pcbridge), our Minecraft plugin, does this.

This page covers events going from the web app to a server. For the other direction, where servers report votes, kills and stats to us, read [server event idempotency](server-event-idempotency.md).

## How an event travels

```mermaid
flowchart LR
    Code[Your code] -->|dispatches| Event[Laravel event]
    Event --> Bus[MinecraftEventBusServiceProvider]
    Bus -->|one row per server| Table[(minecraft_server_events)]
    PCBridge -->|polls and acknowledges| Table
    PCBridge -->|fetches current data| API[Other API endpoints]
```

Suppose an admin bans a player:

1. The ban is saved and `MinecraftUuidBanned` is dispatched.
2. `MinecraftEventBusServiceProvider` listens for it and saves a `player_changed` event for each server.
3. Within 5 seconds, PCBridge calls `POST /v3/server/events/poll` and receives the event.
4. If the player is online there, PCBridge fetches their current data. The response contains the ban, so PCBridge kicks them.
5. PCBridge calls the endpoint again with the ID of the event in `acknowledged_ids`, and the web app deletes the event.

The code that creates the ban knows nothing about servers. It only dispatches the Laravel event, which lives in the domain that makes the change, here `app/Domains/MinecraftBans/Events`. Everything after that lives in `app/Domains/MinecraftEventBus`.

## The events

Most events carry no data. They mean "this is out of date", and PCBridge asks the API for the rest. It doesn't matter which change triggered the event, so PCBridge handles several events with the same type and key once.

| Type | Laravel event | Key | What PCBridge does |
|---|---|---|---|
| `player_changed` | `MinecraftPlayerUpdated`, `MinecraftUuidBanned`, `IpAddressBanned` | The player's UUID | Fetches the player's data again, if they're online. Kicks them if they are banned |
| `config_changed` | `MinecraftConfigUpdated` | None | Fetches the Minecraft config |
| `cosmetics_changed` | `CosmeticsUpdated` | None | Fetches the cosmetics |
| `mail_received` | `PlayerMailReceived` | None | Shows the recipients a chat message. This is the only event with its own data |

An IP ban becomes one `player_changed` event for each player who has connected from that address.

PCBridge fetches a player with `POST /v3/server/players/state`. It returns the same data as `connection/authorize`, but doesn't count as a connection.

## Which servers receive an event

Every server with a [server token](server-tokens.md) receives every event. A server without one can't call the API, so nothing is saved for it.

Mail is the exception. It only goes to servers where one of the recipients is currently online.

## When a server is offline

The events wait in the table until the server is back. They expire after 24 hours, or after 10 minutes for mail, and an hourly task removes them. A server that was offline for longer misses nothing important, because it fetches current data when it starts and when a player joins.

If PCBridge can't handle an event, it doesn't acknowledge it, and receives it again at the next request. __An event can therefore arrive twice, and must be safe to repeat.__

## Adding a new event

If the server only needs to know that something changed:

1. Add a case to `ServerEventType`.
2. Dispatch a Laravel event from the code that makes the change, and put its class in the same domain. Listen for it in `MinecraftEventBusServiceProvider`. Call `ServerEventQueue::publishChange()` there.
3. Run `npm run generate:contracts`.
4. In PCBridge, update the API specification, then implement and bind a `ServerEventHandler`.

Only add data to an event if the server can't fetch it later, as with mail.

You can release the two sides in any order, but PCBridge logs and discards events of a type that it doesn't know. Release PCBridge first if those events matter.

## Things to watch for

- **Dispatch inside the transaction.** The event is a row in the same database, so it's saved together with the change, or not at all. If you dispatch after the commit and the process stops in between, the event is lost.
- **Two servers must not share a token.** The token decides which server's events are returned. Two servers with the same token would each receive only some of the events.
- **Rows that don't disappear mean that a server isn't polling.** Look at the oldest row in `minecraft_server_events` for that server, then check its token and the PCBridge log.
