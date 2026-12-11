<?php

declare(strict_types=1);

use Drupal\block\BlockInterface;
use Drupal\block_content\Entity\BlockContent;
use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\datetime_range\Plugin\Field\FieldType\DateRangeItem;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\link\LinkItemInterface;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\taxonomy\TermInterface;
use Drupal\webform\WebformInterface;

/**
 * Writes the ct_entity code from CivicTheme's config/install.
 *
 * A field that more than 1 bundle carries belongs to a concept in CONCEPTS:
 * 1 interface per concept and 1 trait per concept and entity type. A field
 * that only 1 bundle carries becomes a plain method on its bundle class.
 * Generation stops when the configuration and CONCEPTS disagree, or when a
 * method would replace a method of the core entity class.
 */
final class CtEntityGenerator {

  /**
   * Entity types: sub-namespace, core class, prefix, word, config, type word.
   */
  const array ENTITY_TYPES = [
    'block_content' => [
      'BlockContent',
      BlockContent::class,
      'field_c_b_',
      'content block',
      'block_content.type',
      'block type',
    ],
    'media' => ['Media', Media::class, 'field_c_m_', 'media item', 'media.type', 'media type'],
    'node' => ['Node', Node::class, 'field_c_n_', 'node', 'node.type', 'content type'],
    'paragraph' => [
      'Paragraph',
      Paragraph::class,
      'field_c_p_',
      'paragraph',
      'paragraphs.paragraphs_type',
      'paragraph type',
    ],
  ];

  /**
   * Concepts: sub-namespace, description, and fields by method name.
   *
   * An empty sub-namespace places the interface in Drupal\ct_entity\Entity,
   * for concepts that more than 1 entity type carries.
   */
  const array CONCEPTS = [
    'Banner' => ['', 'banner appearance', [
      'BannerType' => ['node' => 'field_c_n_banner_type', 'block_content' => 'field_c_b_banner_type'],
      'BannerTheme' => ['node' => 'field_c_n_banner_theme', 'block_content' => 'field_c_b_theme'],
      'BannerBackground' => ['node' => 'field_c_n_banner_background', 'block_content' => 'field_c_b_background_image'],
      'BannerFeaturedImage' => [
        'node' => 'field_c_n_banner_featured_image',
        'block_content' => 'field_c_b_featured_image',
      ],
      'BannerBlendMode' => ['node' => 'field_c_n_banner_blend_mode', 'block_content' => 'field_c_b_banner_blend_mode'],
    ]],
    'Components' => ['', 'components', [
      'Components' => ['node' => 'field_c_n_components', 'block_content' => 'field_c_b_components'],
    ]],
    'Summary' => ['', 'summary', [
      'SummaryText' => ['node' => 'field_c_n_summary', 'paragraph' => 'field_c_p_summary'],
    ]],
    'Topics' => ['', 'topics', [
      'Topics' => ['node' => 'field_c_n_topics', 'paragraph' => 'field_c_p_topics'],
    ]],
    'VerticalSpacing' => ['', 'vertical spacing', [
      'VerticalSpacing' => ['node' => 'field_c_n_vertical_spacing', 'paragraph' => 'field_c_p_vertical_spacing'],
    ]],
    'Theme' => ['', 'component theme', [
      'ComponentTheme' => ['block_content' => 'field_c_b_theme', 'paragraph' => 'field_c_p_theme'],
    ]],
    'Link' => ['', 'link', [
      'Link' => ['block_content' => 'field_c_b_link', 'paragraph' => 'field_c_p_link'],
    ]],
    'DateRange' => ['', 'date range', [
      'DateRange' => ['node' => 'field_c_n_date_range', 'paragraph' => 'field_c_p_date_range'],
    ]],
    'BannerContent' => ['Node', 'banner content', [
      'BannerTitle' => ['node' => 'field_c_n_banner_title'],
      'BannerHideBreadcrumb' => ['node' => 'field_c_n_banner_hide_breadcrumb'],
      'BannerComponents' => ['node' => 'field_c_n_banner_components'],
      'BannerComponentsBottom' => ['node' => 'field_c_n_banner_components_bott'],
    ]],
    'Body' => ['Node', 'body', ['Body' => ['node' => 'field_c_n_body']]],
    'HideTags' => ['Node', 'hide tags', ['HideTags' => ['node' => 'field_c_n_hide_tags']]],
    'LastUpdated' => ['Node', 'last updated', [
      'ShowLastUpdated' => ['node' => 'field_c_n_show_last_updated'],
      'CustomLastUpdated' => ['node' => 'field_c_n_custom_last_updated'],
    ]],
    'PageLayout' => ['Node', 'page layout', [
      'ShowToc' => ['node' => 'field_c_n_show_toc'],
      'HideSidebar' => ['node' => 'field_c_n_hide_sidebar'],
    ]],
    'SiteSection' => ['Node', 'site section', ['SiteSection' => ['node' => 'field_c_n_site_section']]],
    'Thumbnail' => ['Node', 'thumbnail', ['Thumbnail' => ['node' => 'field_c_n_thumbnail']]],
    'MediaTags' => ['Media', 'media tags', ['MediaTags' => ['media' => 'field_c_m_media_tags']]],
    'Transcript' => ['Media', 'transcript', [
      'Transcript' => ['media' => 'field_c_m_transcript'],
      'TranscriptLink' => ['media' => 'field_c_m_transcript_link'],
    ]],
    'Background' => ['Paragraph', 'background', ['Background' => ['paragraph' => 'field_c_p_background']]],
    'Content' => ['Paragraph', 'content', ['Content' => ['paragraph' => 'field_c_p_content']]],
    'Date' => ['Paragraph', 'date', ['Date' => ['paragraph' => 'field_c_p_date']]],
    'Expand' => ['Paragraph', 'expand', ['Expand' => ['paragraph' => 'field_c_p_expand']]],
    'Icon' => ['Paragraph', 'icon', ['Icon' => ['paragraph' => 'field_c_p_icon']]],
    'Image' => ['Paragraph', 'image', ['Images' => ['paragraph' => 'field_c_p_image']]],
    'ImagePosition' => ['Paragraph', 'image position', [
      'ImagePosition' => ['paragraph' => 'field_c_p_image_position'],
    ]],
    'Links' => ['Paragraph', 'links', ['Links' => ['paragraph' => 'field_c_p_links']]],
    'ListDisplay' => ['Paragraph', 'list display', [
      'ListColumnCount' => ['paragraph' => 'field_c_p_list_column_count'],
      'ListFillWidth' => ['paragraph' => 'field_c_p_list_fill_width'],
      'ListLinkAbove' => ['paragraph' => 'field_c_p_list_link_above'],
      'ListLinkBelow' => ['paragraph' => 'field_c_p_list_link_below'],
    ]],
    'ListItems' => ['Paragraph', 'list items', ['ListItems' => ['paragraph' => 'field_c_p_list_items']]],
    'Reference' => ['Paragraph', 'reference', ['Reference' => ['paragraph' => 'field_c_p_reference']]],
    'Title' => ['Paragraph', 'title', ['Title' => ['paragraph' => 'field_c_p_title']]],
  ];

