<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Service card' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class ServiceCard extends AbstractParagraph implements TitleFieldInterface {

  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_service_card';

}
