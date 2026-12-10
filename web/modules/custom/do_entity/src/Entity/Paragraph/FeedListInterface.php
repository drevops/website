<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\Paragraph\ListContentTypeFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ListSiteSectionsFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ListTopicsFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ParagraphInterface;

/**
 * Defines a list paragraph that can be published as a feed.
 *
 * Combines the list filters a feed reproduces with the slug, title and
 * description the feed is published under.
 */
interface FeedListInterface extends
  ParagraphInterface,
  ListContentTypeFieldInterface,
  ListTopicsFieldInterface,
  ListSiteSectionsFieldInterface,
  FeedSlugFieldInterface,
  FeedTitleFieldInterface,
  FeedDescriptionFieldInterface {

}
