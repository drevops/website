<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Plan;

use Drupal\bundle_class_generator\Plan\Concept;
use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Plan\PlanException;
use Drupal\bundle_class_generator\Plan\PlanExporter;
use Drupal\bundle_class_generator\Plan\PlanLoader;
use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\bundle_class_generator\Unit\Fixtures\FixtureRoot;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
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
          'id_getters' => ['field_fx_tags' => 'TagIds'],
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

}
