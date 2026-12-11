<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Bundle class for the 'Search' block type.
 */
class Search extends AbstractBlockContent implements LinkFieldInterface, LinkInMobileMenuFieldInterface {

  use LinkFieldTrait;
  use LinkInMobileMenuFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_search';

}
