<?php

declare(strict_types=1);

namespace SeoBridge\Tests\WordPress;

use PHPUnit\Framework\TestCase;
use SeoBridge\WordPress\OlderCopy;

final class OlderCopyTest extends TestCase
{
    private const NEW = 'yoolab-seo-bridge-for-yootheme-pro/yoolab-seo-bridge-for-yootheme-pro.php';

    public function testFoundOnTheSiteOrNetworkWide(): void
    {
        self::assertTrue(OlderCopy::listed([OlderCopy::PLUGIN, self::NEW], []));
        self::assertTrue(OlderCopy::listed([self::NEW], [OlderCopy::PLUGIN => 1766600000]));
    }

    public function testTheNewCopyAloneIsNotAnOlderOne(): void
    {
        self::assertFalse(OlderCopy::listed([self::NEW], [self::NEW => 1766600000]));
        self::assertFalse(OlderCopy::listed(false, false), 'options missing');
    }
}
