<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Hook;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\ct_entity\Entity\BlockContent\Banner;
use Drupal\ct_entity\Entity\BlockContent\ComponentBlock;
use Drupal\ct_entity\Entity\BlockContent\MobileNavigation;
use Drupal\ct_entity\Entity\BlockContent\Search;
use Drupal\ct_entity\Entity\BlockContent\SocialLinks;
use Drupal\ct_entity\Entity\Media\Audio;
use Drupal\ct_entity\Entity\Media\Document;
use Drupal\ct_entity\Entity\Media\Icon;
use Drupal\ct_entity\Entity\Media\Image;
use Drupal\ct_entity\Entity\Media\RemoteVideo;
use Drupal\ct_entity\Entity\Media\Video;
use Drupal\ct_entity\Entity\Node\Alert;
use Drupal\ct_entity\Entity\Node\Event;
use Drupal\ct_entity\Entity\Node\Page;
use Drupal\ct_entity\Entity\Paragraph\Accordion;
use Drupal\ct_entity\Entity\Paragraph\AccordionPanel;
use Drupal\ct_entity\Entity\Paragraph\Attachment;
use Drupal\ct_entity\Entity\Paragraph\AutomatedList;
use Drupal\ct_entity\Entity\Paragraph\Callout;
use Drupal\ct_entity\Entity\Paragraph\Campaign;
use Drupal\ct_entity\Entity\Paragraph\Content;
use Drupal\ct_entity\Entity\Paragraph\EventCard;
use Drupal\ct_entity\Entity\Paragraph\EventCardRef;
use Drupal\ct_entity\Entity\Paragraph\FastFactCard;
use Drupal\ct_entity\Entity\Paragraph\Iframe;
use Drupal\ct_entity\Entity\Paragraph\ManualList;
use Drupal\ct_entity\Entity\Paragraph\Map;
use Drupal\ct_entity\Entity\Paragraph\Message;
use Drupal\ct_entity\Entity\Paragraph\NavigationCard;
use Drupal\ct_entity\Entity\Paragraph\NavigationCardRef;
use Drupal\ct_entity\Entity\Paragraph\NextStep;
use Drupal\ct_entity\Entity\Paragraph\Promo;
use Drupal\ct_entity\Entity\Paragraph\PromoCard;
use Drupal\ct_entity\Entity\Paragraph\PromoCardRef;
use Drupal\ct_entity\Entity\Paragraph\PublicationCard;
use Drupal\ct_entity\Entity\Paragraph\ServiceCard;
use Drupal\ct_entity\Entity\Paragraph\Slider;
use Drupal\ct_entity\Entity\Paragraph\SliderSlide;
use Drupal\ct_entity\Entity\Paragraph\SliderSlideRef;
use Drupal\ct_entity\Entity\Paragraph\Snippet;
use Drupal\ct_entity\Entity\Paragraph\SnippetRef;
use Drupal\ct_entity\Entity\Paragraph\SocialIcon;
use Drupal\ct_entity\Entity\Paragraph\SubjectCard;
use Drupal\ct_entity\Entity\Paragraph\SubjectCardRef;
use Drupal\ct_entity\Entity\Paragraph\Webform;

/**
 * Assigns this module's bundle classes to bundles.
 *
 * A class goes to a bundle that has no class, and replaces a class it extends
 * unless that class carries #[Bundle]. Every other class stays in place.
 *
 * The classes carry no #[Bundle] attribute: core applies attributes before
 * this alter hook, so a class declared with #[Bundle] for the same bundle is
 * already in place and is kept.
 */
final class EntityBundleInfoAlterHook {

  /**
   * The bundle classes of this module, keyed by entity type ID.
   */
  public const array CLASSES = [
    'block_content' => [
      Banner::class,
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
      Event::class,
      Page::class,
    ],
    'paragraph' => [
      Accordion::class,
      AccordionPanel::class,
      Attachment::class,
      AutomatedList::class,
      Callout::class,
      Campaign::class,
      Content::class,
      EventCard::class,
      EventCardRef::class,
      FastFactCard::class,
      Iframe::class,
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
      // Skip before reading BUNDLE, which loads classes extending the entity
      // type's class.
      if (!isset($bundles[$entity_type_id])) {
        continue;
      }

      foreach ($classes as $class) {
        // A site without the bundle gets no class entry for it.
        if (!isset($bundles[$entity_type_id][$class::BUNDLE])) {
          continue;
        }

        $current = $bundles[$entity_type_id][$class::BUNDLE]['class'] ?? NULL;

        if ($current === NULL || $this->overrides($class, $current)) {
          $bundles[$entity_type_id][$class::BUNDLE]['class'] = $class;
        }
      }
    }
  }

  /**
   * Checks whether a class overrides the class a bundle has.
   *
   * A class overrides each class it extends, except a class with #[Bundle].
   *
   * @param class-string $class
   *   The class of this module.
   * @param string $current
   *   The class the bundle has.
   */
  protected function overrides(string $class, string $current): bool {
    if (!class_exists($current) || !is_subclass_of($class, $current)) {
      return FALSE;
    }

    $reflection = new \ReflectionClass($current);

    return $reflection->getAttributes(Bundle::class) === [];
  }

}
