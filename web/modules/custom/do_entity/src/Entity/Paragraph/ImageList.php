<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;
use Drupal\ct_entity\Entity\Paragraph\ContentFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ContentFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\ImageFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ImageFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldTrait;

/**
 * Bundle class for the 'Image list' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class ImageList extends AbstractParagraph implements ContentFieldInterface, ImageFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use ImageFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'image_list';

}
