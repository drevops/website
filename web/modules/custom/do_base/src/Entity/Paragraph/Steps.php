<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Bundle class for the 'Steps' paragraph type.
 */
class Steps extends AbstractParagraph implements ContentFieldInterface, ListItemsFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use ListItemsFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'steps';

}
