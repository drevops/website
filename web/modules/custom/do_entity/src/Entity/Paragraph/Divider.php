<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;
use Drupal\ct_entity\Entity\Paragraph\ImageFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ImageFieldTrait;

/**
 * Bundle class for the 'Divider' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class Divider extends AbstractParagraph implements AlignmentFieldInterface, ImageFieldInterface, SizeFieldInterface {

  use AlignmentFieldTrait;
  use ImageFieldTrait;
  use SizeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'divider';

}
