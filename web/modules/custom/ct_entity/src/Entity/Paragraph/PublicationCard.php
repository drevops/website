<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Publication card' paragraph type.
 */
class PublicationCard extends AbstractParagraph implements
  DocumentFieldInterface,
  ImageFieldInterface,
  SummaryFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface {

  use DocumentFieldTrait;
  use ImageFieldTrait;
  use SummaryFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_publication_card';

}
