<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Map' paragraph type.
 */
class Map extends AbstractParagraph implements
  AddressFieldInterface,
  BackgroundFieldInterface,
  EmbedUrlFieldInterface,
  ThemeFieldInterface,
  VerticalSpacingFieldInterface,
  ViewLinkFieldInterface {

  use AddressFieldTrait;
  use BackgroundFieldTrait;
  use EmbedUrlFieldTrait;
  use ThemeFieldTrait;
  use VerticalSpacingFieldTrait;
  use ViewLinkFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_map';

}
