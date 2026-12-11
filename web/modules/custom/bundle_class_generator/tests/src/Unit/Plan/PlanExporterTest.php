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
use Drupal\Component\Serialization\Yaml;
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
    $modules = [
      'bcg_fixture_upstream' => [
        'path' => FixtureRoot::modulePath('bcg_fixture_upstream'),
        'info' => [
          'name' => '[TEST] Upstream',
          PlanExporter::INFO_KEY => [
            'namespace' => 'Drupal\bcg_fixture_upstream\Entity',
            'source' => 'site',
            'registration' => 'attribute',
            'entity_types' => ['node', 'media'],
            'exclude' => ['field_fx_meta_*'],
          ],
        ],
      ],
      'bcg_fixture_site' => [
        'path' => FixtureRoot::modulePath('bcg_fixture_site'),
        'info' => ['name' => '[TEST] Site', PlanExporter::INFO_KEY => ['source' => 'site', 'entity_types' => ['node']]],
      ],
    ];

    // Act.
    $plan = new PlanExporter()->export($modules);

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
    $modules = [];

    foreach (['ct_entity', 'do_entity'] as $module) {
      $path = $this->root . '/modules/custom/' . $module;
      $modules[$module] = ['path' => $path, 'info' => Yaml::decode((string) file_get_contents($path . '/' . $module . '.info.yml'))];
    }

    // Act.
    $plan = new PlanExporter()->export($modules);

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
   * Tests that every module without settings or generated code is reported.
   */
  public function testExportErrors(): void {
    // Prepare.
    FixtureRoot::register();
    $modules = [
      'bcg_fixture_missing' => ['path' => FixtureRoot::modulePath('bcg_fixture_upstream'), 'info' => ['name' => '[TEST] Missing']],
      'bcg_fixture_legacy' => ['path' => FixtureRoot::modulePath('bcg_fixture_legacy'), 'info' => [PlanExporter::INFO_KEY => ['entity_types' => ['node']]]],
      'bcg_fixture_upstream' => ['path' => FixtureRoot::modulePath('bcg_fixture_upstream'), 'info' => [PlanExporter::INFO_KEY => ['entity_types' => ['node']]]],
      'bcg_fixture_nosrc' => ['path' => FixtureRoot::path() . '/core', 'info' => [PlanExporter::INFO_KEY => []]],
      'bcg_fixture_invalid' => ['path' => FixtureRoot::path(), 'info' => [PlanExporter::INFO_KEY => '[TEST] not a mapping']],
    ];

    // Act.
    try {
      new PlanExporter()->export($modules);
      $this->fail('The export did not throw.');
    }
    catch (PlanException $exception) {
      $errors = $exception->errors;
    }

    // Assert.
    $this->assertSame([
      'Module bcg_fixture_missing has no "bundle_class_generator" settings in its info file.',
      'Module bcg_fixture_legacy contains no generated code.',
      'Module bcg_fixture_nosrc contains no generated code.',
      'Module bcg_fixture_invalid has no "bundle_class_generator" settings in its info file.',
    ], $errors);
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
    $modules = ['bcg_fixture_ids' => ['path' => FixtureRoot::modulePath('bcg_fixture_ids'), 'info' => [PlanExporter::INFO_KEY => ['entity_types' => ['node']]]]];

    $layer = new PlanExporter()->export($modules)->layer('bcg_fixture_ids');

    $this->assertSame(['field_fx_related' => 'RelatedKeys'], $layer->idGetters);
    $this->assertSame(['Related'], array_keys($layer->concepts), 'A hand-written interface without a concept trait is not a concept.');
    $this->assertSame(['Related' => ['node' => 'field_fx_related']], $layer->concepts['Related']->methods);
  }

  /**
   * Tests a generated concept interface that lost its trait is reported.
   */
  public function testExportGeneratedConceptWithoutTrait(): void {
    FixtureRoot::register();
    $modules = ['bcg_fixture_orphan' => ['path' => FixtureRoot::modulePath('bcg_fixture_orphan'), 'info' => [PlanExporter::INFO_KEY => ['entity_types' => ['node']]]]];

    $this->expectException(PlanException::class);
    $this->expectExceptionMessage('The generated concept interface Drupal\bcg_fixture_orphan\Entity\Node\OrphanFieldInterface has no trait with #[ReadsField] markers. Regenerate it or remove it.');

    new PlanExporter()->export($modules);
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
