<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Kernel;

use Drupal\bcg_test_generated\Entity\Node\Event as GeneratedEvent;
use Drupal\bcg_test_generated\Entity\Node\Story as GeneratedStory;
use Drupal\bcg_test_legacy\Entity\Event as LegacyEvent;
use Drupal\bcg_test_legacy\Entity\Story as LegacyStory;
use Drupal\bundle_class_generator\Analysis\CoverageResult;
use Drupal\bundle_class_generator\Generator\FileResult;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests converting hand-written bundle classes to generated ones.
 *
 * Both modules are installed side by side: the legacy classes register with
 * #[Bundle], the generated ones through the fill-in hook, so the legacy
 * classes stay in charge until their module is uninstalled.
 */
#[CoversNothing]
#[Group('bundle_class_generator')]
#[RunTestsInSeparateProcesses]
class ConversionTest extends BundleClassGeneratorKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'node',
    'bundle_class_generator',
    'bcg_test_generated',
    'bcg_test_legacy',
  ];

  /**
   * Tests the fill-in hook leaves the hand-written classes in charge.
   */
  public function testLegacyClassesStayInCharge(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('node');

    $this->assertInstanceOf(LegacyStory::class, $storage->create(['type' => 'bcg_story']));
    $this->assertInstanceOf(LegacyEvent::class, $storage->create(['type' => 'bcg_event']));
  }

  /**
   * Tests the migration report lists what the cut-over has to handle.
   */
  public function testMigrationReport(): void {
    // Act.
    $report = $this->container->get('bundle_class_generator.migration_report');
    $path = $this->container->get('extension.list.module')->getPath('bcg_test_generated');
    $entries = $report->build('bcg_test_generated', $this->root . '/' . $path, ['node'], []);

    // Assert.
    $this->assertSame(['node.bcg_event', 'node.bcg_story'], array_column($entries, 'bundle'));
    $event = array_column($entries[0]['methods'], 'replacement', 'method');
    $this->assertSame(['getOrganiser' => 'getOrganiser', 'getSubtitle' => 'getSubtitle'], $event);
    $this->assertSame(GeneratedEvent::class, $entries[0]['generated']);
    $entry = $entries[1];
    $this->assertSame('node.bcg_story', $entry['bundle']);
    $this->assertSame(LegacyStory::class, $entry['existing']);
    $this->assertSame('bcg_test_legacy', $entry['module']);
    $this->assertSame(GeneratedStory::class, $entry['generated']);

    $methods = array_column($entry['methods'], NULL, 'method');
    $this->assertSame(['field_bcg_subtitle'], $methods['getSubtitle']['fields']);
    $this->assertSame('getSubtitle', $methods['getSubtitle']['replacement']);
    $this->assertSame(['field_bcg_featured'], $methods['isFeatured']['fields'], 'Both hasField() and the property read name the field.');
    $this->assertSame('getFeatured', $methods['isFeatured']['replacement']);
    $this->assertSame('getSubtitle', $methods['getFeatured']['replacement'], 'A method reading another field than its namesake is replaced by field.');
    $this->assertNull($methods['getHeadline']['replacement'], 'Logic without a field read has no replacement.');
    $this->assertCount(1, $entry['collisions']);
    $this->assertStringContainsString('getFeatured() reads field_bcg_subtitle', $entry['collisions'][0]);
    $this->assertNotEmpty(array_filter($entry['call_sites'], static fn(string $site): bool => str_contains($site, 'StoryPresenter.php') && str_contains($site, 'getHeadline')));

    $markdown = $report->render($entries, 'markdown');
    $this->assertStringContainsString('## node.bcg_story', $markdown);
    $this->assertStringContainsString('(none: move to a feature module)', $markdown);
  }

  /**
   * Tests coverage reads markers in generated code and parses legacy code.
   */
  public function testCoverageBeforeAndAfterCutOver(): void {
    // Prepare.
    $source = $this->container->get('bundle_class_generator.registry_factory')->siteSource();
    $coverage = $this->container->get('bundle_class_generator.coverage_report');

    // Act.
    $before = $coverage->build($source->read(['node']), ['bcg_story'], [], 'auto', []);
    $this->container->get('module_installer')->uninstall(['bcg_test_legacy']);
    // Uninstalling rebuilds the container, so services come from the new one.
    $container = \Drupal::getContainer();
    $coverage = $container->get('bundle_class_generator.coverage_report');
    $after = $coverage->build($container->get('bundle_class_generator.registry_factory')->siteSource()->read(['node']), ['bcg_story'], [], 'auto', []);

    // Assert.
    $this->assertSame([], $before->failures());
    $this->assertSame(['bcg_test_legacy'], array_values(array_unique(array_merge(...array_column($before->rows, 'modules')))));
    $this->assertSame(2, $after->totals()[CoverageResult::COVERED]);
    $this->assertSame(['bcg_test_generated'], array_values(array_unique(array_merge(...array_column($after->rows, 'modules')))));
    $this->assertInstanceOf(GeneratedStory::class, $container->get('entity_type.manager')->getStorage('node')->create(['type' => 'bcg_story']), 'Removing the old registration hands the bundle to the generated class.');
  }

  /**
   * Tests the generated fixture module regenerates with no diff.
   */
  public function testGeneratedCodeIsCurrent(): void {
    $runner = $this->container->get('bundle_class_generator.plan_runner');

    $results = $runner->compare($runner->export(['bcg_test_generated']), tests: FALSE);

    $this->assertNotEmpty($results);
    $this->assertSame([], array_values(array_filter($results, static fn(FileResult $result): bool => $result->isChange())), 'Regenerate tests/modules/bcg_test_generated from tests/fixtures/config.');
  }

}
