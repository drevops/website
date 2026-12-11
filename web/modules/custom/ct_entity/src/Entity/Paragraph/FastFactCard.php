<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\LinkFieldInterface;
use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\ct_entity\Entity\ThemeFieldInterface;

/**
 * Bundle class for the 'Fast fact card' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class FastFactCard extends AbstractParagraph implements
  IconFieldInterface,
  LinkFieldInterface,
  SummaryFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface {

  use IconFieldTrait;
  use LinkFieldTrait;
  use SummaryFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_fast_fact_card';

}
