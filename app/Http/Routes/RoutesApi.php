<?php

namespace App\Http\Routes;

enum RoutesApi: string
{
    case VERSION = 'version';
    case DISCORD = 'v3.discord.';
    case REVIEW_DISCUSSIONS = 'v3.discord.review-discussions.';
    case MESSAGES = 'v3.discord.review-discussions.messages.';
    case UPSERT = 'v3.discord.review-discussions.messages.upsert';
    case MESSAGES_DESTROY = 'v3.discord.review-discussions.messages.destroy';
    case UPDATE = 'v3.discord.review-discussions.update';
    case ASSOCIATE = 'v3.discord.review-discussions.associate';
    case USERS_ROLES = 'v3.discord.users.roles';
    case PLAYERS_MAIL = 'v3.players.mail.';
    case INDEX = 'v3.players.mail.index';
    case STORE = 'v3.players.mail.store';
    case UNREAD_COUNT = 'v3.players.mail.unread-count';
    case SHOW = 'v3.players.mail.show';
    case READ = 'v3.players.mail.read';
    case UNREAD = 'v3.players.mail.unread';
    case DESTROY = 'v3.players.mail.destroy';
}
