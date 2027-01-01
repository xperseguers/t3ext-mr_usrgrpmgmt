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

namespace Causal\MrUsrgrpmgmt\Hooks;

use Causal\MrUsrgrpmgmt\Traits\AssignedUsersTrait;
use Causal\MrUsrgrpmgmt\Traits\ManageUsersPermissionTrait;
use TYPO3\CMS\Core\DataHandling\DataHandler as CoreDataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;
use TYPO3\CMS\Backend\Utility\BackendUtility;

/**
 * Hook to update the members of a group saved with \TYPO3\CMS\Core\DataHandling\DataHandler.
 *
 * @category    Hooks
 * @package     TYPO3
 * @subpackage  tx_mrusrgrpmgmt
 * @author      Xavier Perseguers <xavier@causal.ch>
 * @copyright   2010-2026 Causal Sàrl
 * @license     https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */
class DataHandler
{
    use AssignedUsersTrait;
    use ManageUsersPermissionTrait;

    private const FIELD = 'tx_mrusrgrpmgmt_users';

    /**
     * Submitted members, by table and group
     *
     * @var array<string, array<int, int[]>>
     */
    private array $submittedMembers = [];

    /**
     * Takes the virtual member field out of the record.
     *
     * @param array $incomingFieldArray
     * @param string $table
     * @param int|string $id
     * @param CoreDataHandler $pObj
     */
    public function processDatamap_preProcessFieldArray(
        array &$incomingFieldArray,
        string $table,
        $id,
        CoreDataHandler $pObj
    ): void
    {
        if (!in_array($table, ['be_groups', 'fe_groups'], true)
            || !array_key_exists(self::FIELD, $incomingFieldArray)
        ) {
            // Without the field, the members must be left untouched
            return;
        }

        $members = GeneralUtility::intExplode(',', (string)$incomingFieldArray[self::FIELD], true);

        // Remove virtual user column to prevent TYPO3 from
        // trying to save content to this non-existing column
        unset($incomingFieldArray[self::FIELD]);

        if (MathUtility::canBeInterpretedAsInteger($id)
            && isset($GLOBALS['TCA'][$table]['columns'][self::FIELD])
            && $this->canManageMembers($table, $pObj->BE_USER)
        ) {
            $this->submittedMembers[$table][(int)$id] = $members;
        }
    }

    /**
     * Updates the group assignment of the user records, once TYPO3 accepted to save the group.
     *
     * @param string $status
     * @param string $table
     * @param int|string $id
     * @param array $fieldArray
     * @param CoreDataHandler $pObj
     */
    public function processDatamap_afterDatabaseOperations(
        string $status,
        string $table,
        $id,
        array $fieldArray,
        CoreDataHandler $pObj
    ): void
    {
        $members = $this->submittedMembers[$table][$id] ?? null;
        if ($members === null) {
            return;
        }
        unset($this->submittedMembers[$table][$id]);

        $groupUid = (int)$id;
        $userTable = ($table === 'be_groups' ? 'be_users' : 'fe_users');
        $oldList = array_map('intval', $this->getAssignedUsers($table, $groupUid));

        $datamap = [];
        $changedUids = array_merge(array_diff($oldList, $members), array_diff($members, $oldList));
        foreach ($changedUids as $userUid) {
            $user = BackendUtility::getRecord($userTable, $userUid);
            if ($user === null) {
                continue;
            }
            $usergroups = GeneralUtility::intExplode(',', (string)$user['usergroup'], true);
            $usergroups = in_array($userUid, $members, true)
                ? array_merge($usergroups, [$groupUid])
                : array_diff($usergroups, [$groupUid]);
            $datamap[$userTable][$userUid] = ['usergroup' => implode(',', $usergroups)];
        }

        if ($datamap !== []) {
            // TYPO3 checks the permissions of the Backend user on each user record
            $dataHandler = GeneralUtility::makeInstance(CoreDataHandler::class);
            $dataHandler->start($datamap, [], $pObj->BE_USER);
            $dataHandler->process_datamap();
            $pObj->errorLog = array_merge($pObj->errorLog, $dataHandler->errorLog);
        }
    }
}
