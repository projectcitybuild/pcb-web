<?php

namespace App\Domains\Cosmetics\Data;

/**
 * The Minecraft particles that a cosmetic can use. PCBridge shows any particle that needs no extra data, but the
 * previews need to be taught how each one looks.
 */
enum CosmeticParticle: string
{
    case CHERRY_LEAVES = 'cherry_leaves';
    case CLOUD = 'cloud';
    case COPPER_FIRE_FLAME = 'copper_fire_flame';
    /** The only one with colors: one color, or two to fade from the first to the second. */
    case DUST = 'dust';
    case ELECTRIC_SPARK = 'electric_spark';
    case ENCHANT = 'enchant';
    case ENCHANTED_HIT = 'enchanted_hit';
    case END_ROD = 'end_rod';
    case FIREWORK = 'firework';
    case GLOW = 'glow';
    case HAPPY_VILLAGER = 'happy_villager';
    case HEART = 'heart';
    case NAUTILUS = 'nautilus';
    case NOTE = 'note';
    case PALE_OAK_LEAVES = 'pale_oak_leaves';
    case POOF = 'poof';
    case PORTAL = 'portal';
    case REVERSE_PORTAL = 'reverse_portal';
    case SCRAPE = 'scrape';
    case SMALL_FLAME = 'small_flame';
    case SNOWFLAKE = 'snowflake';
    case SOUL = 'soul';
    case SOUL_FIRE_FLAME = 'soul_fire_flame';
    case TOTEM_OF_UNDYING = 'totem_of_undying';
    case WAX_ON = 'wax_on';
    case WITCH = 'witch';
}
