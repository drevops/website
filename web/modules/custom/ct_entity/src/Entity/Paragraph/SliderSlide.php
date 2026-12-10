<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Slider slide' paragraph type.
 */
class SliderSlide extends AbstractParagraph implements ContentFieldInterface, ImageFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use ImageFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_slider_slide';

}
