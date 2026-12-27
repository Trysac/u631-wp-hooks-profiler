<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\WpHooksProfiler\CallbackInfo;
use Trysac\WpHooksProfiler\Tests\Support\Handler;

/**
 * @internal
 */
final class CallbackInfoTest extends TestCase
{
    public function testNamesAreReadable(): void
    {
        self::assertSame('my_function', CallbackInfo::name('my_function'));
        self::assertSame('My\Class::method', CallbackInfo::name('My\Class::method'));
        self::assertSame('My\Class::method', CallbackInfo::name('\My\Class::method'));
        self::assertSame('closure at plugin.php:12', CallbackInfo::closureName('/var/www/wp-content/plugins/shop/plugin.php', 12));
        self::assertSame('closure at plugin.php:12', CallbackInfo::closureName('C:\x\plugin.php', 12));
        self::assertSame(Handler::class . '::run', CallbackInfo::name([new Handler(), 'run']));
        self::assertSame(Handler::class . '::stat', CallbackInfo::name([Handler::class, 'stat']));
        self::assertSame(Handler::class . '::__invoke', CallbackInfo::name(new Handler()));
        self::assertSame('class@anonymous::__invoke', CallbackInfo::name(new class {
            public function __invoke(): void {}
        }));
        self::assertSame('unknown', CallbackInfo::name(42));
        self::assertSame('strlen', CallbackInfo::name(strlen(...)));
    }

    public function testClosureNameUsesRealFileAndLine(): void
    {
        $closure = static function (): void {};
        $name = CallbackInfo::name($closure);
        self::assertMatchesRegularExpression('/^closure at CallbackInfoTest\.php:\d+$/', $name);
    }

    public function testClassify(): void
    {
        self::assertSame('plugin: shop', CallbackInfo::classify('/var/www/wp-content/plugins/shop/shop.php'));
        self::assertSame('plugin: shop', CallbackInfo::classify('wp-content/plugins/shop/shop.php'));
        self::assertSame('theme: base', CallbackInfo::classify('wp-content/themes/base/functions.php'));
        self::assertSame('theme: base', CallbackInfo::classify('C:\site\wp-content\themes\base\inc\a.php'));
        self::assertSame('core', CallbackInfo::classify('/var/www/wp-includes/plugin.php'));
        self::assertSame('core', CallbackInfo::classify('/var/www/not-wp-content/plugins/shop/shop.php'));
        self::assertSame('core', CallbackInfo::classify(null));
    }

    public function testFileOfCallbacks(): void
    {
        self::assertNull(CallbackInfo::file('strlen'));
        self::assertNull(CallbackInfo::file('no_such_function_zz'));
        self::assertNull(CallbackInfo::file(42));
        self::assertNull(CallbackInfo::file([new Handler(), 'missing']));
        self::assertNull(CallbackInfo::file(strlen(...)));
        self::assertStringEndsWith('Handler.php', (string) CallbackInfo::file([new Handler(), 'run']));
        self::assertStringEndsWith('Handler.php', (string) CallbackInfo::file(Handler::class . '::stat'));
        self::assertStringEndsWith('Handler.php', (string) CallbackInfo::file(new Handler()));
        self::assertStringEndsWith('CallbackInfoTest.php', (string) CallbackInfo::file(static function (): void {}));
    }
}
