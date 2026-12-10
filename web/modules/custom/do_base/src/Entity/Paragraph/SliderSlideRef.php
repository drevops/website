<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Slider reference slide' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class SliderSlideRef extends AbstractParagraph implements ReferenceFieldInterface {

  use ReferenceFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_slider_slide_ref';

}
