<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity\Unit\Hook;

use Drupal\ct_entity\Entity\Node\AbstractNode;
use Drupal\ct_entity\Entity\Node\Alert;
use Drupal\ct_entity\Entity\Node\Page;
use Drupal\ct_entity\Entity\Paragraph\AutomatedList;
use Drupal\ct_entity\Hook\EntityBundleInfoAlterHook;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the fill-in assignment of the CivicTheme bundle classes.
 */
#[CoversClass(EntityBundleInfoAlterHook::class)]
#[Group('ct_entity')]
class EntityBundleInfoAlterHookTest extends UnitTestCase {

  /**
   * Tests which bundles receive a CivicTheme class.
   */
  #[DataProvider('dataProviderAlter')]
  public function testAlter(array $bundles, array $expected): void {
    new EntityBundleInfoAlterHook()->alter($bundles);

    $this->assertSame($expected, $bundles);
  }

  /**
   * Data provider for testAlter.
   */
  public static function dataProviderAlter(): \Iterator {
    yield 'unclaimed bundle receives the CivicTheme class' => [
      ['node' => [Page::BUNDLE => ['label' => 'Page']]],
      ['node' => [Page::BUNDLE => ['label' => 'Page', 'class' => Page::class]]],
    ];
    yield 'bundle claimed by #[Bundle] keeps its class' => [
      ['paragraph' => [AutomatedList::BUNDLE => ['label' => 'Automated list', 'class' => 'Drupal\site\Entity\SiteAutomatedList']]],
      ['paragraph' => [AutomatedList::BUNDLE => ['label' => 'Automated list', 'class' => 'Drupal\site\Entity\SiteAutomatedList']]],
    ];
    yield 'class the CivicTheme class extends is replaced' => [
      ['node' => [Page::BUNDLE => ['label' => 'Page', 'class' => AbstractNode::class]]],
      ['node' => [Page::BUNDLE => ['label' => 'Page', 'class' => Page::class]]],
    ];
    yield 'unrelated class is kept' => [
      ['node' => [Page::BUNDLE => ['label' => 'Page', 'class' => Alert::class]]],
      ['node' => [Page::BUNDLE => ['label' => 'Page', 'class' => Alert::class]]],
    ];
    yield 'bundle the site does not have gets no entry' => [
      ['node' => []],
      ['node' => []],
    ];
    yield 'entity type the site does not have is skipped' => [
      ['user' => ['user' => ['label' => 'User']]],
      ['user' => ['user' => ['label' => 'User']]],
    ];
    yield 'site bundle is left alone' => [
      ['node' => ['blog' => ['label' => 'Blog']]],
      ['node' => ['blog' => ['label' => 'Blog']]],
    ];
  }

}