  /**
   * Concepts whose interface and trait are written by hand.
   */
  const array MANUAL = ['Image'];

  /**
   * Multi-value reference fields that also expose their target IDs.
   */
  const array ID_GETTERS = [
    'field_c_p_list_topics' => 'ListTopicIds',
    'field_c_p_list_site_sections' => 'ListSiteSectionIds',
  ];

  /**
   * Entity interfaces of reference targets, keyed by target entity type.
   */
  const array TARGETS = [
    'block' => BlockInterface::class,
    'file' => FileInterface::class,
    'media' => MediaInterface::class,
    'node' => NodeInterface::class,
    'paragraph' => ParagraphInterface::class,
    'taxonomy_term' => TermInterface::class,
    'webform' => WebformInterface::class,
  ];

  /**
   * Test arguments per kind: reader, getter value, setter args, stored value.
   */
  const array SAMPLES = [
    'string' => ['getFieldString', "'[TEST] Value'", "['[TEST] Value']", "'[TEST] Value'"],
    'strings' => [
      'getFieldStrings',
      "['[TEST] First', '[TEST] Second']",
      "[['first' => '[TEST] First', 'second' => '[TEST] Second']]",
      "['[TEST] First', '[TEST] Second']",
    ],
    'int' => ['getFieldInteger', '3', '[3]', '3'],
    'bool' => ['getFieldBoolean', 'TRUE', '[TRUE]', 'TRUE'],
    'text' => [
      'getFieldString',
      "'<p>[TEST] Text</p>'",
      "['<p>[TEST] Text</p>', 'civictheme_rich_text']",
      "['value' => '<p>[TEST] Text</p>', 'format' => 'civictheme_rich_text']",
    ],
    'links' => ['getFieldLinks', '[]', "[[2 => ['uri' => 'internal:/']]]", "[['uri' => 'internal:/']]"],
    'link' => [
      '',
      '',
      "['https://example.com', '[TEST] Link']",
      "['uri' => 'https://example.com', 'title' => '[TEST] Link']",
    ],
    'date' => ['', '', "['2026-01-01']", "'2026-01-01'"],
    'daterange' => [
      '',
      '',
      "['2026-01-01T10:00:00', '2026-01-02T10:00:00']",
      "['value' => '2026-01-01T10:00:00', 'end_value' => '2026-01-02T10:00:00']",
    ],
    'entity' => ['', '', '[NULL]', 'NULL'],
    'entities' => ['', '', '[[]]', '[]'],
    'image' => ['', '', '[NULL]', 'NULL'],
  ];

  public function __construct(
    protected string $module,
    protected string $source,
    protected string $template = __DIR__ . '/CivicthemeFieldAccessorTest.php.tpl',
    protected array $concepts = self::CONCEPTS,
  ) {}

