<?php

declare(strict_types=1);

use Drupal\block\BlockInterface;
use Drupal\block_content\Entity\BlockContent;
use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\datetime_range\Plugin\Field\FieldType\DateRangeItem;
use Drupal\file\FileInterface;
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
 * Field interfaces listed in MANUAL are written by hand and left alone.
 * Generation stops when a getter or setter would override a method of the
 * core entity class and METHOD_NAMES gives no other name.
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
   * Field interfaces written by hand, as sub-namespace and short name.
   */
  const array MANUAL = ['Media\\Image', 'Paragraph\\Image'];

  /**
   * Method name bases that replace a field's name to avoid a core method.
   */
  const array METHOD_NAMES = [
    'BlockContent\\Theme' => 'ComponentTheme',
    'Paragraph\\Summary' => 'SummaryText',
    'Paragraph\\Theme' => 'ComponentTheme',
  ];

  /**
   * Multi-value reference fields that also expose their target IDs.
   */
  const array ID_GETTERS = [
    'Paragraph\\ListTopics' => 'ListTopicIds',
    'Paragraph\\ListSiteSections' => 'ListSiteSectionIds',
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
  ];

  public function __construct(
    protected string $module,
    protected string $source,
    protected string $template = __DIR__ . '/CivicthemeFieldAccessorTest.php.tpl',
  ) {}

  /**
   * Generates every file.
   *
   * @throws \RuntimeException
   *   When a field cannot be mapped, the test template cannot be read or a
   *   file cannot be written.
   */
  public function generate(): string {
    $template = is_readable($this->template) ? file_get_contents($this->template) : FALSE;

    if (!is_string($template)) {
      throw new \RuntimeException(sprintf('Cannot read the test template %s.', $this->template));
    }

    $fields = $this->readFields();
    $bundles = $this->readBundles($fields);
    $test_rows = [];
    $interfaces = 0;

    foreach ($fields as $field) {
      if (in_array($field['ns'] . '\\' . $field['name'], self::MANUAL, TRUE)) {
        continue;
      }

      [$interface, $trait] = $this->renderField($field);
      $this->write('/src/Entity/' . $field['ns'] . '/' . $field['name'] . 'FieldInterface.php', $interface);
      $this->write('/src/Entity/' . $field['ns'] . '/' . $field['name'] . 'FieldTrait.php', $trait);
      $interfaces++;
    }

    foreach ($bundles as $bundle) {
      $this->write('/src/Entity/' . $bundle['ns'] . '/' . $bundle['class'] . '.php', $this->renderBundle($bundle));

      foreach ($bundle['fields'] as $field) {
        $key = $field['ns'] . '\\' . $field['name'];
        if (!isset($test_rows[$key]) && !in_array($key, self::MANUAL, TRUE)) {
          $test_rows[$key] = ['class' => 'Drupal\\ct_entity\\Entity\\' . $bundle['ns'] . '\\' . $bundle['class']] + $field;
        }
      }

      if ($bundle['bundle'] === 'civictheme_page') {
        $this->write('/src/Entity/Node/AbstractPage.php', $this->renderAbstractPage($bundle));
      }
    }

    $this->write('/tests/src/Unit/CivicthemeFieldAccessorTest.php', $this->renderTest(array_values($test_rows), $template));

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
      [$ns, $core_class, $prefix, $word] = self::ENTITY_TYPES[$entity_type];
      $name = $this->camel(substr($field_name, strlen($prefix)));
      $method = self::METHOD_NAMES[$ns . '\\' . $name] ?? $name;

      foreach (['get', 'set'] as $verb) {
        if (method_exists($core_class, $verb . $method)) {
          throw new \RuntimeException(sprintf('%s::%s%s() exists. Add %s\\%s to METHOD_NAMES.', $core_class, $verb, $method, $ns, $name));
        }
      }

      $target_type = (string) ($storage['settings']['target_type'] ?? '');

      $fields[$entity_type . '.' . $field_name] = [
        'entity_type' => $entity_type,
        'field_name' => $field_name,
        'ns' => $ns,
        'name' => $name,
        'method' => $method,
        'word' => $word,
        'label' => (string) ($this->yaml($instances[0])['label'] ?? $name),
        'kind' => $this->kind((string) $storage['type'], (int) $storage['cardinality'], $target_type),
        'target' => self::TARGETS[$target_type] ?? NULL,
        'ids' => self::ID_GETTERS[$ns . '\\' . $name] ?? NULL,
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
        $bundle_fields = [];

        foreach ($this->files('field.field.' . $entity_type . '.' . $bundle . '.*.yml') as $instance) {
          $field_name = explode('.', basename($instance, '.yml'))[4];
          if (isset($fields[$entity_type . '.' . $field_name])) {
            $bundle_fields[] = $fields[$entity_type . '.' . $field_name];
          }
        }

        usort($bundle_fields, static fn(array $a, array $b): int => strcmp($a['name'], $b['name']));

        $bundles[] = [
          'bundle' => $bundle,
          'ns' => $ns,
          'class' => $this->camel((string) preg_replace('/^civictheme_/', '', $bundle)),
          'label' => (string) ($yaml['label'] ?? $yaml['name'] ?? $bundle),
          'type_word' => $type_word,
          'fields' => $bundle_fields,
        ];
      }
    }

    return $bundles;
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
      'entity_reference', 'entity_reference_revisions', 'file', 'image', 'webform' => $single ? 'entity' : 'entities',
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
   * Renders the interface and the trait of 1 field.
   *
   * @param array<string, mixed> $field
   *   The field description.
   *
   * @return array{string, string}
   *   The interface source and the trait source.
   */
  protected function renderField(array $field): array {
    $f = $field['field_name'];
    $m = $field['method'];
    $label = "'" . $field['label'] . "'";
    $type = $field['target'];
    $short = $type === NULL ? '' : substr($type, strrpos($type, '\\') + 1);
    $import = $type;

    // An upstream interface named like the local one is imported under an
    // alias.
    if ($short === $field['ns'] . 'Interface') {
      $short = 'Upstream' . $short;
      $import = $type . ' as ' . $short;
    }

    $uses = [];
    $i = [];
    $t = [];

    switch ($field['kind']) {
      case 'string':
        $i[] = $this->doc("Gets the $label value.", 'Gets the value.', [], 'string|null', 'The value, or NULL when the field is empty.') . "  public function get$m(): ?string;";
        $i[] = $this->doc("Sets the $label value.", 'Sets the value.', ['string|null $value' => 'The value, or NULL to empty the field.']) . "  public function set$m(?string \$value): static;";
        $t[] = $this->method("get$m(): ?string", "return \$this->getFieldString('$f');");
        $t[] = $this->method("set$m(?string \$value): static", "\$this->set('$f', \$value);\n\n    return \$this;");
        break;

      case 'text':
        $i[] = $this->doc("Gets the $label markup.", 'Gets the markup.', [], 'string|null', 'The unfiltered markup, or NULL when the field is empty.') . "  public function get$m(): ?string;";
        $i[] = $this->doc("Sets the $label markup.", 'Sets the markup.', [
          'string|null $value' => 'The markup, or NULL to empty the field.',
          'string|null $format' => 'The text format ID, or NULL for the fallback format.',
        ]) . "  public function set$m(?string \$value, ?string \$format = NULL): static;";
        $t[] = $this->method("get$m(): ?string", "return \$this->getFieldString('$f');");
        $t[] = $this->method("set$m(?string \$value, ?string \$format = NULL): static", "\$this->set('$f', \$value === NULL ? NULL : ['value' => \$value, 'format' => \$format]);\n\n    return \$this;");
        break;

      case 'strings':
        $i[] = $this->doc("Gets the $label values.", 'Gets the values.', [], 'string[]', 'The values, in field order.') . "  public function get$m(): array;";
        $i[] = $this->doc("Sets the $label values.", 'Sets the values.', ['string[] $values' => 'The values.']) . "  public function set$m(array \$values): static;";
        $t[] = $this->method("get$m(): array", "return \$this->getFieldStrings('$f');");
        $t[] = $this->method("set$m(array \$values): static", "\$this->set('$f', array_values(\$values));\n\n    return \$this;");
        break;

      case 'int':
        $i[] = $this->doc("Gets the $label value.", 'Gets the value.', [], 'int|null', 'The value, or NULL when the field is empty.') . "  public function get$m(): ?int;";
        $i[] = $this->doc("Sets the $label value.", 'Sets the value.', ['int|null $value' => 'The value, or NULL to empty the field.']) . "  public function set$m(?int \$value): static;";
        $t[] = $this->method("get$m(): ?int", "return \$this->getFieldInteger('$f');");
        $t[] = $this->method("set$m(?int \$value): static", "\$this->set('$f', \$value);\n\n    return \$this;");
        break;

      case 'bool':
        $i[] = $this->doc("Checks the $label setting.", 'Checks the setting.', [], 'bool', 'TRUE when the setting is on, FALSE when it is off or empty.') . "  public function get$m(): bool;";
        $i[] = $this->doc("Sets the $label setting.", 'Sets the setting.', ['bool $value' => 'TRUE to turn the setting on.']) . "  public function set$m(bool \$value): static;";
        $t[] = $this->method("get$m(): bool", "return \$this->getFieldBoolean('$f');");
        $t[] = $this->method("set$m(bool \$value): static", "\$this->set('$f', \$value);\n\n    return \$this;");
        break;

      case 'link':
        $uses[] = LinkItemInterface::class;
        $i[] = $this->doc("Gets the $label link.", 'Gets the link.', [], '\\Drupal\\link\\LinkItemInterface|null', 'The link item, or NULL when the field is empty.') . "  public function get$m(): ?LinkItemInterface;";
        $i[] = $this->doc("Sets the $label link.", 'Sets the link.', [
          'string $uri' => 'The link URI.',
          'string $title' => 'The link text.',
        ]) . "  public function set$m(string \$uri, string \$title = ''): static;";
        $t[] = $this->method("get$m(): ?LinkItemInterface", "return \$this->getFieldLinks('$f')[0] ?? NULL;");
        $t[] = $this->method("set$m(string \$uri, string \$title = ''): static", "\$this->set('$f', ['uri' => \$uri, 'title' => \$title]);\n\n    return \$this;");
        break;

      case 'links':
        $i[] = $this->doc("Gets the $label links.", 'Gets the links.', [], '\\Drupal\\link\\LinkItemInterface[]', 'The link items, in field order.') . "  public function get$m(): array;";
        $i[] = $this->doc("Sets the $label links.", 'Sets the links.', ['array<int, array{uri: string, title?: string}> $values' => 'The links, each with a URI and optional title.']) . "  public function set$m(array \$values): static;";
        $t[] = $this->method("get$m(): array", "return \$this->getFieldLinks('$f');");
        $t[] = $this->method("set$m(array \$values): static", "\$this->set('$f', array_values(\$values));\n\n    return \$this;");
        break;

      case 'date':
        $uses[] = DrupalDateTime::class;
        $i[] = $this->doc("Gets the $label date.", 'Gets the date.', [], '\\Drupal\\Core\\Datetime\\DrupalDateTime|null', 'The date, or NULL when the field is empty.') . "  public function get$m(): ?DrupalDateTime;";
        $i[] = $this->doc("Sets the $label date.", 'Sets the date.', ['string|null $value' => 'The date in the storage format of the field, or NULL to empty the field.']) . "  public function set$m(?string \$value): static;";
        $t[] = $this->method("get$m(): ?DrupalDateTime", "return \$this->getFieldDate('$f');");
        $t[] = $this->method("set$m(?string \$value): static", "\$this->set('$f', \$value);\n\n    return \$this;");
        break;

      case 'daterange':
        $uses[] = DateRangeItem::class;
        $i[] = $this->doc("Gets the $label date range.", 'Gets the date range.', [], '\\Drupal\\datetime_range\\Plugin\\Field\\FieldType\\DateRangeItem|null', 'The item carrying the start and end dates, or NULL when the field is empty.') . "  public function get$m(): ?DateRangeItem;";
        $i[] = $this->doc("Sets the $label date range.", 'Sets the date range.', [
          'string|null $start' => 'The start in the storage format of the field, or NULL to empty the field.',
          'string|null $end' => 'The end in the storage format of the field, required with a start.',
        ], throws: 'When a start is given without an end.') . "  public function set$m(?string \$start, ?string \$end = NULL): static;";
        $t[] = $this->method("get$m(): ?DateRangeItem", "\$item = \$this->getFieldItems('$f')?->first();\n\n    return \$item instanceof DateRangeItem && !\$item->isEmpty() ? \$item : NULL;");
        $t[] = $this->method("set$m(?string \$start, ?string \$end = NULL): static", "if (\$start !== NULL && \$end === NULL) {\n      throw new \\InvalidArgumentException('A date range needs an end.');\n    }\n\n    \$this->set('$f', \$start === NULL ? NULL : ['value' => \$start, 'end_value' => \$end]);\n\n    return \$this;");
        break;

      case 'entity':
        $uses[] = $import;
        $i[] = $this->doc("Gets the entity $label references.", 'Gets the referenced entity.', [], "\\$type|null", 'The entity, or NULL when the field is empty or the entity is gone.') . "  public function get$m(): ?$short;";
        $i[] = $this->doc("Sets the entity $label references.", 'Sets the referenced entity.', ["\\$type|null \$value" => 'The entity, or NULL to empty the field.']) . "  public function set$m(?$short \$value): static;";
        $t[] = $this->method("get$m(): ?$short", "\$entity = \$this->getFieldReferencedEntity('$f');\n\n    return \$entity instanceof $short ? \$entity : NULL;");
        $t[] = $this->method("set$m(?$short \$value): static", "\$this->set('$f', \$value);\n\n    return \$this;");
        break;

      case 'entities':
        $uses[] = $import;
        $i[] = $this->doc("Gets the entities $label references.", 'Gets the referenced entities.', [], "\\{$type}[]", 'The entities, keyed by field delta.') . "  public function get$m(): array;";
        if ($field['ids'] !== NULL) {
          $i[] = $this->doc("Gets the IDs of the entities $label references.", 'Gets the IDs of the referenced entities.', [], 'int[]', 'The target IDs, in field order, without loading the entities.') . "  public function get{$field['ids']}(): array;";
        }
        $i[] = $this->doc("Sets the entities $label references.", 'Sets the referenced entities.', ["\\{$type}[] \$values" => 'The entities.']) . "  public function set$m(array \$values): static;";
        $t[] = $this->method("get$m(): array", "return array_filter(\$this->getFieldReferencedEntities('$f'), static fn(mixed \$entity): bool => \$entity instanceof $short);");
        if ($field['ids'] !== NULL) {
          $t[] = $this->method("get{$field['ids']}(): array", "return \$this->getFieldTargetIds('$f');");
        }
        $t[] = $this->method("set$m(array \$values): static", "\$this->set('$f', array_values(\$values));\n\n    return \$this;");
        break;
    }

    sort($uses);
    $header = "<?php\n\ndeclare(strict_types=1);\n\nnamespace Drupal\\ct_entity\\Entity\\{$field['ns']};\n\n";
    $use_block = $uses === [] ? '' : implode("\n", array_map(static fn(string $use): string => "use $use;", $uses)) . "\n\n";
    $interface_uses = $field['kind'] === 'entities' ? '' : $use_block;

    $interface = $header . $interface_uses . "/**\n * Defines a {$field['word']} with '$f'.\n */\ninterface {$field['name']}FieldInterface {\n\n" . implode("\n\n", $i) . "\n\n}\n";
    $trait = $header . $use_block . "/**\n * Provides the {@see {$field['name']}FieldInterface} methods.\n */\ntrait {$field['name']}FieldTrait {\n\n" . implode("\n\n", $t) . "\n\n}\n";

    return [$interface, $trait];
  }

  /**
   * Renders a CivicTheme bundle class.
   *
   * @param array<string, mixed> $bundle
   *   The bundle description.
   */
  protected function renderBundle(array $bundle): string {
    $is_page = $bundle['bundle'] === 'civictheme_page';
    $names = $is_page ? [] : array_column($bundle['fields'], 'name');
    $constant = "  /**\n   * {@inheritdoc}\n   */\n  public const string BUNDLE = '{$bundle['bundle']}';\n";

    return "<?php\n\ndeclare(strict_types=1);\n\nnamespace Drupal\\ct_entity\\Entity\\{$bundle['ns']};\n\n"
      . "/**\n * Bundle class for the '{$bundle['label']}' {$bundle['type_word']}.\n */\n"
      . $this->classHead('class ' . $bundle['class'] . ' extends ' . ($is_page ? 'AbstractPage' : 'Abstract' . $bundle['ns']), $names)
      . $this->classBody($names, $constant);
  }

  /**
   * Renders the base class of the page and its clones.
   *
   * @param array<string, mixed> $page
   *   The page bundle description.
   */
  protected function renderAbstractPage(array $page): string {
    $names = array_column($page['fields'], 'name');

    return "<?php\n\ndeclare(strict_types=1);\n\nnamespace Drupal\\ct_entity\\Entity\\Node;\n\n"
      . "/**\n * Base class for the CivicTheme page and content types cloned from it.\n *\n"
      . " * A clone of 'civictheme_page' carries the same fields, so it extends this\n * class rather than Page.\n */\n"
      . $this->classHead('abstract class AbstractPage extends AbstractNode', $names)
      . $this->classBody($names, '');
  }

  /**
   * Renders a class declaration with its interfaces.
   *
   * @param string $head
   *   The declaration up to the class it extends.
   * @param string[] $names
   *   Short names of the field interfaces.
   */
  protected function classHead(string $head, array $names): string {
    $interfaces = array_map(static fn(string $name): string => $name . 'FieldInterface', $names);

    if ($interfaces === []) {
      return "$head {\n\n";
    }

    $line = $head . ' implements ' . implode(', ', $interfaces) . ' {';

    return strlen($line) <= 160 ? "$line\n\n" : "$head implements\n  " . implode(",\n  ", $interfaces) . " {\n\n";
  }

  /**
   * Renders the trait uses and the rest of a class body.
   *
   * @param string[] $names
   *   Short names of the field traits.
   * @param string $rest
   *   The members after the trait uses.
   */
  protected function classBody(array $names, string $rest): string {
    $uses = implode('', array_map(static fn(string $name): string => "  use {$name}FieldTrait;\n", $names));
    $parts = array_filter([$uses, $rest], static fn(string $part): bool => $part !== '');

    return $parts === [] ? "}\n" : implode("\n", $parts) . "\n}\n";
  }

  /**
   * Renders the generated accessor test.
   *
   * @param list<array<string, mixed>> $rows
   *   The field descriptions, 1 per field interface, each with its class.
   * @param string $template
   *   The test template.
   */
  protected function renderTest(array $rows, string $template): string {
    $names = ['value', 'link', 'date', 'daterange', 'daterange_setter', 'entity', 'entity_setter'];
    $providers = array_fill_keys([...$names, 'entities', 'entities_setter', 'setter'], []);
    $imports = [];

    foreach ($rows as $row) {
      $class = substr($row['class'], strrpos($row['class'], '\\') + 1);
      $alias = $row['ns'] . $class;
      $imports[$row['class']] = $row['class'] . ' as ' . $alias;
      $key = var_export($row['entity_type'] . '.' . $row['field_name'], TRUE);
      $f = var_export($row['field_name'], TRUE);
      [$reader, $sample, $args, $expected] = self::SAMPLES[$row['kind']];
      $base = "    yield $key => [$alias::class, 'get{$row['method']}'";

      if (in_array($row['kind'], ['entity', 'entities'], TRUE)) {
        $target = substr($row['target'], strrpos($row['target'], '\\') + 1);
        $imports[$row['target']] = $row['target'];
        $providers[$row['kind']][] = "$base, $f, $target::class];";
        $providers[$row['kind'] . '_setter'][] = "    yield $key => [$alias::class, 'set{$row['method']}', $f, $target::class];";
      }
      elseif (in_array($row['kind'], ['link', 'date', 'daterange'], TRUE)) {
        $providers[$row['kind']][] = "$base, $f];";
      }
      else {
        $providers['value'][] = "$base, '$reader', $f, $sample];";
      }

      if ($row['ids'] !== NULL) {
        $providers['value'][] = '    yield ' . var_export($row['entity_type'] . '.' . $row['field_name'] . ' IDs', TRUE) . " => [$alias::class, 'get{$row['ids']}', 'getFieldTargetIds', $f, [1, 2]];";
      }

      $providers['setter'][] = "    yield $key => [$alias::class, 'set{$row['method']}', $args, $f, $expected];";

      if ($row['kind'] === 'daterange') {
        $providers['setter'][] = '    yield ' . var_export($row['entity_type'] . '.' . $row['field_name'] . ' cleared', TRUE) . " => [$alias::class, 'set{$row['method']}', [NULL], $f, NULL];";
        $providers['daterange_setter'][] = "    yield $key => [$alias::class, 'set{$row['method']}'];";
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
