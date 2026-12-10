<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Bundle class for the 'Navigation reference card' paragraph type.
 */
class NavigationCardRef extends AbstractParagraph implements ReferenceFieldInterface {

  use ReferenceFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_navigation_card_ref';

}