  /**
   * Generates every file.
   *
   * @throws \RuntimeException
   *   When the configuration and CONCEPTS disagree, the test template cannot
   *   be read or a file cannot be written.
   */
  public function generate(): string {
    $template = is_readable($this->template) ? file_get_contents($this->template) : FALSE;

    if (!is_string($template)) {
      throw new \RuntimeException(sprintf('Cannot read the test template %s.', $this->template));
    }

    $fields = $this->readFields();
    $bundles = $this->readBundles($fields);
    $concepts = $this->readConcepts($fields, $bundles);
    $bundles = $this->assignConcepts($bundles, $concepts);
    $rows = [];
    $interfaces = 0;

    foreach ($concepts as $name => $concept) {
      if (in_array($name, self::MANUAL, TRUE)) {
        continue;
      }

      $directory = '/src/Entity/' . ($concept['ns'] === '' ? '' : $concept['ns'] . '/');
      $this->write($directory . $name . 'FieldInterface.php', $this->renderInterface($name, $concept));
      $interfaces++;

      foreach (array_keys($concept['entity_types']) as $entity_type) {
        $entity_type = (string) $entity_type;
        $this->write('/src/Entity/' . self::ENTITY_TYPES[$entity_type][0] . '/' . $name . 'FieldTrait.php', $this->renderTrait($name, $concept, $entity_type));
      }
    }

    // Each concept trait is tested through the first bundle class using it.
    $tested = [];

    foreach ($bundles as $bundle) {
      $this->write('/src/Entity/' . $bundle['ns'] . '/' . $bundle['class'] . '.php', $this->renderBundle($bundle));

      foreach ($bundle['concepts'] as $name) {
        $key = $name . '.' . $bundle['entity_type'];

        if (isset($tested[$key]) || in_array($name, self::MANUAL, TRUE)) {
          continue;
        }

        $tested[$key] = TRUE;

        foreach ($concepts[$name]['entity_types'][$bundle['entity_type']] as $method => $field) {
          $rows[] = ['class' => $bundle['fqcn'], 'method' => $method] + $field;
        }
      }

      foreach ($bundle['plain'] as $field) {
        $rows[] = ['class' => $bundle['fqcn'], 'method' => $field['method']] + $field;
      }
    }

    $this->write('/tests/src/Unit/CivicthemeFieldAccessorTest.php', $this->renderTest($rows, $template));

    return sprintf("Generated %d field interfaces and %d bundle classes.\n", $interfaces, count($bundles));
  }

  /**
   * Reads every CivicTheme field that at least 1 bundle uses.
   *
   * @return array<string, array<string, mixed>>
   *   Field descriptions, keyed by entity type ID and field name.
   */
  protected function readFields(): array {
    $fields = [];

    foreach ($this->files('field.storage.*.yml') as $file) {
      [, , $entity_type, $field_name] = explode('.', basename($file, '.yml'));
      $instances = $this->files('field.field.' . $entity_type . '.*.' . $field_name . '.yml');

      if (!isset(self::ENTITY_TYPES[$entity_type]) || $instances === []) {
        continue;
      }

      $storage = $this->yaml($file);
      $target_type = (string) ($storage['settings']['target_type'] ?? '');

      $fields[$entity_type . '.' . $field_name] = [
        'entity_type' => $entity_type,
        'field_name' => $field_name,
        'label' => (string) ($this->yaml($instances[0])['label'] ?? $field_name),
        'kind' => $this->kind((string) $storage['type'], (int) $storage['cardinality'], $target_type),
        'target' => self::TARGETS[$target_type] ?? NULL,
        'ids' => self::ID_GETTERS[$field_name] ?? NULL,
        'bundles' => count($instances),
      ];
    }

    ksort($fields);

    return $fields;
  }

  /**
   * Reads every CivicTheme bundle with the fields it carries.
   *
   * @param array<string, array<string, mixed>> $fields
   *   The field descriptions.
   *
   * @return list<array<string, mixed>>
   *   Bundle descriptions.
   */
  protected function readBundles(array $fields): array {
    $bundles = [];

    foreach (self::ENTITY_TYPES as $entity_type => [$ns, , , , $config_prefix, $type_word]) {
      foreach ($this->files($config_prefix . '.*.yml') as $file) {
        $bundle = substr(basename($file, '.yml'), strlen($config_prefix) + 1);
        $yaml = $this->yaml($file);
        $class = $this->camel((string) preg_replace('/^civictheme_/', '', $bundle));
        $bundle_fields = [];

        foreach ($this->files('field.field.' . $entity_type . '.' . $bundle . '.*.yml') as $instance) {
          $field_name = explode('.', basename($instance, '.yml'))[4];
          if (isset($fields[$entity_type . '.' . $field_name])) {
            $bundle_fields[$field_name] = $fields[$entity_type . '.' . $field_name];
          }
        }

        ksort($bundle_fields);

        $bundles[] = [
          'entity_type' => $entity_type,
          'bundle' => $bundle,
          'ns' => $ns,
          'class' => $class,
          'fqcn' => 'Drupal\\ct_entity\\Entity\\' . $ns . '\\' . $class,
          'label' => (string) ($yaml['label'] ?? $yaml['name'] ?? $bundle),
          'type_word' => $type_word,
          'fields' => $bundle_fields,
        ];
      }
    }

    return $bundles;
  }

