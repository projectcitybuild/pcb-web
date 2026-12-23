# Review Discussions

When someone applies for a builder rank or a staff position, our team discusses it in a Discord thread. A review discussion is a copy of that thread, shown beside the application in the admin area. Reviewers can read what was said without leaving the page, and the conversation is kept even if the thread is deleted.

__The copy only goes one way, from Discord to the website.__ Reviewers write their messages in Discord. The admin area can't post replies.

## How it works

```mermaid
sequenceDiagram
    participant Applicant
    participant Web as Web app
    participant Discord
    participant Bot as Discord bot
    Applicant->>Web: Submits an application
    Web->>Discord: Posts it to a forum channel
    Discord-->>Web: Returns the new thread's ID
    Note over Web: Links the thread to the application
    loop While the team discusses
        Discord->>Bot: Message posted, edited or deleted
        Bot->>Web: Sends the change to our API
    end
```

The web app creates the thread itself, by posting through a Discord webhook. Everything after that comes from our Discord bot, which watches the thread and calls our API.

## Data and statuses

There are two models:

- `ReviewDiscussion` links one application to one Discord thread.
- `ReviewDiscussionMessage` is one message in that thread.

A discussion has one of these statuses:

| Status | Meaning |
|---|---|
| `creating` | The application was submitted, but its thread isn't linked yet |
| `active` | The thread is linked and messages are being copied |
| `archived` | The thread is archived in Discord |
| `deleted` | The thread was deleted. Our copy is kept. This is final |
| `failed` | The thread couldn't be created |

## The bot's API

The bot uses these endpoints under `/v3/discord/review-discussions`:

| Request | Purpose |
|---|---|
| `PUT /{threadId}/messages/{messageId}` | Add or edit a message |
| `DELETE /{threadId}/messages/{messageId}` | Mark a message as deleted |
| `PUT /{threadId}` | Change the thread's status |
| `POST /` | Link an existing thread to an application |

It logs in with the Passport client from the [Discord setup](../deployment/discord-integration.md#1-create-a-passport-client), and its token needs the `discord.review-discussions.write` scope.

Updates from the bot can arrive twice or in the wrong order. The API is designed so that this doesn't matter:

- Sending the same message again updates the existing one.
- An older edit never replaces a newer one.
- A deleted message stays deleted, even if an edit arrives late. The row is kept and marked as deleted.

## Who can see a discussion

These conversations are private to reviewers. __Applicants can never see the discussion about their own application__, even if they're a reviewer themselves.

Each type of application has its own rule, registered in its service provider:

```php-inline
$this->app->make(ReviewDiscussionAccess::class)->registerViewRule(
    subject: StaffApplication::class,
    viewRule: StaffApplicationDiscussionViewRule::class,
);
```

If no rule is registered, nobody can see the discussion. That way, forgetting the rule hides a discussion rather than exposing it.

## Configuration

Each type of application needs a webhook and the ID of the forum channel that the webhook posts to:

| Application | Webhook | Channel ID |
|---|---|---|
| Builder rank | `DISCORD_WEBHOOK_ARCHITECT_FORUM` | `DISCORD_ARCHITECT_FORUM_CHANNEL_ID` |
| Staff | `DISCORD_WEBHOOK_STAFF_APPLICATION_FORUM` | `DISCORD_STAFF_APPLICATION_FORUM_CHANNEL_ID` |

`DISCORD_GUILD_ID`, the ID of our Discord server, is also required.

## Adding discussions to something else

Staff applications are the simplest example to copy. In `app/Domains/StaffApplications`, look at how it:

1. Creates the discussion when the application is submitted (`CreateStaffApplication`).
2. Posts to Discord with a `threadName`, which is what creates the thread, and handles failure (`StaffAppSubmittedNotification`).
3. Links the thread once Discord responds, and registers the view rule (`StaffApplicationsServiceProvider`).

Your model also needs the `HasReviewDiscussions` trait and an entry in the morph map in `AppServiceProvider`. To let the bot link existing threads to it, add it to `ReviewDiscussionAssociationController` and its form request.

Finally, show the discussion on your admin page with the `ReviewDiscussion.vue` component, and add an endpoint for loading older messages.

## Things to watch for

- **The channel ID must match the webhook.** If it's wrong, the thread is still created and linked, but the bot's messages are rejected because they come from a different channel than expected. An active discussion that stays empty is the usual sign.
- **Discussions stuck on `creating` point to the queue.** The Discord post is a queued job, so check the [background jobs page](queues-and-scheduled-tasks.md#the-background-jobs-page).
- **A `failed` discussion isn't retried automatically.** The application itself is unaffected. If a thread does exist, it can be linked with `POST /`.
