<?php

declare(strict_types=1);

namespace SeoBridge\Tests\Core;

use PHPUnit\Framework\TestCase;
use SeoBridge\Core\JoomlaHead;

final class JoomlaHeadTest extends TestCase
{
    public function testDescriptionTypedForThePageWins(): void
    {
        self::assertTrue(JoomlaHead::ownDescription('Written on the article.', 'Site description.'));
    }

    public function testGlobalOrEmptyDescriptionIsNotOwn(): void
    {
        self::assertFalse(JoomlaHead::ownDescription('Site description.', 'Site description.'));
        self::assertFalse(JoomlaHead::ownDescription(' Site description. ', 'Site description.'));
        self::assertFalse(JoomlaHead::ownDescription('', 'Site description.'));
        self::assertFalse(JoomlaHead::ownDescription('', ''));
    }

    public function testBrowserPageTitleOfTheMenuItemLinkingToThePage(): void
    {
        $query = ['option' => 'com_content', 'view' => 'article', 'id' => '12'];

        self::assertTrue(JoomlaHead::ownTitle($query, 'Hand title', 'com_content', 'article', 12));
        self::assertFalse(JoomlaHead::ownTitle($query, '', 'com_content', 'article', 12), 'empty page title');
        self::assertFalse(JoomlaHead::ownTitle($query, 'Hand title', 'com_content', 'article', 13), 'another article');
        self::assertFalse(JoomlaHead::ownTitle($query, 'Hand title', 'com_content', 'category', 12), 'another view');
    }

    public function testMenuItemWithoutIdCoversItsView(): void
    {
        self::assertTrue(JoomlaHead::ownTitle(['option' => 'com_content', 'view' => 'featured'], 'Home', 'com_content', 'featured', 0));
    }

    public function testTagPagesCarryListsOfIds(): void
    {
        // com_tags links with "id[0]=2": Joomla gives arrays for the menu item and the request.
        $query = ['option' => 'com_tags', 'view' => 'tag', 'id' => ['2', '5']];

        self::assertTrue(JoomlaHead::ownTitle($query, 'Hand title', 'com_tags', 'tag', [2]));
        self::assertTrue(JoomlaHead::ownTitle($query, 'Hand title', 'com_tags', 'tag', 5), 'single id');
        self::assertFalse(JoomlaHead::ownTitle($query, 'Hand title', 'com_tags', 'tag', [3]), 'another tag');
        self::assertFalse(JoomlaHead::ownTitle($query, 'Hand title', 'com_tags', 'tag', []), 'no tag');
    }

    public function testUnusableRequestValuesNeverMatchAndNeverThrow(): void
    {
        $query = ['option' => 'com_content', 'view' => 'article', 'id' => '12'];

        self::assertFalse(JoomlaHead::ownTitle($query, 'Hand title', ['com_content'], ['article'], 12), 'view[]=article');
        self::assertFalse(JoomlaHead::ownTitle($query, 'Hand title', 'com_content', 'article', [[12]]), 'nested ids');
        self::assertFalse(JoomlaHead::ownTitle($query, 'Hand title', 'com_content', 'article', null), 'no id');
        self::assertFalse(JoomlaHead::ownTitle(['id' => 0] + $query, 'Hand title', 'com_content', 'article', 0), 'id 0 is no page');
        self::assertTrue(JoomlaHead::ownTitle(['id' => '12:alias'] + $query, 'Hand title', 'com_content', 'article', 12), 'slug');
    }
}