  /**
   * Resolves CONCEPTS against the fields CivicTheme ships.
   *
   * @param array<string, array<string, mixed>> $fields
   *   The field descriptions.
   * @param list<array<string, mixed>> $bundles
   *   The bundle descriptions.
   *
   * @return array<string, array<string, mixed>>
   *   Concepts with the field description behind each method, keyed by name.
   */
  protected function readConcepts(array $fields, array $bundles): array {
    $concepts = [];
    $claimed = [];

    foreach ($this->concepts as $name => [$ns, $description, $methods]) {
      $concept = ['ns' => $ns, 'description' => $description, 'entity_types' => []];

      foreach ($methods as $method => $by_type) {
        $first = NULL;

        foreach ($by_type as $entity_type => $field_name) {
          $field = $fields[$entity_type . '.' . $field_name] ?? throw new \RuntimeException(sprintf('Concept %s names %s.%s, which CivicTheme does not ship.', $name, $entity_type, $field_name));
          $first ??= $field;

          if ($field['kind'] !== $first['kind'] || $field['target'] !== $first['target']) {
            throw new \RuntimeException(sprintf('Concept %s reads %s with different field types.', $name, $method));
          }

          $this->assertNoCoreMethod(self::ENTITY_TYPES[$entity_type][1], $method);
          $concept['entity_types'][$entity_type][$method] = ['label' => $first['label']] + $field;
          $claimed[$entity_type . '.' . $field_name] = TRUE;
        }
      }

      $concepts[$name] = $concept;
    }

    foreach ($fields as $key => $field) {
      if ($field['bundles'] > 1 && !isset($claimed[$key])) {
        throw new \RuntimeException(sprintf('%s is on %d bundles but in no concept. Add it to CONCEPTS.', $key, $field['bundles']));
      }
    }

    return $concepts;
  }

  /**
   * Splits each bundle's fields into concepts and plain methods.
   *
   * @param list<array<string, mixed>> $bundles
   *   The bundle descriptions.
   * @param array<string, array<string, mixed>> $concepts
   *   The resolved concepts.
   *
   * @return list<array<string, mixed>>
   *   The bundle descriptions with 'concepts' and 'plain' added.
   */
  protected function assignConcepts(array $bundles, array $concepts): array {
    foreach ($bundles as &$bundle) {
      $bundle['concepts'] = [];
      $covered = [];
      $partial = [];

      foreach ($concepts as $name => $concept) {
        $methods = $concept['entity_types'][$bundle['entity_type']] ?? [];
        $names = array_column($methods, 'field_name');
        $carried = array_intersect($names, array_keys($bundle['fields']));

        if ($carried === []) {
          continue;
        }

        if (count($carried) !== count($names)) {
          $partial[$name] = $carried;
          continue;
        }

        $bundle['concepts'][] = $name;
        $covered = array_merge($covered, $names);
      }

      // A field can belong to more than 1 concept, so a partial match is only
      // an error when no fully carried concept covers its fields.
      foreach ($partial as $name => $carried) {
        if (array_diff($carried, $covered) !== []) {
          throw new \RuntimeException(sprintf('%s carries only part of concept %s.', $bundle['bundle'], $name));
        }
      }

      $bundle['plain'] = [];

      foreach (array_diff_key($bundle['fields'], array_flip($covered)) as $field_name => $field) {
        $prefix = self::ENTITY_TYPES[$bundle['entity_type']][2];
        $method = $this->camel(substr($field_name, strlen($prefix)));
        $this->assertNoCoreMethod(self::ENTITY_TYPES[$bundle['entity_type']][1], $method);
        $bundle['plain'][] = ['method' => $method] + $field;
      }
    }

    return $bundles;
  }

  /**
   * Throws when a getter or setter would replace a core entity method.
   */
  protected function assertNoCoreMethod(string $core_class, string $method): void {
    foreach (['get', 'set'] as $verb) {
      if (method_exists($core_class, $verb . $method)) {
        throw new \RuntimeException(sprintf('%s::%s%s() exists. Name the method differently in CtEntityGenerator.', $core_class, $verb, $method));
      }
    }
  }

  /**
   * Maps a field storage to the accessor kind that reads it.
   */
  protected function kind(string $type, int $cardinality, string $target_type): string {
    $single = $cardinality === 1;

    $kind = match ($type) {
      'boolean' => 'bool',
      'integer', 'list_integer' => 'int',
      'string', 'string_long', 'list_string' => $single ? 'string' : 'strings',
      'text', 'text_long', 'text_with_summary' => 'text',
      'link' => $single ? 'link' : 'links',
      'datetime' => 'date',
      'daterange' => 'daterange',
      'image' => $single ? 'image' : 'entities',
      'entity_reference', 'entity_reference_revisions', 'file', 'webform' => $single ? 'entity' : 'entities',
      default => throw new \RuntimeException(sprintf('Field type %s has no accessor kind.', $type)),
    };

    if (in_array($kind, ['entity', 'entities'], TRUE) && !isset(self::TARGETS[$target_type])) {
      throw new \RuntimeException(sprintf('Target type %s has no entity interface in TARGETS.', $target_type));
    }

    if (!$single && in_array($kind, ['int', 'bool', 'text', 'date', 'daterange'], TRUE)) {
      throw new \RuntimeException(sprintf('Multi-value %s fields have no accessor kind.', $type));
    }

    return $kind;
  }

