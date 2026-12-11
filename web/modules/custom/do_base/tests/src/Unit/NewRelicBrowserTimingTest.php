<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\do_base\NewRelicBrowserTiming;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/**
 * Tests the wrapper around the New Relic browser monitoring functions.
 */
#[CoversClass(NewRelicBrowserTiming::class)]
#[Group('do_base')]
class NewRelicBrowserTimingTest extends DoBaseUnitTestBase {

  /**
   * Tests that every method is a no-op without the extension.
   */
  public function testWithoutExtension(): void {
    // Prepare.
    $timing = new NewRelicBrowserTiming();

    // Act.
    $timing->disableAutoInstrumentation();

    // Assert.
    $this->assertFalse($timing->isAvailable());
    $this->assertSame('', $timing->getHeader());
    $this->assertSame('', $timing->getFooter());
  }

  /**
   * Tests that the extension functions are used when they exist.
   *
   * Runs in a separate process so the stub functions never reach other tests.
   */
  #[RunInSeparateProcess]
  public function testWithExtension(): void {
    // Prepare.
    require_once dirname(__DIR__, 2) . '/fixtures/newrelic_stubs.php';
    $timing = new NewRelicBrowserTiming();

    // Act.
    $timing->disableAutoInstrumentation();

    // Assert.
    $this->assertTrue($timing->isAvailable());
    $this->assertSame('HEADER:false', $timing->getHeader());
    $this->assertSame('FOOTER:false', $timing->getFooter());
    $this->assertTrue($GLOBALS['do_base_newrelic_autorum_disabled']);
  }

}
