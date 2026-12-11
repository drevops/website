<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Plan;

use Drupal\do_entity\Entity\Node\ProjectStatusLabelTrait;
use Drupal\ct_entity\Entity\FieldTrait;
use Drupal\ct_entity\Entity\Node\BodyFieldTrait;
use Drupal\ct_entity\Entity\Node\BannerFieldTrait;
use Drupal\bundle_class_generator\Plan\Concept;
use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Plan\PlanException;
use Drupal\bundle_class_generator\Plan\PlanExporter;
use Drupal\bundle_class_generator\Plan\PlanLoader;
use Drupal\Tests\bundle_class_generator\Unit\Fixtures\FixtureRoot;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests rebuilding a plan from the code modules already contain.
 */
#[CoversClass(PlanExporter::class)]
#[Group('bundle_class_generator')]
class PlanExporterTest extends UnitTestCase {

  /**
   * Tests exporting the fixture layers.
   */
  public function testExportFixtures(): void {
    // Prepare.
    FixtureRoot::register();
    $exporter = new PlanExporter();
    $upstream_settings = ['namespace' => 'Drupal\bcg_fixture_upstream\Entity', 'entity_types' => ['node', 'media'], 'exclude' => ['field_fx_meta_*'], 'manual' => ['Tags', 'Missing']];

    // Act.
    $upstream = $exporter->layer('bcg_fixture_upstream', FixtureRoot::modulePath('bcg_fixture_upstream'), $upstream_settings);
    $site = $exporter->layer('bcg_fixture_site', FixtureRoot::modulePath('bcg_fixture_site'), []);
    $plan = new PlanLoader()->fromArray(['layers' => [$upstream, $site]]);

    // Assert.
    $this->assertSame([
      'scheme' => 'concept_trait',
      'layers' => [
        [
          'module' => 'bcg_fixture_upstream',
          'source' => 'site',
          'registration' => 'attribute',
          'entity_types' => ['node' => ['prefixes' => ['field_fx_']], 'media' => []],
          'bundle_prefixes' => ['fx_'],
          'concepts' => [
            'Subtitle' => ['scope' => 'shared', 'methods' => ['Subtitle' => ['node' => 'field_fx_subtitle']]],
            'Tags' => ['scope' => 'node', 'description' => 'tagging', 'methods' => ['Tags' => ['node' => 'field_fx_tags']]],
          ],
          'manual' => ['Tags'],
          'method_names' => ['field_fx_title_text' => 'Headline'],
          'bundles' => ['node.fx_home' => ['class' => 'LandingPage']],
          'exclude' => ['field_fx_meta_*'],
        ],
        [
          'module' => 'bcg_fixture_site',
          'source' => 'site',
          'registration' => 'attribute',
          'entity_types' => ['node' => ['prefixes' => ['field_fxs_']]],
          'bundle_prefixes' => ['fx_'],
          'bundles' => ['node.fx_story' => ['traits' => ['StoryLabelTrait']]],
        ],
      ],
    ], new PlanLoader()->toArray($plan));
  }

