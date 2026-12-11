<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;
use Drupal\ct_entity\Entity\Paragraph\ImageFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ImageFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\ThemeFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ThemeFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\VerticalSpacingFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\VerticalSpacingFieldTrait;

/**
 * Bundle class for the 'Divider' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class Divider extends AbstractParagraph implements
  AlignmentFieldInterface,
  ImageFieldInterface,
  SizeFieldInterface,
  ThemeFieldInterface,
  VerticalSpacingFieldInterface {

  use AlignmentFieldTrait;
  use ImageFieldTrait;
  use SizeFieldTrait;
  use ThemeFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'divider';

}
