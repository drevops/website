<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;
use Drupal\ct_entity\Entity\Paragraph\ContentFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ContentFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\ListItemsFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ListItemsFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldTrait;

/**
 * Bundle class for the 'Steps' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class Steps extends AbstractParagraph implements ContentFieldInterface, ListItemsFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use ListItemsFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'steps';

}
