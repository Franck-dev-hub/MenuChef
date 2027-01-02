<?php

declare(strict_types=1);

namespace App\Dev;

/**
 * The icons the environment toolbar can draw: a new case goes in LINK_ICONS of its environment-icons.ts too.
 */
enum DevLinkIcon: string
{
    case Admin = 'admin';
    case Api = 'api';
    case Cache = 'cache';
    case Database = 'database';
    case Debug = 'debug';
    case Link = 'link';
    case Mail = 'mail';
    case Statistics = 'statistics';
}
