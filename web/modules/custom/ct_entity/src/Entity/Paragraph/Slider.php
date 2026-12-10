<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Slider' paragraph type.
 */
class Slider extends AbstractParagraph implements TitleFieldInterface {

  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_slider';

}
