<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

use Drupal\do_base\Entity\BundleGuardTrait;
use Drupal\do_base\Entity\FieldTrait;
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
