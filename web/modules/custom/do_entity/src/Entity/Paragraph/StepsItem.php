<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;
use Drupal\ct_entity\Entity\Paragraph\SummaryFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldTrait;
use Drupal\ct_entity\Entity\SummaryFieldInterface;

/**
 * Bundle class for the 'Step' paragraphs type.
 *
 * @generated bundle_class_generator
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class StepsItem extends AbstractParagraph implements SummaryFieldInterface, TitleFieldInterface {

  use SummaryFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'steps_item';

  /**
   * Gets the 'You receive' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_p_receive')]
  public function getReceive(): ?string {
    return $this->getFieldString('field_p_receive');
  }

  /**
   * Sets the 'You receive' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_p_receive')]
  public function setReceive(?string $value): static {
    $this->set('field_p_receive', $value);

    return $this;
  }

}
