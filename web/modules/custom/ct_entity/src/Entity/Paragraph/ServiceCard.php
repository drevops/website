<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\ThemeFieldInterface;

/**
 * Bundle class for the 'Service card' paragraphs type.
 *
 * @generated bundle_class_generator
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
