<?php

declare(strict_types=1);

namespace Drupal\do_feed;

use Drupal\do_entity\Entity\Paragraph\AutomatedList;

/**
 * Constructs feed URLs from automated list field values.
 */
interface FeedUrlBuilderInterface {

  /**
   * Builds the internal feed path from the list's filters.
   *
   * @return string
   *   Internal path like "feed/civictheme_page/1+2/all".
   */
  public function buildInternalPath(AutomatedList $paragraph): string;

  /**
   * Builds the alias path from the list's feed slug.
   *
   * @return string
   *   Alias path like "/feed/blog".
   */
  public function buildAliasPath(AutomatedList $paragraph): string;

  /**
   * Gets the configured path prefix.
   */
  public function getPrefix(): string;

}
