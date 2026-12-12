<?php

/**
 * Reply Actor, plugin for GLPI.
 *
 * Copyright (C) 2026 Laurent Tison
 * Licensed under the GNU GPL v3 or later, see LICENSE.
 */

namespace GlpiPlugin\Replyactor;

use CommonITILActor;
use CommonITILObject;
use Entity;
use ITILFollowup;
use Session;
use User;

/**
 * Answering a ticket, change or problem without being on it makes you an
 * observer, or a technician if chosen in the form.
 * Only the answer form sends the choice. API, mail collector and scripts are left alone.
 */
class FollowupActor
{
    public const FIELD    = '_replyactor_role';
    public const OBSERVER = 'observer';
    public const ASSIGN   = 'assign';

    /**
     * post_item_form hook: role choice under a new answer, if the user is not on the item yet.
     */
    public static function showChoice(array $params): void
    {
        $item = $params['item'] ?? null;
        if (!($item instanceof ITILFollowup) || !$item->isNewItem()) {
            return;
        }

        $parent   = self::getParent($item, $params['options'] ?? null);
        $users_id = (int) Session::getLoginUserID();
        if (
            $parent === null
            || $users_id <= 0
            || $parent->isDeleted()
            || $parent->isClosed()
            || self::isActor($parent, $users_id)
        ) {
            return;
        }

        $type_name = mb_strtolower($parent::getTypeName(1));

        // Markup copied from templates/components/alerts_macros.html.twig
        echo '<div class="alert alert-info replyactor-choice mb-3" role="alert">'
            . '<div class="d-flex">'
            . '<div class="me-2"><i class="ti ti-user-plus fs-2x alert-icon"></i></div>'
            . '<div>';
        if ($parent->canAssignToMe()) {
            echo '<h4 class="alert-title mb-2">'
                . htmlescape(sprintf(__('You are not on this %s. If you reply, you become:', 'replyactor'), $type_name))
                . '</h4>';
            echo self::radio(self::OBSERVER, __('Observer', 'replyactor'), true);
            echo self::radio(
                self::ASSIGN,
                sprintf(__('Technician (I handle the %s)', 'replyactor'), $type_name),
                false
            );
        } else {
            // cannot be assigned: observer only
            echo '<input type="hidden" name="' . self::FIELD . '" value="' . self::OBSERVER . '" />';
            echo '<h4 class="alert-title mb-0">'
                . htmlescape(sprintf(
                    __('You are not on this %s. If you reply, you will be added as an observer.', 'replyactor'),
                    $type_name
                ))
                . '</h4>';
        }
        echo '</div></div></div>';
    }

    /**
     * item_add hook on ITILFollowup. Rights and actors are checked again,
     * the posted value is only what the user asked for.
     */
    public static function afterAdd(ITILFollowup $followup): void
    {
        $role = $followup->input[self::FIELD] ?? null;
        if ($role !== self::OBSERVER && $role !== self::ASSIGN) {
            return;
        }

        $users_id = (int) ($followup->fields['users_id'] ?? 0);
        if ($users_id <= 0 || $users_id !== (int) Session::getLoginUserID()) {
            return;
        }

        $parent = getItemForItemtype($followup->fields['itemtype'] ?? '');
        if (
            !($parent instanceof CommonITILObject)
            || !$parent->getFromDB((int) ($followup->fields['items_id'] ?? 0))
            || self::isActor($parent, $users_id)
        ) {
            return;
        }

        $type = CommonITILActor::OBSERVER;
        if ($role === self::ASSIGN && $parent->canAssignToMe()) {
            $type = CommonITILActor::ASSIGN;
        }

        $input = [
            $parent::getForeignKeyField() => $parent->getID(),
            'users_id'                    => $users_id,
            'type'                        => $type,
            'use_notification'            => Entity::getUsedConfig(
                'is_notif_enable_default',
                $parent->getEntityID(),
                '',
                1
            ),
        ];
        if ($type === CommonITILActor::OBSERVER) {
            // no "new observer" mail to the other observers
            // (technician: normal GLPI behaviour, mail + status set to assigned)
            $input['_disablenotif'] = true;
        }

        $parent->getActorObjectForItem(User::class)->add($input);
    }

    /**
     * ajax/timeline.php gives no options to the form, but the parent link is
     * left in $followup->input by the CREATE right check.
     */
    private static function getParent(ITILFollowup $followup, mixed $options): ?CommonITILObject
    {
        if (is_array($options)) {
            $parent = $options['parent'] ?? null;
            if ($parent instanceof CommonITILObject && !$parent->isNewItem()) {
                return $parent;
            }
        }

        foreach ([$followup->input, $followup->fields] as $source) {
            if (!is_array($source) || empty($source['itemtype']) || empty($source['items_id'])) {
                continue;
            }
            $parent = getItemForItemtype($source['itemtype']);
            if ($parent instanceof CommonITILObject && $parent->getFromDB((int) $source['items_id'])) {
                return $parent;
            }
        }

        return null;
    }

    /** Named requester, technician or observer (groups do not count). */
    private static function isActor(CommonITILObject $parent, int $users_id): bool
    {
        $actors = $parent->getActorObjectForItem(User::class)->getActors($parent->getID());
        foreach ($actors as $by_type) {
            foreach ($by_type as $actor) {
                if ((int) $actor['users_id'] === $users_id) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function radio(string $value, string $label, bool $checked): string
    {
        return '<label class="form-check mb-1">'
            . '<input class="form-check-input" type="radio" name="' . self::FIELD . '"'
            . ' value="' . $value . '"' . ($checked ? ' checked' : '') . ' />'
            . '<span class="form-check-label">' . htmlescape($label) . '</span>'
            . '</label>';
    }
}
