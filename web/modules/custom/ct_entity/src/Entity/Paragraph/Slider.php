<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;
use Drupal\paragraphs\ParagraphInterface as UpstreamParagraphInterface;

/**
 * Bundle class for the 'Slider' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class Slider extends AbstractParagraph implements BackgroundFieldInterface, ThemeFieldInterface, TitleFieldInterface, VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_slider';

  /**
   * Gets the entities 'Slides' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  #[ReadsField('field_c_p_slides')]
  public function getSlides(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_slides'), static fn(mixed $entity): bool => $entity instanceof UpstreamParagraphInterface);
  }

  /**
   * Sets the entities 'Slides' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  #[ReadsField('field_c_p_slides')]
  public function setSlides(array $values): static {
    $this->set('field_c_p_slides', array_values($values));

    return $this;
  }

}
