<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Webform' paragraph type.
 */
class Webform extends AbstractParagraph implements BackgroundFieldInterface, ThemeFieldInterface, VerticalSpacingFieldInterface, WebformFieldInterface {

  use BackgroundFieldTrait;
  use ThemeFieldTrait;
  use VerticalSpacingFieldTrait;
  use WebformFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_webform';

}
