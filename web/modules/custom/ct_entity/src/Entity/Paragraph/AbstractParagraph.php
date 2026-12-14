<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\BundleGuardTrait;
use Drupal\ct_entity\Entity\FieldTrait;
use Drupal\paragraphs\Entity\Paragraph;

/**
 * Base class for paragraph bundle classes.
 */
abstract class AbstractParagraph extends Paragraph implements ParagraphInterface {

  use BundleGuardTrait;
  use FieldTrait;

  /**
   * The machine name of the bundle the class represents.
   */
  public const ?string BUNDLE = NULL;

}
