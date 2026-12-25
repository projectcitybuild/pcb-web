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
    /** The only one with colors: one color, or two to fade from the first to the second. */
    case DUST = 'dust';
    case ELECTRIC_SPARK = 'electric_spark';
    case ENCHANT = 'enchant';
    case END_ROD = 'end_rod';
    case FIREWORK = 'firework';
    case GLOW = 'glow';
    case HEART = 'heart';
    case NOTE = 'note';
    case POOF = 'poof';
    case PORTAL = 'portal';
    case SMALL_FLAME = 'small_flame';
    case SNOWFLAKE = 'snowflake';
    case SOUL_FIRE_FLAME = 'soul_fire_flame';
    case WAX_ON = 'wax_on';
}
