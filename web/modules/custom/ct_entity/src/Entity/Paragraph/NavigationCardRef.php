<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\ThemeFieldInterface;

/**
 * Bundle class for the 'Navigation reference card' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class NavigationCardRef extends AbstractParagraph implements ReferenceFieldInterface, ThemeFieldInterface {

  use ReferenceFieldTrait;
  use ThemeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_navigation_card_ref';

}
