<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;

/**
 * Bundle class for the 'Callout' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class Callout extends AbstractParagraph implements
  ContentFieldInterface,
  LinksFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  VerticalSpacingFieldInterface {

  use ContentFieldTrait;
  use LinksFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_callout';

}
