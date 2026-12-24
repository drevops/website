<?php

declare(strict_types=1);

namespace Drupal\do_analytics\Hook;

use Drupal\block\BlockInterface;
use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\ct_entity\Entity\Paragraph\ContentFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ReferenceFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldInterface;
use Drupal\do_analytics\AnalyticsAttributes;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\webform\WebformInterface;

/**
 * Renders the Axel attributes that report clicks inside components.
 */
final class PreprocessHook {

  /**
   * View mode of a node rendered as its own page.
   */
  private const string FULL_VIEW_MODE = 'full';

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Implements hook_preprocess_paragraph().
   */
  #[Hook('preprocess_paragraph')]
  public function paragraph(array &$variables): void {
    $paragraph = $variables['paragraph'] ?? NULL;

    if (!$paragraph instanceof ParagraphInterface) {
      return;
    }

    AnalyticsAttributes::merge($variables, AnalyticsAttributes::component($paragraph->bundle(), $this->entityId($paragraph), $this->paragraphTitle($paragraph, $variables)));
  }

  /**
   * Finds the title a paragraph is displayed under.
   *
   * A reference paragraph has no title of its own and displays the title of
   * the content it references. A paragraph whose title field is empty displays
   * the first heading of its rich text instead.
   *
   * @param \Drupal\paragraphs\ParagraphInterface $paragraph
   *   The paragraph.
   * @param array $variables
   *   The template variables, which receive the cacheability of the title.
   *
   * @return string
   *   The title, or an empty string when the paragraph has none.
   */
  protected function paragraphTitle(ParagraphInterface $paragraph, array &$variables): string {
    $title = $paragraph instanceof TitleFieldInterface ? (string) $paragraph->getTitle() : '';

    if ($title !== '') {
      return $title;
    }

    if ($paragraph instanceof ReferenceFieldInterface) {
      return $this->referenceTitle($paragraph->getReference(), $variables);
    }

    return $paragraph instanceof TitleFieldInterface ? $this->contentHeading($paragraph) : '';
  }

  /**
   * Returns the title of referenced content the visitor may view.
   *
   * @return string
   *   The title, or an empty string when there is no content to name.
   */
  protected function referenceTitle(?EntityInterface $reference, array &$variables): string {
    if (!$reference instanceof EntityInterface) {
      return '';
    }

    $access = $reference->access('view', NULL, TRUE);

    CacheableMetadata::createFromRenderArray($variables)
      ->addCacheableDependency($reference)
      ->addCacheableDependency($access)
      ->applyTo($variables);

    return $access->isAllowed() ? (string) $reference->label() : '';
  }

  /**
   * Finds the first heading in a paragraph's rich text.
   *
   * @return string
   *   The heading text, or an empty string when the rich text has none.
   */
  protected function contentHeading(ParagraphInterface $paragraph): string {
    $content = $paragraph instanceof ContentFieldInterface ? (string) $paragraph->getContent() : '';

    if ($content === '') {
      return '';
    }

    $headings = new \DOMXPath(Html::load($content))->query('(//h2|//h3|//h4|//h5|//h6)[1]');
    $heading = $headings === FALSE ? NULL : $headings->item(0);

    return $heading instanceof \DOMNode ? $heading->textContent : '';
  }

  /**
   * Implements hook_preprocess_node().
   */
  #[Hook('preprocess_node')]
  public function node(array &$variables): void {
    $node = $variables['node'] ?? NULL;
    $view_mode = $variables['view_mode'] ?? self::FULL_VIEW_MODE;

    // The page context already describes a node rendered as the page.
    if (!$node instanceof NodeInterface || $view_mode === self::FULL_VIEW_MODE || !empty($variables['page'])) {
      return;
    }

    AnalyticsAttributes::merge($variables, AnalyticsAttributes::component((string) $view_mode, $this->entityId($node), (string) $node->label()));
  }

  /**
   * Implements hook_preprocess_block().
   */
  #[Hook('preprocess_block')]
  public function block(array &$variables): void {
    $id = $variables['elements']['#id'] ?? NULL;

    // Blocks placed outside the block layout, such as by Layout Builder, have
    // no config entity to name them.
    if (!is_string($id) || $id === '') {
      return;
    }

    $block = $this->entityTypeManager->getStorage('block')->load($id);
    $region = $block instanceof BlockInterface ? $block->getRegion() : NULL;

    AnalyticsAttributes::merge($variables, AnalyticsAttributes::block($id, $region));
  }

  /**
   * Implements hook_preprocess_HOOK() for 'webform_confirmation'.
   */
  #[Hook('preprocess_webform_confirmation')]
  public function webformConfirmation(array &$variables): void {
    $webform = $variables['webform'] ?? NULL;

    if (!$webform instanceof WebformInterface) {
      return;
    }

    AnalyticsAttributes::merge($variables, [AnalyticsAttributes::FORM_SUBMITTED => FormAlterHook::webformName((string) $webform->id())]);
  }

  /**
   * Identifies an entity as '<entity type>:<id>'.
   *
   * @return string|null
   *   The identifier, or NULL for an entity that has not been saved.
   */
  protected function entityId(EntityInterface $entity): ?string {
    $id = $entity->id();

    return $id === NULL ? NULL : $entity->getEntityTypeId() . ':' . $id;
  }

}
