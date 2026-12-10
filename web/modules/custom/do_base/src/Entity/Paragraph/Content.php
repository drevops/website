<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Bundle class for the 'Content' paragraph type.
 */
class Content extends AbstractParagraph implements ContentFieldInterface {

  use ContentFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_content';

}
