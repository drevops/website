<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Accordion' paragraph type.
 */
class Accordion extends AbstractParagraph implements
  BackgroundFieldInterface,
  ExpandFieldInterface,
  PanelsFieldInterface,
  ThemeFieldInterface,
  VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ExpandFieldTrait;
  use PanelsFieldTrait;
  use ThemeFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_accordion';

}
