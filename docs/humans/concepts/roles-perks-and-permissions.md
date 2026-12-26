# Roles, Perks and Permissions

This doc explains how the app decides what a player can do, both in-game and in the admin panel. For how money turns into a perk, read [Stripe payments](stripe-payments.md).

## The Short Version

There are three separate ideas:

| Concept | Answers | Comes from | Expires? |
|---|---|---|---|
| **Role** | Who are you? (member, builder, moderator) | Staff, or an approved build rank application | No |
| **Perk** | What extras do you have? (more homes, night vision) | A shop purchase | Can do |
| **Web permission** | What can you do in the admin panel? | Your roles | With the role |

"Permission" means two unrelated things in this codebase:

- **Web permissions** (`web.manage.badges.edit`) control the admin panel. Only this app uses them.
- **Permission nodes** (`pcbridge.build.nightvision`) are Minecraft permissions. This app sends them to the game server, where LuckPerms enforces them.

**Entitlements** are the in-game result: everything an account's roles and perks add up to right now.

```mermaid
flowchart LR
    Staff -->|assign| Roles
    Shop[Shop purchase] -->|GrantPerk| Grants[Perk grants]
    Donation --> Tiers[Donation tiers]

    Roles --> ES[EntitlementService]
    Grants --> ES
    Tiers --> ES

    ES --> MC[Minecraft server]
    ES --> Homes[Home limit]
    ES --> Discord[Discord roles]

    Roles --> PR[PermissionsRepository] --> Admin[Admin panel]
```

Perks intentionally have no path to the admin panel - nothing a player can buy should grant staff access.

## Web Permissions

Every permission is a case in [WebManagePermission](../../../app/Domains/Permissions/WebManagePermission.php) or [WebReviewPermission](../../../app/Domains/Permissions/WebReviewPermission.php). Roles store the names they grant in `role_web_permissions`. Staff edit them on the role's permissions page. A role with `is_admin` passes every check.

Check a permission in a controller with the `AuthorizesPermissions` trait:

```php
$this->requires(WebManagePermission::BADGES_EDIT); // 403 if missing
```

In Vue, use `can()` from `usePermissions()`. This only hides UI, so the server must check too.

**To add a permission:** add an enum case, use it, and run `npm run generate:contracts`. It needs no migration, and appears on the role permissions page automatically. Non-admin roles don't have it until someone assigns it.

## Perks and Grants

A **perk** defines an extra: a number of homes, some permission nodes, or both. A **grant** records that an account was given one.

| Table | Holds |
|---|---|
| `perks` | Name, extra homes, and what happens when it's bought again |
| `perk_permissions` | The permission nodes a perk includes |
| `perk_grants` | Who has it, how many, when it starts and ends, and which purchase it came from |
| `shop_item_perks` | Which perks a shop item grants, and for how long |

An account has a perk while it has a grant that has started, hasn't expired and isn't revoked. Grants are never deleted, so the table is also the history.

### Buying the same perk again

`perks.stacking` decides what a second grant does:

| Mode | Effect | Example |
|---|---|---|
| `extend` | Starts when the current grant ends, so it adds time | Night vision for 3 more months |
| `stack` | Starts now and adds to the amount | Two "+5 homes" packs give 10 homes |

### Changing grants

Only write grants through these classes. They lock the account, handle stacking, and tell the servers about the change:

- [GrantPerk](../../../app/Domains/Perks/UseCases/GrantPerk.php) is safe to repeat for the same payment.
- [RevokePerk](../../../app/Domains/Perks/UseCases/RevokePerk.php) ends a grant now. For an `extend` perk, it also moves later grants forward to close the gap.

### Allowed permission nodes

Perks can only include nodes listed in [config/perks.php](../../../config/perks.php). Because perks can be bought, a wildcard or a `group.*` node could give a buyer staff powers in-game. List each node in full, and never add either of those.

## Entitlements

[EntitlementService](../../../app/Domains/Entitlements/Services/EntitlementService.php) is the only place that combines roles, perks and donation tiers:

```php
$entitlements = $entitlementService->for($account);

$entitlements->roles;            // For chat and tab display, and Discord
$entitlements->permissionGroups; // LuckPerms groups, from roles
$entitlements->permissionNodes;  // Permission nodes, from perks
$entitlements->homes->total();
```

It reads and never writes. Nothing is cached, so the result is always current. If you need to know what a player has, ask this service instead of querying grants or roles yourself.

Some rules it applies:

- **Default role:** an account gets the default role if it has no roles other than donor ones. It isn't stored on the account.
- **Homes** are added up across every role and perk. `HomeService` then allows at least one.
- **Duplicates:** a group or node granted twice is listed once, with the latest expiry.
- **Grace period:** timed perks last 12 hours past their expiry, in case a renewal is slightly late.

### Telling other systems about changes

The game servers and Discord hold their own copy, so they need to know when something changes:

```php
EntitlementsChanged::dispatch($account->id);
```

This makes Discord and the Minecraft servers fetch the account's entitlements again. It waits for the current transaction to commit. A change to a perk or a grant does this for you: `GrantPerk`, `RevokePerk` and `SavePerk` raise `AccountPerksChanged`, and `EntitlementsServiceProvider` listens for it. **If you write code that changes an account's roles, dispatch it yourself.**

## Donation Tiers

Donation tiers are older than perks and will eventually be removed. They have their own tables (`donation_tiers`, `donation_perks`) and grant a role instead of a perk. The name `donation_perks` is misleading: those rows have nothing to do with `perks` or `perk_grants`.

[DonationTierRoles](../../../app/Domains/Entitlements/Sources/DonationTierRoles.php) is the only link between donation tiers and entitlements. Don't build new features on them.

## Adding Something New

| You want to | Do this |
|---|---|
| Restrict an admin page | Add a web permission |
| Sell more homes, or an allowed node | Create a perk and a shop item in the admin panel. No code needed. |
| Sell a new permission node | Add it to `config/perks.php`, then create the perk |
| Grant perks from a new source, such as events | Add a case to [PerkGrantSource](../../../app/Domains/Perks/Data/PerkGrantSource.php), then call `GrantPerk` |
| Give perks a new kind of benefit, such as extra warps | Add it to `perks`, and combine it in `EntitlementService` |

## Gotchas

- **Permission nodes don't work in-game yet.** The API sends `permission_groups` and `permission_nodes`, but the PCBridge plugin ignores them and still works from `roles`. Extra homes do work, because this app calculates the limit.
- **Never give the `donator` role web permissions.** Donating attaches it to the account like a staff-assigned role, so every donor would get them. Nothing in the code prevents this.
- **Editing a role doesn't update online players.** Assigning a role does, and so does editing a perk. After changing a role's LuckPerms group or chat display, players see it when they next sync or reconnect. Extra homes apply straight away.
- **Losing homes doesn't delete any.** Players over their limit keep their homes, but can't create more.
- **Homes are counted per player.** Every Minecraft player linked to an account gets the account's full limit.
