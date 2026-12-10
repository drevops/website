<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Bundle class for the 'Manual list' paragraph type.
 */
class ManualList extends AbstractParagraph implements ContentFieldInterface, ListItemsFieldInterface, ListLayoutFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use ListItemsFieldTrait;
  use ListLayoutFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_manual_list';

}