  /**
   * Tests exporting the ct_entity and do_entity layers of the site.
   */
  public function testExportSiteModules(): void {
    // Prepare.
    $exporter = new PlanExporter();
    $entity_types = ['node', 'block_content', 'media', 'paragraph'];
    $ct_settings = ['source_dir' => 'themes/contrib/civictheme/config/install', 'entity_types' => $entity_types, 'manual' => ['Image']];

    // Act.
    $ct_layer = $exporter->layer('ct_entity', $this->root . '/modules/custom/ct_entity', $ct_settings);
    $do_layer = $exporter->layer('do_entity', $this->root . '/modules/custom/do_entity', ['entity_types' => $entity_types, 'exclude' => ['field_n_metatags']]);
    $plan = new PlanLoader()->fromArray(['layers' => [$ct_layer, $do_layer]]);

    // Assert.
    $this->assertSame('concept_trait', $plan->scheme);
    $this->assertSame(['ct_entity', 'do_entity'], array_map(static fn(Layer $layer): string => $layer->module, $plan->layers));

    $ct = $plan->layer('ct_entity');
    $this->assertSame('Drupal\ct_entity\Entity', $ct->namespace);
    $this->assertSame(Layer::SOURCE_DIR, $ct->source);
    $this->assertSame('themes/contrib/civictheme/config/install', $ct->sourceDir);
    $this->assertSame(Layer::REGISTRATION_FILL_IN, $ct->registration);
    $this->assertSame(['node' => ['field_c_n_'], 'block_content' => ['field_c_b_'], 'media' => ['field_c_m_'], 'paragraph' => ['field_c_p_']], $ct->entityTypes);
    $this->assertSame(['civictheme_'], $ct->bundlePrefixes);
    $this->assertSame(['Image'], $ct->manual);
    $this->assertSame(['field_c_p_list_site_sections' => 'ListSiteSectionIds', 'field_c_p_list_topics' => 'ListTopicIds'], $ct->idGetters);
    $this->assertSame([], $ct->methodNames);
    $this->assertSame([], $ct->classNames);
    $this->assertSame([], $ct->traits);
    $this->assertSame([], $ct->exclude);
    $concept_names = array_keys($ct->concepts);
    $sorted_names = $concept_names;
    sort($sorted_names);
    $this->assertSame($sorted_names, $concept_names);
    $this->assertContains('VerticalSpacing', $concept_names);

    $banner = $ct->concepts['Banner'];
    $this->assertSame(Concept::SHARED, $banner->scope);
    $this->assertSame('banner appearance', $banner->description);
    $this->assertSame(['BannerType', 'BannerTheme', 'BannerBackground', 'BannerFeaturedImage', 'BannerBlendMode'], array_keys($banner->methods));
    $this->assertSame(['node' => 'field_c_n_banner_theme', 'block_content' => 'field_c_b_theme'], $banner->methods['BannerTheme']);
    $this->assertSame(['node' => 'field_c_n_banner_background', 'block_content' => 'field_c_b_background_image'], $banner->methods['BannerBackground']);

    $this->assertSame('paragraph', $ct->concepts['Image']->scope);
    $this->assertSame(['Images' => ['paragraph' => 'field_c_p_image']], $ct->concepts['Image']->methods);
    $this->assertSame('node', $ct->concepts['BannerContent']->scope);
    $this->assertSame('banner content', $ct->concepts['BannerContent']->description);
    $this->assertSame('component theme', $ct->concepts['Theme']->description);
    $this->assertSame(['ComponentTheme' => ['block_content' => 'field_c_b_theme', 'paragraph' => 'field_c_p_theme']], $ct->concepts['Theme']->methods);
    $this->assertSame(['ShowLastUpdated', 'CustomLastUpdated'], array_keys($ct->concepts['LastUpdated']->methods));

    $do = $plan->layer('do_entity');
    $this->assertSame('Drupal\do_entity\Entity', $do->namespace);
    $this->assertSame(Layer::SOURCE_SITE, $do->source);
    $this->assertNull($do->sourceDir);
    $this->assertSame(Layer::REGISTRATION_ATTRIBUTE, $do->registration);
    $this->assertSame(['node' => ['field_do_n_'], 'block_content' => [], 'media' => ['field_do_m_'], 'paragraph' => ['field_c_p_list_', 'field_p_']], $do->entityTypes);
    $this->assertSame(['civictheme_'], $do->bundlePrefixes);
    $this->assertSame([], $do->concepts);
    $this->assertSame([], $do->manual);
    $this->assertSame([], $do->idGetters);
    $this->assertSame(['field_c_p_list_topics_from_page' => 'ListTopicsFromPage', 'field_do_n_role' => 'Roles', 'field_do_n_status' => 'ProjectStatus'], $do->methodNames);
    $this->assertSame(['node.project' => ['ProjectStatusLabelTrait']], $do->traits);
    $this->assertSame([], $do->classNames);
    $this->assertSame(['field_n_metatags'], $do->exclude);
  }

  /**
   * Tests a module whose code holds no plan the exporter can write is refused.
   *
   * @param string $module
   *   The module.
   * @param string $path
   *   The module directory, relative to the fixture root.
   * @param string $message
   *   The expected error.
   */
  #[DataProvider('dataProviderExportRefused')]
  public function testExportRefused(string $module, string $path, string $message): void {
    // Prepare.
    FixtureRoot::register();

    // Assert.
    $this->expectException(PlanException::class);
    $this->expectExceptionMessage($message);

    // Act.
    new PlanExporter()->layer($module, FixtureRoot::path() . $path, []);
  }

  /**
   * Data provider for testExportRefused.
   */
  public static function dataProviderExportRefused(): \Iterator {
    yield 'hand-written classes only' => ['bcg_fixture_legacy', '/modules/custom/bcg_fixture_legacy', 'Module bcg_fixture_legacy contains no bundle class or concept trait under Drupal\bcg_fixture_legacy\Entity.'];
    yield 'no src directory' => ['bcg_fixture_nosrc', '/core', 'Module bcg_fixture_nosrc contains no bundle class or concept trait under Drupal\bcg_fixture_nosrc\Entity.'];
    yield 'mixed registration' => ['bcg_fixture_mixed', '/modules/custom/bcg_fixture_mixed', 'Module bcg_fixture_mixed registers Drupal\bcg_fixture_mixed\Entity\Node\Article with #[Bundle] and its other bundle classes through EntityBundleInfoAlterHook. A layer uses 1 registration, so give every class #[Bundle] or none before you export it.'];
    yield 'concept interface without a trait' => ['bcg_fixture_orphan', '/modules/custom/bcg_fixture_orphan', 'Module bcg_fixture_orphan contains no bundle class or concept trait under Drupal\bcg_fixture_orphan\Entity.'];
  }

