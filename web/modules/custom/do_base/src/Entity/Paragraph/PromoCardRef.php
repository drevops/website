<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Bundle class for the 'Promo reference card' paragraph type.
 */
class PromoCardRef extends AbstractParagraph implements ReferenceFieldInterface {

  use ReferenceFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_promo_card_ref';

}
