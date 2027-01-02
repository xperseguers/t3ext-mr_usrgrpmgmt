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

namespace Causal\MrUsrgrpmgmt\Backend\Form\FormDataProvider;

use Causal\MrUsrgrpmgmt\Traits\AssignedUsersTrait;
use Causal\MrUsrgrpmgmt\Traits\ManageUsersPermissionTrait;
use TYPO3\CMS\Backend\Form\FormDataProviderInterface;
use TYPO3\CMS\Core\Utility\MathUtility;

/**
 * Additional data when editing a record.
 *
 * @category    Form\FormDataProvider
 * @package     TYPO3
 * @subpackage  tx_mrusrgrpmgmt
 * @author      Xavier Perseguers <xavier@causal.ch>
 * @copyright   2016-2027 Causal Sàrl
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */
class UsersFromGroup implements FormDataProviderInterface
{
    use AssignedUsersTrait;
    use ManageUsersPermissionTrait;

    /**
     * Fetches users from a given group record.
     *
     * @param array $result
     * @return array
     */
    public function addData(array $result)
    {
        if (in_array($result['tableName'], ['be_groups', 'fe_groups'], true)) {
            if (!$this->canManageMembers($result['tableName'], $GLOBALS['BE_USER'] ?? null)) {
                // Neither show the field nor the list of users
                unset($result['processedTca']['columns']['tx_mrusrgrpmgmt_users']);
                return $result;
            }

            // A new group has no uid yet ("NEW..."), and thus no members
            if (!MathUtility::canBeInterpretedAsInteger($result['databaseRow']['uid'])) {
                return $result;
            }

            $userUids = $this->getAssignedUsers($result['tableName'], (int)$result['databaseRow']['uid']);
            $result['databaseRow']['tx_mrusrgrpmgmt_users'] = [];
            foreach ($userUids as $userUid) {
                $result['databaseRow']['tx_mrusrgrpmgmt_users'][] = $userUid;
            }
        }

        return $result;
    }
}