  /**
   * Tests the entity types and the source come from the code and settings.
   */
  public function testExportDerivedSettings(): void {
    // Prepare.
    FixtureRoot::register();

    // Act.
    $layer = new PlanExporter()->layer('bcg_fixture_ids', FixtureRoot::modulePath('bcg_fixture_ids'), ['source_dir' => 'modules/custom/bcg_fixture_ids/config']);

    // Assert.
    $this->assertSame(['node'], array_keys($layer['entity_types']));
    $this->assertSame(Layer::SOURCE_DIR, $layer['source']);
    $this->assertSame('modules/custom/bcg_fixture_ids/config', $layer['source_dir']);
    $this->assertSame(Layer::REGISTRATION_ATTRIBUTE, $layer['registration']);
  }

  /**
   * Tests method names of a field that differ between entity types.
   *
   * A method name override applies on every entity type, so the exporter
   * keeps a prefix per entity type rather than an override.
   *
   * @param array<string, array<string, string>> $methods
   *   Plain method names, keyed by entity type ID and field name.
   * @param array<string, list<string>> $expected_prefixes
   *   The expected prefixes, keyed by entity type ID.
   * @param array<string, string> $expected_names
   *   The expected method name overrides.
   */
  #[DataProvider('dataProviderMethodNames')]
  public function testMethodNames(array $methods, array $expected_prefixes, array $expected_names): void {
    $plain = array_map(static fn(array $by_field): array => array_map(static fn(string $method): array => ['method' => $method, 'id_getter' => NULL], $by_field), $methods);

    [$prefixes, $names] = new \ReflectionMethod(PlanExporter::class, 'methodNames')->invoke(new PlanExporter(), $plain, array_keys($methods));

    $this->assertSame($expected_prefixes, $prefixes);
    $this->assertSame($expected_names, $names);
  }

  /**
   * Data provider for testMethodNames.
   */
  public static function dataProviderMethodNames(): \Iterator {
    yield 'differing methods resolved with a prefix' => [
      ['node' => ['field_x_teaser_text' => 'Text', 'field_foo_a' => 'A', 'field_foo_b' => 'B'], 'paragraph' => ['field_x_teaser_text' => 'TeaserText']],
      ['node' => ['field_foo_', 'field_x_teaser_'], 'paragraph' => ['field_x_']],
      [],
    ];
    yield 'same override on every entity type' => [
      ['node' => ['field_x_role' => 'Roles'], 'paragraph' => ['field_x_role' => 'Roles']],
      ['node' => [], 'paragraph' => []],
      ['field_x_role' => 'Roles'],
    ];
  }

  /**
   * Tests a generated ID getter keeps its name whatever its suffix.
   */
  public function testExportConceptIdGetter(): void {
    FixtureRoot::register();

    $layer = new PlanLoader()->fromArray(['layers' => [new PlanExporter()->layer('bcg_fixture_ids', FixtureRoot::modulePath('bcg_fixture_ids'), ['entity_types' => ['node']])]])->layer('bcg_fixture_ids');

    $this->assertSame(['field_fx_related' => 'RelatedKeys'], $layer->idGetters);
    $this->assertSame(['Related'], array_keys($layer->concepts), 'An interface without a concept trait is not a concept.');
    $this->assertSame(['Related' => ['node' => 'field_fx_related']], $layer->concepts['Related']->methods);
  }

  /**
   * Tests which traits count as concept traits.
   */
  #[DataProvider('dataProviderIsConceptTrait')]
  public function testIsConceptTrait(string $trait, bool $expected): void {
    $this->assertSame($expected, new \ReflectionMethod(PlanExporter::class, 'isConceptTrait')->invoke(new PlanExporter(), $trait));
  }

  /**
   * Data provider for testIsConceptTrait.
   */
  public static function dataProviderIsConceptTrait(): \Iterator {
    yield 'shared concept with the interface 1 level up' => [BannerFieldTrait::class, TRUE];
    yield 'concept with the interface beside it' => [BodyFieldTrait::class, TRUE];
    yield 'hand-written trait with the suffix but no interface' => [FieldTrait::class, FALSE];
    yield 'hand-written trait without the suffix' => [ProjectStatusLabelTrait::class, FALSE];
  }

  /**
   * Tests a field whose methods no prefix can tell apart is refused.
   */
  public function testMethodNamesConflict(): void {
    $plain = ['node' => ['field_x_title' => ['method' => 'Heading', 'id_getter' => NULL]], 'paragraph' => ['field_x_title' => ['method' => 'Title', 'id_getter' => NULL]]];

    $this->expectException(PlanException::class);
    $this->expectExceptionMessage('Field field_x_title has the methods Heading, Title on different entity types, which 1 plan cannot name. Rename the field on 1 entity type.');

    new \ReflectionMethod(PlanExporter::class, 'methodNames')->invoke(new PlanExporter(), $plain, ['node', 'paragraph']);
  }

}
