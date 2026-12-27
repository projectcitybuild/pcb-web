<?php

namespace App\Http\Routes;

enum RoutesApi: string
{
    case VERSION = 'version';

    case DISCORD_REVIEW_DISCUSSIONS_ASSOCIATE = 'v3.discord.review-discussions.associate';
    case DISCORD_REVIEW_DISCUSSIONS_MESSAGES_DESTROY = 'v3.discord.review-discussions.messages.destroy';
    case DISCORD_REVIEW_DISCUSSIONS_MESSAGES_UPSERT = 'v3.discord.review-discussions.messages.upsert';
    case DISCORD_REVIEW_DISCUSSIONS_UPDATE = 'v3.discord.review-discussions.update';
    case DISCORD_USERS_ROLES = 'v3.discord.users.roles';

    case PLAYERS_MAIL_DESTROY = 'v3.players.mail.destroy';
    case PLAYERS_MAIL_INDEX = 'v3.players.mail.index';
    case PLAYERS_MAIL_READ = 'v3.players.mail.read';
    case PLAYERS_MAIL_SHOW = 'v3.players.mail.show';
    case PLAYERS_MAIL_STORE = 'v3.players.mail.store';
    case PLAYERS_MAIL_UNREAD = 'v3.players.mail.unread';
    case PLAYERS_MAIL_UNREAD_COUNT = 'v3.players.mail.unread-count';
}
