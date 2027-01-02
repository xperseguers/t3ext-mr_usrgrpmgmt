<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

namespace Causal\MrUsrgrpmgmt\Traits;

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

trait ManageUsersPermissionTrait
{
    /**
     * Returns true if the Backend user may manage the members of groups of the given table,
     * which requires the right to modify the group membership of the users themselves.
     */
    protected function canManageMembers(string $table, ?BackendUserAuthentication $backendUser): bool
    {
        if ($backendUser === null) {
            return false;
        }
        if ($backendUser->isAdmin()) {
            return true;
        }

        // Backend users and groups are reserved to administrators
        if ($table !== 'fe_groups') {
            return false;
        }

        return $backendUser->check('tables_modify', 'fe_users')
            && $backendUser->check('non_exclude_fields', 'fe_groups:tx_mrusrgrpmgmt_users')
            && (!($GLOBALS['TCA']['fe_users']['columns']['usergroup']['exclude'] ?? false)
                || $backendUser->check('non_exclude_fields', 'fe_users:usergroup'));
    }
}