  /**
   * Renders the getter and setter of 1 field.
   *
   * @param array<string, mixed> $field
   *   The field description.
   * @param string $m
   *   The method name base.
   * @param string $ns
   *   The sub-namespace of the file the methods are written to.
   *
   * @return array{list<array{doc: string, signature: string, body: string}>, list<string>}
   *   The methods, and the classes the file imports for them.
   */
  protected function accessors(array $field, string $m, string $ns): array {
    $f = $field['field_name'];
    $label = "'" . $field['label'] . "'";
    $type = $field['target'];
    $short = $type === NULL ? '' : substr($type, strrpos($type, '\\') + 1);
    $import = $type;

    // An upstream interface named like a local one is imported under an alias.
    if ($short === $ns . 'Interface') {
      $short = 'Upstream' . $short;
      $import = $type . ' as ' . $short;
    }

    $uses = [];
    $methods = [];
    $add = static function (string $doc, string $signature, string $body) use (&$methods): void {
      $methods[] = ['doc' => $doc, 'signature' => $signature, 'body' => $body];
    };
    $set = "\$this->set('$f', \$value);\n\n    return \$this;";
    $set_list = "\$this->set('$f', array_values(\$values));\n\n    return \$this;";

    switch ($field['kind']) {
      case 'string':
        $add($this->doc("Gets the $label value.", 'Gets the value.', [], 'string|null', 'The value, or NULL when the field is empty.'), "get$m(): ?string", "return \$this->getFieldString('$f');");
        $add($this->doc("Sets the $label value.", 'Sets the value.', ['string|null $value' => 'The value, or NULL to empty the field.']), "set$m(?string \$value): static", $set);
        break;

      case 'text':
        $add($this->doc("Gets the $label markup.", 'Gets the markup.', [], 'string|null', 'The unfiltered markup, or NULL when the field is empty.'), "get$m(): ?string", "return \$this->getFieldString('$f');");
        $add($this->doc("Sets the $label markup.", 'Sets the markup.', [
          'string|null $value' => 'The markup, or NULL to empty the field.',
          'string|null $format' => 'The text format ID, or NULL for the fallback format.',
        ]), "set$m(?string \$value, ?string \$format = NULL): static", "\$this->set('$f', \$value === NULL ? NULL : ['value' => \$value, 'format' => \$format]);\n\n    return \$this;");
        break;

      case 'strings':
        $add($this->doc("Gets the $label values.", 'Gets the values.', [], 'string[]', 'The values, in field order.'), "get$m(): array", "return \$this->getFieldStrings('$f');");
        $add($this->doc("Sets the $label values.", 'Sets the values.', ['string[] $values' => 'The values.']), "set$m(array \$values): static", $set_list);
        break;

      case 'int':
        $add($this->doc("Gets the $label value.", 'Gets the value.', [], 'int|null', 'The value, or NULL when the field is empty.'), "get$m(): ?int", "return \$this->getFieldInteger('$f');");
        $add($this->doc("Sets the $label value.", 'Sets the value.', ['int|null $value' => 'The value, or NULL to empty the field.']), "set$m(?int \$value): static", $set);
        break;

      case 'bool':
        $add($this->doc("Checks the $label setting.", 'Checks the setting.', [], 'bool', 'TRUE when the setting is on, FALSE when it is off or empty.'), "get$m(): bool", "return \$this->getFieldBoolean('$f');");
        $add($this->doc("Sets the $label setting.", 'Sets the setting.', ['bool $value' => 'TRUE to turn the setting on.']), "set$m(bool \$value): static", $set);
        break;

      case 'link':
        $uses[] = LinkItemInterface::class;
        $add($this->doc("Gets the $label link.", 'Gets the link.', [], '\\Drupal\\link\\LinkItemInterface|null', 'The link item, or NULL when the field is empty.'), "get$m(): ?LinkItemInterface", "return \$this->getFieldLinks('$f')[0] ?? NULL;");
        $add($this->doc("Sets the $label link.", 'Sets the link.', [
          'string $uri' => 'The link URI.',
          'string $title' => 'The link text.',
        ]), "set$m(string \$uri, string \$title = ''): static", "\$this->set('$f', ['uri' => \$uri, 'title' => \$title]);\n\n    return \$this;");
        break;

      case 'links':
        $add($this->doc("Gets the $label links.", 'Gets the links.', [], '\\Drupal\\link\\LinkItemInterface[]', 'The link items, in field order.'), "get$m(): array", "return \$this->getFieldLinks('$f');");
        $add($this->doc("Sets the $label links.", 'Sets the links.', ['array<int, array{uri: string, title?: string}> $values' => 'The links, each with a URI and optional title.']), "set$m(array \$values): static", $set_list);
        break;

      case 'date':
        $uses[] = DrupalDateTime::class;
        $add($this->doc("Gets the $label date.", 'Gets the date.', [], '\\Drupal\\Core\\Datetime\\DrupalDateTime|null', 'The date, or NULL when the field is empty.'), "get$m(): ?DrupalDateTime", "return \$this->getFieldDate('$f');");
        $add($this->doc("Sets the $label date.", 'Sets the date.', ['string|null $value' => 'The date in the storage format of the field, or NULL to empty the field.']), "set$m(?string \$value): static", $set);
        break;

      case 'daterange':
        $uses[] = DateRangeItem::class;
        $add($this->doc("Gets the $label date range.", 'Gets the date range.', [], '\\Drupal\\datetime_range\\Plugin\\Field\\FieldType\\DateRangeItem|null', 'The item carrying the start and end dates, or NULL when the field is empty.'), "get$m(): ?DateRangeItem", "\$item = \$this->getFieldItems('$f')?->first();\n\n    return \$item instanceof DateRangeItem && !\$item->isEmpty() ? \$item : NULL;");
        $add($this->doc("Sets the $label date range.", 'Sets the date range.', [
          'string|null $start' => 'The start in the storage format of the field, or NULL to empty the field.',
          'string|null $end' => 'The end in the storage format of the field, required with a start.',
        ], throws: 'When a start is given without an end.'), "set$m(?string \$start, ?string \$end = NULL): static", "if (\$start !== NULL && \$end === NULL) {\n      throw new \\InvalidArgumentException('A date range needs an end.');\n    }\n\n    \$this->set('$f', \$start === NULL ? NULL : ['value' => \$start, 'end_value' => \$end]);\n\n    return \$this;");
        break;

      case 'image':
        $uses[] = ImageItem::class;
        $uses[] = FileInterface::class;
        $add($this->doc("Gets the $label image.", 'Gets the image.', [], '\\Drupal\\image\\Plugin\\Field\\FieldType\\ImageItem|null', 'The item carrying the file and its alternative text, or NULL when the field is empty.'), "get$m(): ?ImageItem", "\$item = \$this->getFieldItems('$f')?->first();\n\n    return \$item instanceof ImageItem && !\$item->isEmpty() ? \$item : NULL;");
        $add($this->doc("Sets the $label image.", 'Sets the image.', [
          '\\Drupal\\file\\FileInterface|null $file' => 'The image file, or NULL to empty the field.',
          'string $alt' => 'The alternative text.',
        ]), "set$m(?FileInterface \$file, string \$alt = ''): static", "\$this->set('$f', \$file instanceof FileInterface ? ['target_id' => \$file->id(), 'alt' => \$alt] : NULL);\n\n    return \$this;");
        break;

      case 'entity':
        $uses[] = $import;
        $add($this->doc("Gets the entity $label references.", 'Gets the referenced entity.', [], "\\$type|null", 'The entity, or NULL when the field is empty or the entity is gone.'), "get$m(): ?$short", "\$entity = \$this->getFieldReferencedEntity('$f');\n\n    return \$entity instanceof $short ? \$entity : NULL;");
        $add($this->doc("Sets the entity $label references.", 'Sets the referenced entity.', ["\\$type|null \$value" => 'The entity, or NULL to empty the field.']), "set$m(?$short \$value): static", $set);
        break;

      case 'entities':
        $uses[] = $import;
        $add($this->doc("Gets the entities $label references.", 'Gets the referenced entities.', [], "\\{$type}[]", 'The entities, keyed by field delta.'), "get$m(): array", "return array_filter(\$this->getFieldReferencedEntities('$f'), static fn(mixed \$entity): bool => \$entity instanceof $short);");
        if ($field['ids'] !== NULL) {
          $add($this->doc("Gets the IDs of the entities $label references.", 'Gets the IDs of the referenced entities.', [], 'int[]', 'The target IDs, in field order, without loading the entities.'), "get{$field['ids']}(): array", "return \$this->getFieldTargetIds('$f');");
        }
        $add($this->doc("Sets the entities $label references.", 'Sets the referenced entities.', ["\\{$type}[] \$values" => 'The entities.']), "set$m(array \$values): static", $set_list);
        break;
    }

    return [$methods, $uses];
  }

