<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;
use Drupal\paragraphs\ParagraphInterface as UpstreamParagraphInterface;

/**
 * Bundle class for the 'Accordion' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class Accordion extends AbstractParagraph implements BackgroundFieldInterface, ExpandFieldInterface, ThemeFieldInterface, VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ExpandFieldTrait;
  use ThemeFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_accordion';

  /**
   * Gets the entities 'Panels' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  #[ReadsField('field_c_p_panels')]
  public function getPanels(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_panels'), static fn(mixed $entity): bool => $entity instanceof UpstreamParagraphInterface);
  }

  /**
   * Sets the entities 'Panels' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  #[ReadsField('field_c_p_panels')]
  public function setPanels(array $values): static {
    $this->set('field_c_p_panels', array_values($values));

    return $this;
  }

}
