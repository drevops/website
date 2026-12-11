<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Slider reference slide' paragraph type.
 */
class SliderSlideRef extends AbstractParagraph implements ImagePositionFieldInterface, LinkTextFieldInterface, ReferenceFieldInterface, ThemeFieldInterface {

  use ImagePositionFieldTrait;
  use LinkTextFieldTrait;
  use ReferenceFieldTrait;
  use ThemeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_slider_slide_ref';

}