  /**
   * Renders the interface of a concept.
   *
   * @param string $name
   *   The concept name.
   * @param array<string, mixed> $concept
   *   The resolved concept.
   */
  protected function renderInterface(string $name, array $concept): string {
    $ns = $concept['ns'];
    $declarations = [];
    $uses = [];
    $first = reset($concept['entity_types']);

    foreach ($first as $method => $field) {
      [$methods, $method_uses] = $this->accessors($field, $method, $ns);
      $uses = array_merge($uses, $field['kind'] === 'entities' ? [] : $method_uses);

      foreach ($methods as $accessor) {
        $declarations[] = $accessor['doc'] . "  public function {$accessor['signature']};";
      }
    }

    $words = array_map(static fn(int|string $entity_type): string => (self::ENTITY_TYPES[$entity_type][3] ?? $entity_type) . 's', array_keys($concept['entity_types']));
    $doc = "/**\n * Defines the {$concept['description']} fields of " . $this->sentence($words, 'and') . ".\n */\n";

    return $this->header($ns, $uses) . $doc . "interface {$name}FieldInterface {\n\n" . implode("\n\n", $declarations) . "\n\n}\n";
  }

  /**
   * Renders the trait of a concept for 1 entity type.
   *
   * @param string $name
   *   The concept name.
   * @param array<string, mixed> $concept
   *   The resolved concept.
   * @param string $entity_type
   *   The entity type ID.
   */
  protected function renderTrait(string $name, array $concept, string $entity_type): string {
    [$ns, , , $word] = self::ENTITY_TYPES[$entity_type];
    $implementations = [];
    $uses = [];
    $fields = [];

    foreach ($concept['entity_types'][$entity_type] as $method => $field) {
      [$methods, $method_uses] = $this->accessors($field, $method, $ns);
      $uses = array_merge($uses, $method_uses);
      $fields[] = "'" . $field['field_name'] . "'";

      foreach ($methods as $accessor) {
        $implementations[] = $this->method($accessor['signature'], $accessor['body']);
      }
    }

    $interface = $concept['ns'] === '' ? '\\Drupal\\ct_entity\\Entity\\' . $name . 'FieldInterface' : $name . 'FieldInterface';
    $lines = ['/**', " * Provides the {$concept['description']} fields of {$word}s.", ' *'];
    array_push($lines, ...$this->wrap("Implements $interface by reading " . $this->sentence($fields, 'and') . '.', ' * '));
    $doc = implode("\n", $lines) . "\n */\n";

    return $this->header($ns, $uses) . $doc . "trait {$name}FieldTrait {\n\n" . implode("\n\n", $implementations) . "\n\n}\n";
  }

