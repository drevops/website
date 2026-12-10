<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Attachment' paragraph type.
 */
class Attachment extends AbstractParagraph implements ContentFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_attachment';

}
