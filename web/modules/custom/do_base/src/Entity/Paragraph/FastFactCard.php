<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Bundle class for the 'Fast fact card' paragraph type.
 */
class FastFactCard extends AbstractParagraph implements SummaryFieldInterface, TitleFieldInterface {

  use SummaryFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_fast_fact_card';

}
