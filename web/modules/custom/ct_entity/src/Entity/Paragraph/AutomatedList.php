<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Automated list' paragraph type.
 */
class AutomatedList extends AbstractParagraph implements ContentFieldInterface, ListContentTypeFieldInterface, ListSiteSectionsFieldInterface, ListTopicsFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use ListContentTypeFieldTrait;
  use ListSiteSectionsFieldTrait;
  use ListTopicsFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_automated_list';

}
