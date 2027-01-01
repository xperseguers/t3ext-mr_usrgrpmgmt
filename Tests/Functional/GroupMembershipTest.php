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

namespace Causal\MrUsrgrpmgmt\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Form\FormDataCompiler;
use TYPO3\CMS\Backend\Form\FormDataGroup\TcaDatabaseRecord;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks who may change the members of a group from the group record.
 */
class GroupMembershipTest extends FunctionalTestCase
{
    private const FIELD = 'tx_mrusrgrpmgmt_users';

    protected array $testExtensionsToLoad = ['causal/mr_usrgrpmgmt'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/database.csv');
    }

    /**
     * @return array<string, array{int}>
     */
    public static function editorsWithoutTheRights(): array
    {
        return [
            'no right to modify website users' => [3],
            'no right on the member field' => [4],
        ];
    }

    #[Test]
    #[DataProvider('editorsWithoutTheRights')]
    public function membersAreNotChangedWithoutTheRights(int $editor): void
    {
        $this->save($editor, 'fe_groups', 1, [self::FIELD => '2']);

        self::assertSame(['1,2', '2', '2', '1'], $this->groupsOfUsers());
    }

    #[Test]
    public function editorWithTheRightsChangesTheMembers(): void
    {
        $this->save(2, 'fe_groups', 1, [self::FIELD => '1,2']);

        self::assertSame(['1,2', '2,1', '2', ''], $this->groupsOfUsers());
        // The changes of the users are recorded in their history
        $history = $this->get(ConnectionPool::class)->getConnectionForTable('sys_history');
        self::assertSame(2, $history->count('*', 'sys_history', ['tablename' => 'fe_users']));
    }

    #[Test]
    public function usersOutsideTheWebMountsOfTheEditorAreNotChanged(): void
    {
        $this->save(2, 'fe_groups', 1, [self::FIELD => '1,3,4']);

        self::assertSame(['1,2', '2', '2', '1'], $this->groupsOfUsers());
    }

    #[Test]
    public function administratorCanRemoveAllMembers(): void
    {
        $this->save(1, 'fe_groups', 1, [self::FIELD => '']);

        self::assertSame(['2', '2', '2', ''], $this->groupsOfUsers());
    }

    /**
     * @see https://github.com/xperseguers/t3ext-mr_usrgrpmgmt/issues/1
     */
    #[Test]
    public function membersAreKeptWhenTheFieldIsNotSubmitted(): void
    {
        $this->save(1, 'fe_groups', 1, ['title' => 'Renamed']);

        self::assertSame(['1,2', '2', '2', '1'], $this->groupsOfUsers());
    }

    #[Test]
    public function administratorChangesTheMembersOfABackendGroup(): void
    {
        $this->save(1, 'be_groups', 1, [self::FIELD => '3']);

        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable('be_users');
        $groups = $queryBuilder->select('usergroup')->from('be_users')->orderBy('uid')->executeQuery()->fetchFirstColumn();
        self::assertSame(['', '', '2,1', '3'], array_map(strval(...), $groups));
    }

    #[Test]
    public function fieldIsShownToAnEditorWithTheRights(): void
    {
        self::assertArrayHasKey(self::FIELD, $this->formColumns(2));
    }

    #[Test]
    #[DataProvider('editorsWithoutTheRights')]
    public function fieldIsNotShownWithoutTheRights(int $editor): void
    {
        self::assertArrayNotHasKey(self::FIELD, $this->formColumns($editor));
    }

    /**
     * @param array<string, string> $fields
     */
    private function save(int $editor, string $table, int $uid, array $fields): void
    {
        $this->logIn($editor);
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([$table => [$uid => $fields]], []);
        $dataHandler->process_datamap();
    }

    /**
     * @return list<string>
     */
    private function groupsOfUsers(): array
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable('fe_users');
        $groups = $queryBuilder->select('usergroup')->from('fe_users')->orderBy('uid')->executeQuery()->fetchFirstColumn();

        return array_map(strval(...), $groups);
    }

    /**
     * @return array<string, mixed>
     */
    private function formColumns(int $editor): array
    {
        $this->logIn($editor);
        $request = (new ServerRequest('https://example.com/typo3/', 'GET'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE);
        $request = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $GLOBALS['TYPO3_REQUEST'] = $request;

        $formData = GeneralUtility::makeInstance(FormDataCompiler::class)->compile(
            ['request' => $request, 'tableName' => 'fe_groups', 'vanillaUid' => 1, 'command' => 'edit'],
            GeneralUtility::makeInstance(TcaDatabaseRecord::class)
        );

        return $formData['processedTca']['columns'];
    }

    private function logIn(int $uid): void
    {
        $backendUser = $this->setUpBackendUser($uid);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }
}
