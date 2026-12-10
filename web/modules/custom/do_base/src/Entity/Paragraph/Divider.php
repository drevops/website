<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Bundle class for the 'Divider' paragraph type.
 */
class Divider extends AbstractParagraph implements AlignmentFieldInterface, ImageFieldInterface, SizeFieldInterface {

  use AlignmentFieldTrait;
  use ImageFieldTrait;
  use SizeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'divider';

}
