<?php

/**
 * Reply Actor, plugin for GLPI.
 *
 * Someone who answers a ticket, a change or a problem without being one of
 * its actors is added as observer, or as technician when chosen in the
 * followup form.
 *
 * Copyright (C) 2026 Laurent Tison
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

use Glpi\Plugin\Hooks;
use GlpiPlugin\Replyactor\FollowupActor;

define('PLUGIN_REPLYACTOR_VERSION', '0.1.0');
// min inclusive, max exclusive
define('PLUGIN_REPLYACTOR_MIN_GLPI', '11.0.0');
define('PLUGIN_REPLYACTOR_MAX_GLPI', '11.99.99');

function plugin_init_replyactor(): void
{
    /** @var array $PLUGIN_HOOKS */
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS[Hooks::POST_ITEM_FORM]['replyactor'] = [FollowupActor::class, 'showChoice'];
    $PLUGIN_HOOKS[Hooks::ITEM_ADD]['replyactor'] = [
        ITILFollowup::class => [FollowupActor::class, 'afterAdd'],
    ];
}

function plugin_version_replyactor(): array
{
    return [
        'name'          => 'Reply Actor',
        'version'       => PLUGIN_REPLYACTOR_VERSION,
        'author'        => 'Laurent Tison',
        'license'       => 'GPLv3+',
        'homepage'      => 'https://github.com/eltison/replyactor',
        'csp_compliant' => true,
        'requirements'  => [
            'glpi' => [
                'min' => PLUGIN_REPLYACTOR_MIN_GLPI,
                'max' => PLUGIN_REPLYACTOR_MAX_GLPI,
            ],
        ],
    ];
}

function plugin_replyactor_check_prerequisites(): bool
{
    return true;
}

function plugin_replyactor_check_config($verbose = false): bool
{
    return true;
}
