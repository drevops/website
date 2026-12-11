<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;

/**
 * Bundle class for the 'Message' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class Message extends AbstractParagraph implements
  BackgroundFieldInterface,
  ContentFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ContentFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_message';

  /**
   * Gets the 'Type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_message_type')]
  public function getMessageType(): ?string {
    return $this->getFieldString('field_c_p_message_type');
  }

  /**
   * Sets the 'Type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_message_type')]
  public function setMessageType(?string $value): static {
    $this->set('field_c_p_message_type', $value);

    return $this;
  }

}
