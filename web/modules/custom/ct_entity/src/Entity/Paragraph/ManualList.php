<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Manual list' paragraph type.
 */
class ManualList extends AbstractParagraph implements ContentFieldInterface, ListItemsFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use ListItemsFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_manual_list';

}
