<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Message' paragraph type.
 */
class Message extends AbstractParagraph implements
  BackgroundFieldInterface,
  ContentFieldInterface,
  MessageTypeFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ContentFieldTrait;
  use MessageTypeFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_message';

}
