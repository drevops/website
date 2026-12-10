<?php

declare(strict_types=1);

namespace Drupal\do_feed;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\do_entity\Entity\Paragraph\FeedListInterface;

/**
 * Constructs feed URLs from automated list field values.
 */
final readonly class FeedUrlBuilder implements FeedUrlBuilderInterface {

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function buildInternalPath(FeedListInterface $paragraph): string {
    $content_type = $paragraph->getListContentType() ?? 'all';
    $topics = $this->joinIds($paragraph->getListTopicIds());
    $sections = $this->joinIds($paragraph->getListSiteSectionIds());

    return sprintf('%s/%s/%s/%s', $this->getPrefix(), $content_type, $topics, $sections);
  }

  /**
   * {@inheritdoc}
   */
  public function buildAliasPath(FeedListInterface $paragraph): string {
    return sprintf('/%s/%s', $this->getPrefix(), $paragraph->getFeedSlug());
  }

  /**
   * Gets the configured path prefix.
   */
  public function getPrefix(): string {
    return $this->configFactory->get('do_feed.settings')->get('path_prefix') ?? 'feed';
  }

  /**
   * Joins term IDs into a views contextual filter argument.
   *
   * @param int[] $ids
   *   The term IDs.
   *
   * @return string
   *   The IDs joined with '+', or 'all' when there are none.
   */
  protected function joinIds(array $ids): string {
    return $ids === [] ? 'all' : implode('+', $ids);
  }

}
