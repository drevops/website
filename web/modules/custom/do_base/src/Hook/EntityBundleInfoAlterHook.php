<?php

declare(strict_types=1);

namespace Drupal\do_base\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\do_base\Entity\BlockContent\Banner;
use Drupal\do_base\Entity\BlockContent\Basic;
use Drupal\do_base\Entity\BlockContent\ComponentBlock;
use Drupal\do_base\Entity\BlockContent\MobileNavigation;
use Drupal\do_base\Entity\BlockContent\Search;
use Drupal\do_base\Entity\BlockContent\SocialLinks;
use Drupal\do_base\Entity\Media\Audio;
use Drupal\do_base\Entity\Media\Document;
use Drupal\do_base\Entity\Media\Icon;
use Drupal\do_base\Entity\Media\Image;
use Drupal\do_base\Entity\Media\RemoteVideo;
use Drupal\do_base\Entity\Media\Video;
use Drupal\do_base\Entity\Node\Alert;
use Drupal\do_base\Entity\Node\Blog;
use Drupal\do_base\Entity\Node\Event;
use Drupal\do_base\Entity\Node\Page;
use Drupal\do_base\Entity\Node\Project;
use Drupal\do_base\Entity\Paragraph\Accordion;
use Drupal\do_base\Entity\Paragraph\AccordionPanel;
use Drupal\do_base\Entity\Paragraph\Attachment;
use Drupal\do_base\Entity\Paragraph\AutomatedList;
use Drupal\do_base\Entity\Paragraph\Callout;
use Drupal\do_base\Entity\Paragraph\Campaign;
use Drupal\do_base\Entity\Paragraph\Content;
use Drupal\do_base\Entity\Paragraph\Divider;
use Drupal\do_base\Entity\Paragraph\EventCard;
use Drupal\do_base\Entity\Paragraph\EventCardRef;
use Drupal\do_base\Entity\Paragraph\FastFactCard;
use Drupal\do_base\Entity\Paragraph\FromLibrary;
use Drupal\do_base\Entity\Paragraph\Iframe;
use Drupal\do_base\Entity\Paragraph\ImageList;
use Drupal\do_base\Entity\Paragraph\ManualList;
use Drupal\do_base\Entity\Paragraph\Map;
use Drupal\do_base\Entity\Paragraph\Message;
use Drupal\do_base\Entity\Paragraph\NavigationCard;
use Drupal\do_base\Entity\Paragraph\NavigationCardRef;
use Drupal\do_base\Entity\Paragraph\NextStep;
use Drupal\do_base\Entity\Paragraph\Promo;
use Drupal\do_base\Entity\Paragraph\PromoCard;
use Drupal\do_base\Entity\Paragraph\PromoCardRef;
use Drupal\do_base\Entity\Paragraph\PublicationCard;
use Drupal\do_base\Entity\Paragraph\ServiceCard;
use Drupal\do_base\Entity\Paragraph\Slider;
use Drupal\do_base\Entity\Paragraph\SliderSlide;
use Drupal\do_base\Entity\Paragraph\SliderSlideRef;
use Drupal\do_base\Entity\Paragraph\Snippet;
use Drupal\do_base\Entity\Paragraph\SnippetRef;
use Drupal\do_base\Entity\Paragraph\SocialIcon;
use Drupal\do_base\Entity\Paragraph\Steps;
use Drupal\do_base\Entity\Paragraph\StepsItem;
use Drupal\do_base\Entity\Paragraph\SubjectCard;
use Drupal\do_base\Entity\Paragraph\SubjectCardRef;
use Drupal\do_base\Entity\Paragraph\Webform;

/**
 * Assigns the do_base bundle classes to their bundles.
 */
final class EntityBundleInfoAlterHook {

  /**
   * Bundle classes, keyed by entity type ID.
   */
  public const array CLASSES = [
    'block_content' => [
      Banner::class,
      Basic::class,
      ComponentBlock::class,
      MobileNavigation::class,
      Search::class,
      SocialLinks::class,
    ],
    'media' => [
      Audio::class,
      Document::class,
      Icon::class,
      Image::class,
      RemoteVideo::class,
      Video::class,
    ],
    'node' => [
      Alert::class,
      Blog::class,
      Event::class,
      Page::class,
      Project::class,
    ],
    'paragraph' => [
      Accordion::class,
      AccordionPanel::class,
      Attachment::class,
      AutomatedList::class,
      Callout::class,
      Campaign::class,
      Content::class,
      Divider::class,
      EventCard::class,
      EventCardRef::class,
      FastFactCard::class,
      FromLibrary::class,
      Iframe::class,
      ImageList::class,
      ManualList::class,
      Map::class,
      Message::class,
      NavigationCard::class,
      NavigationCardRef::class,
      NextStep::class,
      Promo::class,
      PromoCard::class,
      PromoCardRef::class,
      PublicationCard::class,
      ServiceCard::class,
      Slider::class,
      SliderSlide::class,
      SliderSlideRef::class,
      Snippet::class,
      SnippetRef::class,
      SocialIcon::class,
      Steps::class,
      StepsItem::class,
      SubjectCard::class,
      SubjectCardRef::class,
      Webform::class,
    ],
  ];

  /**
   * Implements hook_entity_bundle_info_alter().
   */
  #[Hook('entity_bundle_info_alter')]
  public function alter(array &$bundles): void {
    foreach (self::CLASSES as $entity_type_id => $classes) {
      foreach ($classes as $class) {
        // A bundle that is not installed yet keeps the default entity class.
        if (isset($bundles[$entity_type_id][$class::BUNDLE])) {
          $bundles[$entity_type_id][$class::BUNDLE]['class'] = $class;
        }
      }
    }
  }

}
