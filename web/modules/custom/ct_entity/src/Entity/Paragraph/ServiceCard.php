<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Service card' paragraph type.
 */
class ServiceCard extends AbstractParagraph implements LinksFieldInterface, ThemeFieldInterface, TitleFieldInterface {

  use LinksFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_service_card';

}