  /**
   * Renders a CivicTheme bundle class.
   *
   * @param array<string, mixed> $bundle
   *   The bundle description.
   */
  protected function renderBundle(array $bundle): string {
    $interfaces = [];
    $uses = [];
    $traits = '';
    $names = $bundle['concepts'];
    sort($names);

    foreach ($names as $name) {
      $interfaces[] = $name . 'FieldInterface';
      $traits .= "  use {$name}FieldTrait;\n";

      if ($this->concepts[$name][0] === '') {
        $uses[] = 'Drupal\\ct_entity\\Entity\\' . $name . 'FieldInterface';
      }
    }

    $members = ["  /**\n   * {@inheritdoc}\n   */\n  public const string BUNDLE = '{$bundle['bundle']}';"];

    foreach ($bundle['plain'] as $field) {
      [$methods, $method_uses] = $this->accessors($field, $field['method'], $bundle['ns']);
      $uses = array_merge($uses, $method_uses);

      foreach ($methods as $accessor) {
        $members[] = $accessor['doc'] . "  public function {$accessor['signature']} {\n    {$accessor['body']}\n  }";
      }
    }

    sort($interfaces);
    $head = 'class ' . $bundle['class'] . ' extends Abstract' . $bundle['ns'];

    if ($interfaces !== []) {
      $line = $head . ' implements ' . implode(', ', $interfaces) . ' {';
      $head = strlen($line) <= 160 ? substr($line, 0, -2) : "$head implements\n  " . implode(",\n  ", $interfaces);
    }

    $body = ($traits === '' ? '' : $traits . "\n") . implode("\n\n", $members);

    return $this->header($bundle['ns'], $uses)
      . "/**\n * Bundle class for the '{$bundle['label']}' {$bundle['type_word']}.\n */\n"
      . "$head {\n\n$body\n\n}\n";
  }

  /**
   * Renders the opening of a file in a sub-namespace, with its imports.
   *
   * @param string $ns
   *   The sub-namespace, or an empty string for the root namespace.
   * @param list<string> $uses
   *   The classes to import.
   */
  protected function header(string $ns, array $uses): string {
    $uses = array_unique($uses);
    usort($uses, strcasecmp(...));
    $namespace = 'Drupal\\ct_entity\\Entity' . ($ns === '' ? '' : '\\' . $ns);
    $imports = $uses === [] ? '' : implode("\n", array_map(static fn(string $use): string => "use $use;", $uses)) . "\n\n";

    return "<?php\n\ndeclare(strict_types=1);\n\nnamespace $namespace;\n\n" . $imports;
  }

  /**
   * Renders the generated accessor test.
   *
   * @param list<array<string, mixed>> $rows
   *   The field descriptions, 1 per tested method, each with its class.
   * @param string $template
   *   The test template.
   */
  protected function renderTest(array $rows, string $template): string {
    $names = ['value', 'link', 'date', 'daterange', 'daterange_setter', 'image', 'image_setter'];
    $providers = array_fill_keys([...$names, 'entity', 'entity_setter', 'entities', 'entities_setter', 'setter'], []);
    $imports = [];

    foreach ($rows as $row) {
      $class = substr($row['class'], strrpos($row['class'], '\\') + 1);
      $alias = explode('\\', $row['class'])[3] . $class;
      $imports[$row['class']] = $row['class'] . ' as ' . $alias;
      $key = var_export($alias . '::' . $row['method'], TRUE);
      $f = var_export($row['field_name'], TRUE);
      [$reader, $sample, $args, $expected] = self::SAMPLES[$row['kind']];
      $base = "    yield $key => [$alias::class, 'get{$row['method']}'";
      $setter = "    yield $key => [$alias::class, 'set{$row['method']}'";

      if (in_array($row['kind'], ['entity', 'entities'], TRUE)) {
        $target = substr($row['target'], strrpos($row['target'], '\\') + 1);
        $imports[$row['target']] = $row['target'];
        $providers[$row['kind']][] = "$base, $f, $target::class];";
        $providers[$row['kind'] . '_setter'][] = "$setter, $f, $target::class];";
      }
      elseif ($row['kind'] === 'image') {
        $imports[FileInterface::class] = FileInterface::class;
        $providers['image'][] = "$base, $f];";
        $providers['image_setter'][] = "$setter, $f];";
      }
      elseif (in_array($row['kind'], ['link', 'date', 'daterange'], TRUE)) {
        $providers[$row['kind']][] = "$base, $f];";
      }
      else {
        $providers['value'][] = "$base, '$reader', $f, $sample];";
      }

      if ($row['ids'] !== NULL) {
        $providers['value'][] = '    yield ' . var_export($alias . '::get' . $row['ids'], TRUE) . " => [$alias::class, 'get{$row['ids']}', 'getFieldTargetIds', $f, [1, 2]];";
      }

      if ($row['kind'] !== 'image') {
        $providers['setter'][] = "$setter, $args, $f, $expected];";
      }

      if ($row['kind'] === 'daterange') {
        $providers['setter'][] = '    yield ' . var_export($alias . '::set' . $row['method'] . ' cleared', TRUE) . " => [$alias::class, 'set{$row['method']}', [NULL], $f, NULL];";
        $providers['daterange_setter'][] = "$setter];";
      }
    }

    $covers = array_map(static fn(string $import): string => '#[CoversClass(' . substr($import, strrpos($import, ' ') + 1) . '::class)]', array_filter($imports, static fn(string $import): bool => str_contains($import, ' as ')));
    usort($imports, strcasecmp(...));
    sort($covers);

    $replacements = [
      '{{ uses }}' => implode("\n", array_map(static fn(string $import): string => "use $import;", $imports)),
      '{{ covers }}' => implode("\n", $covers),
    ];

    foreach ($providers as $name => $lines) {
      $replacements['{{ ' . $name . ' }}'] = implode("\n", $lines);
    }

    $sections = array_map(static fn(array $lines): bool => $lines !== [], $providers);
    $sections['reference'] = $sections['entity'] || $sections['entities'];
    $sections['items'] = $sections['daterange'] || $sections['image'];

    // Each section holds a test and its provider, or an import only that test
    // uses. A provider without rows fails, so its section is dropped.
    $template = (string) preg_replace_callback('/^\{\{ begin (\w+) \}\}\n(.*?)^\{\{ end \1 \}\}\n/ms', static fn(array $matches): string => $sections[$matches[1]] ? $matches[2] : '', $template);

    return strtr($template, $replacements);
  }

