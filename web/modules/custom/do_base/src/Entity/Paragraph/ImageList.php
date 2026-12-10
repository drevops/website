<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Bundle class for the 'Image list' paragraph type.
 */
class ImageList extends AbstractParagraph implements ContentFieldInterface, ImageFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use ImageFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'image_list';

}
