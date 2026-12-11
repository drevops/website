<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Promo card' paragraph type.
 */
class PromoCard extends AbstractParagraph implements
  ImageFieldInterface,
  LinkFieldInterface,
  SubtitleFieldInterface,
  SummaryFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  TopicsFieldInterface {

  use ImageFieldTrait;
  use LinkFieldTrait;
  use SubtitleFieldTrait;
  use SummaryFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use TopicsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_promo_card';

}