  /**
   * Renders a method docblock wrapped at 80 characters.
   *
   * @param string $summary
   *   The summary line.
   * @param string $fallback
   *   A shorter summary for when the first does not fit on 1 line.
   * @param array<string, string> $params
   *   Parameter descriptions, keyed by "type $name".
   * @param string $return
   *   The return type, or an empty string for a setter returning $this.
   * @param string $return_description
   *   The return description.
   * @param string $throws
   *   When the method throws an invalid argument exception, or empty.
   */
  protected function doc(string $summary, string $fallback, array $params, string $return = '', string $return_description = '', string $throws = ''): string {
    $lines = ['  /**', '   * ' . (strlen($summary) <= 77 ? $summary : $fallback)];

    if ($params !== []) {
      $lines[] = '   *';
      foreach ($params as $param => $description) {
        $lines[] = "   * @param $param";
        array_push($lines, ...$this->wrap($description, '   *   '));
      }
    }

    if ($return !== '') {
      $lines[] = '   *';
      $lines[] = "   * @return $return";
      array_push($lines, ...$this->wrap($return_description, '   *   '));
    }

    if ($throws !== '') {
      $lines[] = '   *';
      $lines[] = '   * @throws \\InvalidArgumentException';
      array_push($lines, ...$this->wrap($throws, '   *   '));
    }

    $lines[] = '   */';

    return implode("\n", $lines) . "\n";
  }

  /**
   * Renders a trait method that inherits its docblock.
   */
  protected function method(string $signature, string $body): string {
    return "  /**\n   * {@inheritdoc}\n   */\n  public function $signature {\n    $body\n  }";
  }

  /**
   * Joins words into an English list.
   *
   * @param list<string> $words
   *   The words.
   * @param string $conjunction
   *   The word before the last item.
   */
  protected function sentence(array $words, string $conjunction): string {
    $last = array_pop($words);

    return $words === [] ? (string) $last : implode(', ', $words) . " $conjunction $last";
  }

  /**
   * Wraps docblock text at 80 characters.
   *
   * @return string[]
   *   The wrapped lines, each with its prefix.
   */
  protected function wrap(string $text, string $prefix): array {
    return array_map(static fn(string $line): string => $prefix . $line, explode("\n", wordwrap($text, 80 - strlen($prefix), "\n", TRUE)));
  }

  /**
   * Converts a snake_case name to PascalCase.
   */
  protected function camel(string $name): string {
    return str_replace(' ', '', ucwords(str_replace('_', ' ', $name)));
  }

  /**
   * Lists the source files whose names match a pattern, in name order.
   *
   * Reads the directory rather than calling glob(), which cannot list a stream
   * wrapper.
   *
   * @return string[]
   *   The file paths.
   */
  protected function files(string $pattern): array {
    $regex = '/^' . str_replace('\\*', '.*', preg_quote($pattern, '/')) . '$/';
    $names = preg_grep($regex, scandir($this->source) ?: []) ?: [];

    return array_map(fn(string $name): string => $this->source . '/' . $name, array_values($names));
  }

  /**
   * Parses a YAML file.
   *
   * @return array<string, mixed>
   *   The parsed data.
   */
  protected function yaml(string $file): array {
    $data = Yaml::decode((string) file_get_contents($file));

    return is_array($data) ? $data : [];
  }

  /**
   * Writes a file relative to the module, creating its directory.
   *
   * @throws \RuntimeException
   *   When the directory cannot be created or the file cannot be written.
   */
  protected function write(string $path, string $content): void {
    $path = $this->module . $path;
    $directory = dirname($path);
    $is_written = (is_dir($directory) || mkdir($directory, 0777, TRUE)) && file_put_contents($path, $content) === strlen($content);

    if (!$is_written) {
      throw new \RuntimeException(sprintf('Cannot write %s.', $path));
    }
  }

}
