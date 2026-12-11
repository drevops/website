<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity\Unit;

use Drupal\block\BlockInterface;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\ct_entity\Entity\BlockContent\Banner as BlockContentBanner;
use Drupal\ct_entity\Entity\BlockContent\ComponentBlock as BlockContentComponentBlock;
use Drupal\ct_entity\Entity\BlockContent\MobileNavigation as BlockContentMobileNavigation;
use Drupal\ct_entity\Entity\BlockContent\Search as BlockContentSearch;
use Drupal\ct_entity\Entity\BlockContent\SocialLinks as BlockContentSocialLinks;
use Drupal\ct_entity\Entity\Media\Audio as MediaAudio;
use Drupal\ct_entity\Entity\Media\Document as MediaDocument;
use Drupal\ct_entity\Entity\Media\Icon as MediaIcon;
use Drupal\ct_entity\Entity\Media\Image as MediaImage;
use Drupal\ct_entity\Entity\Media\RemoteVideo as MediaRemoteVideo;
use Drupal\ct_entity\Entity\Media\Video as MediaVideo;
use Drupal\ct_entity\Entity\Node\Alert as NodeAlert;
use Drupal\ct_entity\Entity\Node\Event as NodeEvent;
use Drupal\ct_entity\Entity\Node\Page as NodePage;
use Drupal\ct_entity\Entity\Paragraph\Accordion as ParagraphAccordion;
use Drupal\ct_entity\Entity\Paragraph\AccordionPanel as ParagraphAccordionPanel;
use Drupal\ct_entity\Entity\Paragraph\Attachment as ParagraphAttachment;
use Drupal\ct_entity\Entity\Paragraph\AutomatedList as ParagraphAutomatedList;
use Drupal\ct_entity\Entity\Paragraph\Callout as ParagraphCallout;
use Drupal\ct_entity\Entity\Paragraph\Campaign as ParagraphCampaign;
use Drupal\ct_entity\Entity\Paragraph\EventCard as ParagraphEventCard;
use Drupal\ct_entity\Entity\Paragraph\EventCardRef as ParagraphEventCardRef;
use Drupal\ct_entity\Entity\Paragraph\FastFactCard as ParagraphFastFactCard;
use Drupal\ct_entity\Entity\Paragraph\Iframe as ParagraphIframe;
use Drupal\ct_entity\Entity\Paragraph\ManualList as ParagraphManualList;
use Drupal\ct_entity\Entity\Paragraph\Map as ParagraphMap;
use Drupal\ct_entity\Entity\Paragraph\Message as ParagraphMessage;
use Drupal\ct_entity\Entity\Paragraph\NavigationCard as ParagraphNavigationCard;
use Drupal\ct_entity\Entity\Paragraph\PromoCard as ParagraphPromoCard;
use Drupal\ct_entity\Entity\Paragraph\PublicationCard as ParagraphPublicationCard;
use Drupal\ct_entity\Entity\Paragraph\Slider as ParagraphSlider;
use Drupal\ct_entity\Entity\Paragraph\SliderSlideRef as ParagraphSliderSlideRef;
use Drupal\ct_entity\Entity\Paragraph\Webform as ParagraphWebform;
use Drupal\datetime_range\Plugin\Field\FieldType\DateRangeItem;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\link\LinkItemInterface;
use Drupal\media\MediaInterface;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\taxonomy\TermInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\webform\WebformInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests the accessors of the generated ct_entity bundle classes.
 *
 * @generated bundle_class_generator
 */
#[CoversClass(BlockContentBanner::class)]
#[CoversClass(BlockContentComponentBlock::class)]
#[CoversClass(BlockContentMobileNavigation::class)]
#[CoversClass(BlockContentSearch::class)]
#[CoversClass(BlockContentSocialLinks::class)]
#[CoversClass(MediaAudio::class)]
#[CoversClass(MediaDocument::class)]
#[CoversClass(MediaIcon::class)]
#[CoversClass(MediaImage::class)]
#[CoversClass(MediaRemoteVideo::class)]
#[CoversClass(MediaVideo::class)]
#[CoversClass(NodeAlert::class)]
#[CoversClass(NodeEvent::class)]
#[CoversClass(NodePage::class)]
#[CoversClass(ParagraphAccordion::class)]
#[CoversClass(ParagraphAccordionPanel::class)]
#[CoversClass(ParagraphAttachment::class)]
#[CoversClass(ParagraphAutomatedList::class)]
#[CoversClass(ParagraphCallout::class)]
#[CoversClass(ParagraphCampaign::class)]
#[CoversClass(ParagraphEventCard::class)]
#[CoversClass(ParagraphEventCardRef::class)]
#[CoversClass(ParagraphFastFactCard::class)]
#[CoversClass(ParagraphIframe::class)]
#[CoversClass(ParagraphManualList::class)]
#[CoversClass(ParagraphMap::class)]
#[CoversClass(ParagraphMessage::class)]
#[CoversClass(ParagraphNavigationCard::class)]
#[CoversClass(ParagraphPromoCard::class)]
#[CoversClass(ParagraphPublicationCard::class)]
#[CoversClass(ParagraphSlider::class)]
#[CoversClass(ParagraphSliderSlideRef::class)]
#[CoversClass(ParagraphWebform::class)]
#[Group('ct_entity')]
class CtEntityFieldAccessorTest extends UnitTestCase {

  /**
   * Tests a getter that returns the value its typed reader resolves.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $getter
   *   The getter under test.
   * @param non-empty-string $reader
   *   The typed reader the getter delegates to.
   * @param string $field_name
   *   The field the getter reads.
   * @param mixed $value
   *   The value the reader returns.
   */
  #[DataProvider('dataProviderValueGetter')]
  public function testValueGetter(string $class, string $getter, string $reader, string $field_name, mixed $value): void {
    $entity = $this->mockEntity($class, [$reader]);
    $entity->expects($this->once())->method($reader)->with($field_name)->willReturn($value);

    $this->assertSame($value, $entity->{$getter}());
  }

  /**
   * Data provider for testValueGetter.
   */
  public static function dataProviderValueGetter(): \Iterator {
    yield 'BlockContentBanner::BannerType' => [BlockContentBanner::class, 'getBannerType', 'getFieldString', 'field_c_b_banner_type', '[TEST] Value'];
    yield 'BlockContentBanner::BannerTheme' => [BlockContentBanner::class, 'getBannerTheme', 'getFieldString', 'field_c_b_theme', '[TEST] Value'];
    yield 'BlockContentBanner::BannerBlendMode' => [BlockContentBanner::class, 'getBannerBlendMode', 'getFieldString', 'field_c_b_banner_blend_mode', '[TEST] Value'];
    yield 'BlockContentBanner::ComponentTheme' => [BlockContentBanner::class, 'getComponentTheme', 'getFieldString', 'field_c_b_theme', '[TEST] Value'];
    yield 'BlockContentMobileNavigation::TriggerText' => [BlockContentMobileNavigation::class, 'getTriggerText', 'getFieldString', 'field_c_b_trigger_text', '[TEST] Value'];
    yield 'BlockContentMobileNavigation::TriggerTheme' => [BlockContentMobileNavigation::class, 'getTriggerTheme', 'getFieldString', 'field_c_b_trigger_theme', '[TEST] Value'];
    yield 'BlockContentSearch::LinkInMobileMenu' => [BlockContentSearch::class, 'getLinkInMobileMenu', 'getFieldBoolean', 'field_c_b_link_in_mobile_menu', TRUE];
    yield 'BlockContentSocialLinks::WithBorder' => [BlockContentSocialLinks::class, 'getWithBorder', 'getFieldBoolean', 'field_c_b_with_border', TRUE];
    yield 'MediaImage::Caption' => [MediaImage::class, 'getCaption', 'getFieldString', 'field_c_m_caption', '[TEST] Value'];
    yield 'MediaRemoteVideo::OembedVideo' => [MediaRemoteVideo::class, 'getOembedVideo', 'getFieldString', 'field_c_m_oembed_video', '[TEST] Value'];
    yield 'MediaRemoteVideo::Transcript' => [MediaRemoteVideo::class, 'getTranscript', 'getFieldString', 'field_c_m_transcript', '<p>[TEST] Text</p>'];
    yield 'NodeAlert::AlertPageVisibility' => [NodeAlert::class, 'getAlertPageVisibility', 'getFieldString', 'field_c_n_alert_page_visibility', '[TEST] Value'];
    yield 'NodeAlert::AlertType' => [NodeAlert::class, 'getAlertType', 'getFieldString', 'field_c_n_alert_type', '[TEST] Value'];
    yield 'NodeAlert::Body' => [NodeAlert::class, 'getBody', 'getFieldString', 'field_c_n_body', '<p>[TEST] Text</p>'];
    yield 'NodeEvent::ShowLastUpdated' => [NodeEvent::class, 'getShowLastUpdated', 'getFieldBoolean', 'field_c_n_show_last_updated', TRUE];
    yield 'NodeEvent::ShowToc' => [NodeEvent::class, 'getShowToc', 'getFieldBoolean', 'field_c_n_show_toc', TRUE];
    yield 'NodeEvent::HideSidebar' => [NodeEvent::class, 'getHideSidebar', 'getFieldBoolean', 'field_c_n_hide_sidebar', TRUE];
    yield 'NodeEvent::SummaryText' => [NodeEvent::class, 'getSummaryText', 'getFieldString', 'field_c_n_summary', '[TEST] Value'];
    yield 'NodeEvent::VerticalSpacing' => [NodeEvent::class, 'getVerticalSpacing', 'getFieldString', 'field_c_n_vertical_spacing', '[TEST] Value'];
    yield 'NodePage::BannerType' => [NodePage::class, 'getBannerType', 'getFieldString', 'field_c_n_banner_type', '[TEST] Value'];
    yield 'NodePage::BannerTheme' => [NodePage::class, 'getBannerTheme', 'getFieldString', 'field_c_n_banner_theme', '[TEST] Value'];
    yield 'NodePage::BannerBlendMode' => [NodePage::class, 'getBannerBlendMode', 'getFieldString', 'field_c_n_banner_blend_mode', '[TEST] Value'];
    yield 'NodePage::BannerTitle' => [NodePage::class, 'getBannerTitle', 'getFieldString', 'field_c_n_banner_title', '[TEST] Value'];
    yield 'NodePage::BannerHideBreadcrumb' => [NodePage::class, 'getBannerHideBreadcrumb', 'getFieldBoolean', 'field_c_n_banner_hide_breadcrumb', TRUE];
    yield 'NodePage::HideTags' => [NodePage::class, 'getHideTags', 'getFieldBoolean', 'field_c_n_hide_tags', TRUE];
    yield 'ParagraphAccordion::Background' => [ParagraphAccordion::class, 'getBackground', 'getFieldBoolean', 'field_c_p_background', TRUE];
    yield 'ParagraphAccordion::Expand' => [ParagraphAccordion::class, 'getExpand', 'getFieldBoolean', 'field_c_p_expand', TRUE];
    yield 'ParagraphAccordion::ComponentTheme' => [ParagraphAccordion::class, 'getComponentTheme', 'getFieldString', 'field_c_p_theme', '[TEST] Value'];
    yield 'ParagraphAccordion::VerticalSpacing' => [ParagraphAccordion::class, 'getVerticalSpacing', 'getFieldString', 'field_c_p_vertical_spacing', '[TEST] Value'];
    yield 'ParagraphAccordionPanel::Content' => [ParagraphAccordionPanel::class, 'getContent', 'getFieldString', 'field_c_p_content', '<p>[TEST] Text</p>'];
    yield 'ParagraphAccordionPanel::Title' => [ParagraphAccordionPanel::class, 'getTitle', 'getFieldString', 'field_c_p_title', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListContentType' => [ParagraphAutomatedList::class, 'getListContentType', 'getFieldString', 'field_c_p_list_content_type', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListFiltersExp' => [ParagraphAutomatedList::class, 'getListFiltersExp', 'getFieldStrings', 'field_c_p_list_filters_exp', ['[TEST] First', '[TEST] Second']];
    yield 'ParagraphAutomatedList::ListItemTheme' => [ParagraphAutomatedList::class, 'getListItemTheme', 'getFieldString', 'field_c_p_list_item_theme', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListItemViewAs' => [ParagraphAutomatedList::class, 'getListItemViewAs', 'getFieldString', 'field_c_p_list_item_view_as', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListLimit' => [ParagraphAutomatedList::class, 'getListLimit', 'getFieldInteger', 'field_c_p_list_limit', 3];
    yield 'ParagraphAutomatedList::ListLimitType' => [ParagraphAutomatedList::class, 'getListLimitType', 'getFieldString', 'field_c_p_list_limit_type', '[TEST] Value'];
    yield 'ParagraphAutomatedList::getListSiteSectionIds' => [ParagraphAutomatedList::class, 'getListSiteSectionIds', 'getFieldTargetIds', 'field_c_p_list_site_sections', [1, 2]];
    yield 'ParagraphAutomatedList::getListTopicIds' => [ParagraphAutomatedList::class, 'getListTopicIds', 'getFieldTargetIds', 'field_c_p_list_topics', [1, 2]];
    yield 'ParagraphAutomatedList::ListType' => [ParagraphAutomatedList::class, 'getListType', 'getFieldString', 'field_c_p_list_type', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListColumnCount' => [ParagraphAutomatedList::class, 'getListColumnCount', 'getFieldInteger', 'field_c_p_list_column_count', 3];
    yield 'ParagraphAutomatedList::ListFillWidth' => [ParagraphAutomatedList::class, 'getListFillWidth', 'getFieldBoolean', 'field_c_p_list_fill_width', TRUE];
    yield 'ParagraphCallout::Links' => [ParagraphCallout::class, 'getLinks', 'getFieldLinks', 'field_c_p_links', []];
    yield 'ParagraphCampaign::ImagePosition' => [ParagraphCampaign::class, 'getImagePosition', 'getFieldString', 'field_c_p_image_position', '[TEST] Value'];
    yield 'ParagraphEventCard::Location' => [ParagraphEventCard::class, 'getLocation', 'getFieldString', 'field_c_p_location', '[TEST] Value'];
    yield 'ParagraphEventCard::SummaryText' => [ParagraphEventCard::class, 'getSummaryText', 'getFieldString', 'field_c_p_summary', '[TEST] Value'];
    yield 'ParagraphIframe::Height' => [ParagraphIframe::class, 'getHeight', 'getFieldString', 'field_c_p_height', '[TEST] Value'];
    yield 'ParagraphIframe::Url' => [ParagraphIframe::class, 'getUrl', 'getFieldString', 'field_c_p_url', '[TEST] Value'];
    yield 'ParagraphIframe::Width' => [ParagraphIframe::class, 'getWidth', 'getFieldString', 'field_c_p_width', '[TEST] Value'];
    yield 'ParagraphMap::Address' => [ParagraphMap::class, 'getAddress', 'getFieldString', 'field_c_p_address', '[TEST] Value'];
    yield 'ParagraphMessage::MessageType' => [ParagraphMessage::class, 'getMessageType', 'getFieldString', 'field_c_p_message_type', '[TEST] Value'];
    yield 'ParagraphNavigationCard::ShowImageAsIcon' => [ParagraphNavigationCard::class, 'getShowImageAsIcon', 'getFieldBoolean', 'field_c_p_show_image_as_icon', TRUE];
    yield 'ParagraphPromoCard::Subtitle' => [ParagraphPromoCard::class, 'getSubtitle', 'getFieldString', 'field_c_p_subtitle', '[TEST] Value'];
    yield 'ParagraphSliderSlideRef::LinkText' => [ParagraphSliderSlideRef::class, 'getLinkText', 'getFieldString', 'field_c_p_link_text', '[TEST] Value'];
  }

  /**
   * Tests a single-link getter returns the first link item.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $getter
   *   The getter under test.
   * @param string $field_name
   *   The field the getter reads.
   */
  #[DataProvider('dataProviderLinkGetter')]
  public function testLinkGetter(string $class, string $getter, string $field_name): void {
    $link = $this->createMock(LinkItemInterface::class);

    $entity = $this->mockEntity($class, ['getFieldLinks']);
    $entity->method('getFieldLinks')->with($field_name)->willReturnOnConsecutiveCalls([$link], []);

    $this->assertSame($link, $entity->{$getter}());
    $this->assertNull($entity->{$getter}(), 'An empty field resolves to NULL.');
  }

  /**
   * Data provider for testLinkGetter.
   */
  public static function dataProviderLinkGetter(): \Iterator {
    yield 'BlockContentSearch::Link' => [BlockContentSearch::class, 'getLink', 'field_c_b_link'];
    yield 'MediaRemoteVideo::TranscriptLink' => [MediaRemoteVideo::class, 'getTranscriptLink', 'field_c_m_transcript_link'];
    yield 'ParagraphAutomatedList::ListLinkAbove' => [ParagraphAutomatedList::class, 'getListLinkAbove', 'field_c_p_list_link_above'];
    yield 'ParagraphAutomatedList::ListLinkBelow' => [ParagraphAutomatedList::class, 'getListLinkBelow', 'field_c_p_list_link_below'];
    yield 'ParagraphEventCard::Link' => [ParagraphEventCard::class, 'getLink', 'field_c_p_link'];
    yield 'ParagraphMap::EmbedUrl' => [ParagraphMap::class, 'getEmbedUrl', 'field_c_p_embed_url'];
    yield 'ParagraphMap::ViewLink' => [ParagraphMap::class, 'getViewLink', 'field_c_p_view_link'];
  }

  /**
   * Tests a date getter returns the date its reader resolves.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $getter
   *   The getter under test.
   * @param string $field_name
   *   The field the getter reads.
   */
  #[DataProvider('dataProviderDateGetter')]
  public function testDateGetter(string $class, string $getter, string $field_name): void {
    $date = $this->createMock(DrupalDateTime::class);

    $entity = $this->mockEntity($class, ['getFieldDate']);
    $entity->method('getFieldDate')->with($field_name)->willReturnOnConsecutiveCalls($date, NULL);

    $this->assertSame($date, $entity->{$getter}());
    $this->assertNull($entity->{$getter}(), 'An empty field resolves to NULL.');
  }

  /**
   * Data provider for testDateGetter.
   */
  public static function dataProviderDateGetter(): \Iterator {
    yield 'NodeEvent::CustomLastUpdated' => [NodeEvent::class, 'getCustomLastUpdated', 'field_c_n_custom_last_updated'];
    yield 'ParagraphCampaign::Date' => [ParagraphCampaign::class, 'getDate', 'field_c_p_date'];
  }

  /**
   * Tests a date range getter returns only a filled item.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $getter
   *   The getter under test.
   * @param string $field_name
   *   The field the getter reads.
   */
  #[DataProvider('dataProviderDateRangeGetter')]
  public function testDateRangeGetter(string $class, string $getter, string $field_name): void {
    $filled = $this->createMock(DateRangeItem::class);
    $filled->method('isEmpty')->willReturn(FALSE);
    $empty = $this->createMock(DateRangeItem::class);
    $empty->method('isEmpty')->willReturn(TRUE);
    $filled_list = $this->createMock(FieldItemListInterface::class);
    $filled_list->method('first')->willReturn($filled);
    $empty_list = $this->createMock(FieldItemListInterface::class);
    $empty_list->method('first')->willReturn($empty);

    $entity = $this->mockEntity($class, ['getFieldItems']);
    $entity->method('getFieldItems')->with($field_name)->willReturnOnConsecutiveCalls($filled_list, $empty_list, NULL);

    $this->assertSame($filled, $entity->{$getter}());
    $this->assertNull($entity->{$getter}(), 'An empty item resolves to NULL.');
    $this->assertNull($entity->{$getter}(), 'A missing field resolves to NULL.');
  }

  /**
   * Data provider for testDateRangeGetter.
   */
  public static function dataProviderDateRangeGetter(): \Iterator {
    yield 'NodeAlert::DateRange' => [NodeAlert::class, 'getDateRange', 'field_c_n_date_range'];
    yield 'ParagraphEventCard::DateRange' => [ParagraphEventCard::class, 'getDateRange', 'field_c_p_date_range'];
  }

  /**
   * Tests a date range setter refuses a start without an end.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $setter
   *   The setter under test.
   */
  #[DataProvider('dataProviderDateRangeSetterRejectsMissingEnd')]
  public function testDateRangeSetterRejectsMissingEnd(string $class, string $setter): void {
    $entity = $this->mockEntity($class, ['set']);
    $entity->expects($this->never())->method('set');

    $this->expectException(\InvalidArgumentException::class);

    $entity->{$setter}('2026-01-01T10:00:00');
  }

  /**
   * Data provider for testDateRangeSetterRejectsMissingEnd.
   */
  public static function dataProviderDateRangeSetterRejectsMissingEnd(): \Iterator {
    yield 'NodeAlert::DateRange' => [NodeAlert::class, 'setDateRange'];
    yield 'ParagraphEventCard::DateRange' => [ParagraphEventCard::class, 'setDateRange'];
  }

  /**
   * Tests an image getter returns only a filled item.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $getter
   *   The getter under test.
   * @param string $field_name
   *   The field the getter reads.
   */
  #[DataProvider('dataProviderImageGetter')]
  public function testImageGetter(string $class, string $getter, string $field_name): void {
    $filled = $this->createMock(ImageItem::class);
    $filled->method('isEmpty')->willReturn(FALSE);
    $empty = $this->createMock(ImageItem::class);
    $empty->method('isEmpty')->willReturn(TRUE);
    $filled_list = $this->createMock(FieldItemListInterface::class);
    $filled_list->method('first')->willReturn($filled);
    $empty_list = $this->createMock(FieldItemListInterface::class);
    $empty_list->method('first')->willReturn($empty);

    $entity = $this->mockEntity($class, ['getFieldItems']);
    $entity->method('getFieldItems')->with($field_name)->willReturnOnConsecutiveCalls($filled_list, $empty_list, NULL);

    $this->assertSame($filled, $entity->{$getter}());
    $this->assertNull($entity->{$getter}(), 'An empty item resolves to NULL.');
    $this->assertNull($entity->{$getter}(), 'A missing field resolves to NULL.');
  }

  /**
   * Data provider for testImageGetter.
   */
  public static function dataProviderImageGetter(): \Iterator {
    yield 'MediaImage::Image' => [MediaImage::class, 'getImage', 'field_c_m_image'];
  }

  /**
   * Tests an image setter writes the file and its alternative text.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $setter
   *   The setter under test.
   * @param string $field_name
   *   The field the setter writes.
   */
  #[DataProvider('dataProviderImageSetter')]
  public function testImageSetter(string $class, string $setter, string $field_name): void {
    $file = $this->createMock(FileInterface::class);

    $expected = [['entity' => $file, 'alt' => '[TEST] Alt'], NULL];

    $entity = $this->mockEntity($class, ['set']);
    $entity->expects($this->exactly(2))->method('set')->willReturnCallback(function (string $name, mixed $value) use ($entity, $field_name, &$expected): MockObject {
      $this->assertSame($field_name, $name);
      $this->assertSame(array_shift($expected), $value);

      return $entity;
    });

    $this->assertSame($entity, $entity->{$setter}($file, '[TEST] Alt'));
    $this->assertSame($entity, $entity->{$setter}(NULL));
  }

  /**
   * Data provider for testImageSetter.
   */
  public static function dataProviderImageSetter(): \Iterator {
    yield 'MediaImage::Image' => [MediaImage::class, 'setImage', 'field_c_m_image'];
  }

  /**
   * Tests a single-reference getter keeps only an entity of its own type.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $getter
   *   The getter under test.
   * @param string $field_name
   *   The field the getter reads.
   * @param class-string<\Drupal\Core\Entity\EntityInterface> $type
   *   The entity type the getter returns.
   */
  #[DataProvider('dataProviderEntityGetter')]
  public function testEntityGetter(string $class, string $getter, string $field_name, string $type): void {
    $expected = $this->createMock($type);
    // A getter typed to EntityInterface accepts every entity, so it has no
    // entity of another type to drop.
    $others = $type === EntityInterface::class ? [] : [$this->createMock(EntityInterface::class)];

    $entity = $this->mockEntity($class, ['getFieldReferencedEntity']);
    $entity->method('getFieldReferencedEntity')->with($field_name)->willReturnOnConsecutiveCalls(...[$expected, ...$others, NULL]);

    $this->assertSame($expected, $entity->{$getter}());

    if ($others !== []) {
      $this->assertNull($entity->{$getter}(), 'An entity of another type is dropped.');
    }

    $this->assertNull($entity->{$getter}(), 'An empty field resolves to NULL.');
  }

  /**
   * Data provider for testEntityGetter.
   */
  public static function dataProviderEntityGetter(): \Iterator {
    yield 'BlockContentBanner::BannerBackground' => [BlockContentBanner::class, 'getBannerBackground', 'field_c_b_background_image', MediaInterface::class];
    yield 'BlockContentBanner::BannerFeaturedImage' => [BlockContentBanner::class, 'getBannerFeaturedImage', 'field_c_b_featured_image', MediaInterface::class];
    yield 'BlockContentMobileNavigation::Bottom' => [BlockContentMobileNavigation::class, 'getBottom', 'field_c_b_bottom', BlockInterface::class];
    yield 'BlockContentMobileNavigation::Top' => [BlockContentMobileNavigation::class, 'getTop', 'field_c_b_top', BlockInterface::class];
    yield 'MediaAudio::AudioFile' => [MediaAudio::class, 'getAudioFile', 'field_c_m_audio_file', FileInterface::class];
    yield 'MediaDocument::Document' => [MediaDocument::class, 'getDocument', 'field_c_m_document', FileInterface::class];
    yield 'MediaIcon::Icon' => [MediaIcon::class, 'getIcon', 'field_c_m_icon', FileInterface::class];
    yield 'MediaVideo::VideoFile' => [MediaVideo::class, 'getVideoFile', 'field_c_m_video_file', FileInterface::class];
    yield 'NodeEvent::SiteSection' => [NodeEvent::class, 'getSiteSection', 'field_c_n_site_section', TermInterface::class];
    yield 'NodeEvent::Thumbnail' => [NodeEvent::class, 'getThumbnail', 'field_c_n_thumbnail', MediaInterface::class];
    yield 'NodePage::BannerBackground' => [NodePage::class, 'getBannerBackground', 'field_c_n_banner_background', MediaInterface::class];
    yield 'NodePage::BannerFeaturedImage' => [NodePage::class, 'getBannerFeaturedImage', 'field_c_n_banner_featured_image', MediaInterface::class];
    yield 'ParagraphEventCardRef::Reference' => [ParagraphEventCardRef::class, 'getReference', 'field_c_p_reference', NodeInterface::class];
    yield 'ParagraphFastFactCard::Icon' => [ParagraphFastFactCard::class, 'getIcon', 'field_c_p_icon', MediaInterface::class];
    yield 'ParagraphWebform::Webform' => [ParagraphWebform::class, 'getWebform', 'field_c_p_webform', WebformInterface::class];
  }

  /**
   * Tests a single-reference setter writes the entity it receives.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $setter
   *   The setter under test.
   * @param string $field_name
   *   The field the setter writes.
   * @param class-string<\Drupal\Core\Entity\EntityInterface> $type
   *   The entity type the setter accepts.
   */
  #[DataProvider('dataProviderEntitySetter')]
  public function testEntitySetter(string $class, string $setter, string $field_name, string $type): void {
    $value = $this->createMock($type);

    $entity = $this->mockEntity($class, ['set']);
    $entity->expects($this->once())->method('set')->with($field_name, $value)->willReturnSelf();

    $this->assertSame($entity, $entity->{$setter}($value));
  }

  /**
   * Data provider for testEntitySetter.
   */
  public static function dataProviderEntitySetter(): \Iterator {
    yield 'BlockContentBanner::BannerBackground' => [BlockContentBanner::class, 'setBannerBackground', 'field_c_b_background_image', MediaInterface::class];
    yield 'BlockContentBanner::BannerFeaturedImage' => [BlockContentBanner::class, 'setBannerFeaturedImage', 'field_c_b_featured_image', MediaInterface::class];
    yield 'BlockContentMobileNavigation::Bottom' => [BlockContentMobileNavigation::class, 'setBottom', 'field_c_b_bottom', BlockInterface::class];
    yield 'BlockContentMobileNavigation::Top' => [BlockContentMobileNavigation::class, 'setTop', 'field_c_b_top', BlockInterface::class];
    yield 'MediaAudio::AudioFile' => [MediaAudio::class, 'setAudioFile', 'field_c_m_audio_file', FileInterface::class];
    yield 'MediaDocument::Document' => [MediaDocument::class, 'setDocument', 'field_c_m_document', FileInterface::class];
    yield 'MediaIcon::Icon' => [MediaIcon::class, 'setIcon', 'field_c_m_icon', FileInterface::class];
    yield 'MediaVideo::VideoFile' => [MediaVideo::class, 'setVideoFile', 'field_c_m_video_file', FileInterface::class];
    yield 'NodeEvent::SiteSection' => [NodeEvent::class, 'setSiteSection', 'field_c_n_site_section', TermInterface::class];
    yield 'NodeEvent::Thumbnail' => [NodeEvent::class, 'setThumbnail', 'field_c_n_thumbnail', MediaInterface::class];
    yield 'NodePage::BannerBackground' => [NodePage::class, 'setBannerBackground', 'field_c_n_banner_background', MediaInterface::class];
    yield 'NodePage::BannerFeaturedImage' => [NodePage::class, 'setBannerFeaturedImage', 'field_c_n_banner_featured_image', MediaInterface::class];
    yield 'ParagraphEventCardRef::Reference' => [ParagraphEventCardRef::class, 'setReference', 'field_c_p_reference', NodeInterface::class];
    yield 'ParagraphFastFactCard::Icon' => [ParagraphFastFactCard::class, 'setIcon', 'field_c_p_icon', MediaInterface::class];
    yield 'ParagraphWebform::Webform' => [ParagraphWebform::class, 'setWebform', 'field_c_p_webform', WebformInterface::class];
  }

  /**
   * Tests a multi-reference getter keeps only entities of its own type.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $getter
   *   The getter under test.
   * @param string $field_name
   *   The field the getter reads.
   * @param class-string<\Drupal\Core\Entity\EntityInterface> $type
   *   The entity type the getter returns.
   */
  #[DataProvider('dataProviderEntitiesGetter')]
  public function testEntitiesGetter(string $class, string $getter, string $field_name, string $type): void {
    $first = $this->createMock($type);
    $last = $this->createMock($type);
    $entities = $type === EntityInterface::class ? [0 => $first, 2 => $last] : [0 => $first, 1 => $this->createMock(EntityInterface::class), 2 => $last];

    $entity = $this->mockEntity($class, ['getFieldReferencedEntities']);
    $entity->method('getFieldReferencedEntities')->with($field_name)->willReturn($entities);

    $this->assertSame([0 => $first, 2 => $last], $entity->{$getter}());
  }

  /**
   * Data provider for testEntitiesGetter.
   */
  public static function dataProviderEntitiesGetter(): \Iterator {
    yield 'BlockContentComponentBlock::Components' => [BlockContentComponentBlock::class, 'getComponents', 'field_c_b_components', ParagraphInterface::class];
    yield 'BlockContentSocialLinks::SocialIcons' => [BlockContentSocialLinks::class, 'getSocialIcons', 'field_c_b_social_icons', ParagraphInterface::class];
    yield 'MediaAudio::MediaTags' => [MediaAudio::class, 'getMediaTags', 'field_c_m_media_tags', TermInterface::class];
    yield 'NodeEvent::Attachments' => [NodeEvent::class, 'getAttachments', 'field_c_n_attachments', ParagraphInterface::class];
    yield 'NodeEvent::Location' => [NodeEvent::class, 'getLocation', 'field_c_n_location', ParagraphInterface::class];
    yield 'NodeEvent::Topics' => [NodeEvent::class, 'getTopics', 'field_c_n_topics', TermInterface::class];
    yield 'NodePage::BannerComponents' => [NodePage::class, 'getBannerComponents', 'field_c_n_banner_components', ParagraphInterface::class];
    yield 'NodePage::BannerComponentsBottom' => [NodePage::class, 'getBannerComponentsBottom', 'field_c_n_banner_components_bott', ParagraphInterface::class];
    yield 'NodePage::Components' => [NodePage::class, 'getComponents', 'field_c_n_components', ParagraphInterface::class];
    yield 'ParagraphAccordion::Panels' => [ParagraphAccordion::class, 'getPanels', 'field_c_p_panels', ParagraphInterface::class];
    yield 'ParagraphAttachment::Attachments' => [ParagraphAttachment::class, 'getAttachments', 'field_c_p_attachments', MediaInterface::class];
    yield 'ParagraphAutomatedList::ListSiteSections' => [ParagraphAutomatedList::class, 'getListSiteSections', 'field_c_p_list_site_sections', TermInterface::class];
    yield 'ParagraphAutomatedList::ListTopics' => [ParagraphAutomatedList::class, 'getListTopics', 'field_c_p_list_topics', TermInterface::class];
    yield 'ParagraphCampaign::Topics' => [ParagraphCampaign::class, 'getTopics', 'field_c_p_topics', TermInterface::class];
    yield 'ParagraphManualList::ListItems' => [ParagraphManualList::class, 'getListItems', 'field_c_p_list_items', ParagraphInterface::class];
    yield 'ParagraphPublicationCard::Document' => [ParagraphPublicationCard::class, 'getDocument', 'field_c_p_document', MediaInterface::class];
    yield 'ParagraphSlider::Slides' => [ParagraphSlider::class, 'getSlides', 'field_c_p_slides', ParagraphInterface::class];
  }

  /**
   * Tests a multi-reference setter writes the entities it receives in order.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $setter
   *   The setter under test.
   * @param string $field_name
   *   The field the setter writes.
   * @param class-string<\Drupal\Core\Entity\EntityInterface> $type
   *   The entity type the setter accepts.
   */
  #[DataProvider('dataProviderEntitiesSetter')]
  public function testEntitiesSetter(string $class, string $setter, string $field_name, string $type): void {
    $first = $this->createMock($type);
    $last = $this->createMock($type);

    $entity = $this->mockEntity($class, ['set']);
    $entity->expects($this->once())->method('set')->with($field_name, [$first, $last])->willReturnSelf();

    $this->assertSame($entity, $entity->{$setter}([3 => $first, 7 => $last]));
  }

  /**
   * Data provider for testEntitiesSetter.
   */
  public static function dataProviderEntitiesSetter(): \Iterator {
    yield 'BlockContentComponentBlock::Components' => [BlockContentComponentBlock::class, 'setComponents', 'field_c_b_components', ParagraphInterface::class];
    yield 'BlockContentSocialLinks::SocialIcons' => [BlockContentSocialLinks::class, 'setSocialIcons', 'field_c_b_social_icons', ParagraphInterface::class];
    yield 'MediaAudio::MediaTags' => [MediaAudio::class, 'setMediaTags', 'field_c_m_media_tags', TermInterface::class];
    yield 'NodeEvent::Attachments' => [NodeEvent::class, 'setAttachments', 'field_c_n_attachments', ParagraphInterface::class];
    yield 'NodeEvent::Location' => [NodeEvent::class, 'setLocation', 'field_c_n_location', ParagraphInterface::class];
    yield 'NodeEvent::Topics' => [NodeEvent::class, 'setTopics', 'field_c_n_topics', TermInterface::class];
    yield 'NodePage::BannerComponents' => [NodePage::class, 'setBannerComponents', 'field_c_n_banner_components', ParagraphInterface::class];
    yield 'NodePage::BannerComponentsBottom' => [NodePage::class, 'setBannerComponentsBottom', 'field_c_n_banner_components_bott', ParagraphInterface::class];
    yield 'NodePage::Components' => [NodePage::class, 'setComponents', 'field_c_n_components', ParagraphInterface::class];
    yield 'ParagraphAccordion::Panels' => [ParagraphAccordion::class, 'setPanels', 'field_c_p_panels', ParagraphInterface::class];
    yield 'ParagraphAttachment::Attachments' => [ParagraphAttachment::class, 'setAttachments', 'field_c_p_attachments', MediaInterface::class];
    yield 'ParagraphAutomatedList::ListSiteSections' => [ParagraphAutomatedList::class, 'setListSiteSections', 'field_c_p_list_site_sections', TermInterface::class];
    yield 'ParagraphAutomatedList::ListTopics' => [ParagraphAutomatedList::class, 'setListTopics', 'field_c_p_list_topics', TermInterface::class];
    yield 'ParagraphCampaign::Topics' => [ParagraphCampaign::class, 'setTopics', 'field_c_p_topics', TermInterface::class];
    yield 'ParagraphManualList::ListItems' => [ParagraphManualList::class, 'setListItems', 'field_c_p_list_items', ParagraphInterface::class];
    yield 'ParagraphPublicationCard::Document' => [ParagraphPublicationCard::class, 'setDocument', 'field_c_p_document', MediaInterface::class];
    yield 'ParagraphSlider::Slides' => [ParagraphSlider::class, 'setSlides', 'field_c_p_slides', ParagraphInterface::class];
  }

  /**
   * Tests a setter writes the value it receives to its field.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $setter
   *   The setter under test.
   * @param array $arguments
   *   The arguments passed to the setter.
   * @param string $field_name
   *   The field the setter writes.
   * @param mixed $expected
   *   The value written to the field.
   */
  #[DataProvider('dataProviderSetter')]
  public function testSetter(string $class, string $setter, array $arguments, string $field_name, mixed $expected): void {
    $entity = $this->mockEntity($class, ['set']);
    $entity->expects($this->once())->method('set')->with($field_name, $expected)->willReturnSelf();

    $this->assertSame($entity, $entity->{$setter}(...$arguments));
  }

  /**
   * Data provider for testSetter.
   */
  public static function dataProviderSetter(): \Iterator {
    yield 'BlockContentBanner::BannerType' => [BlockContentBanner::class, 'setBannerType', ['[TEST] Value'], 'field_c_b_banner_type', '[TEST] Value'];
    yield 'BlockContentBanner::BannerTheme' => [BlockContentBanner::class, 'setBannerTheme', ['[TEST] Value'], 'field_c_b_theme', '[TEST] Value'];
    yield 'BlockContentBanner::BannerBackground' => [BlockContentBanner::class, 'setBannerBackground', [NULL], 'field_c_b_background_image', NULL];
    yield 'BlockContentBanner::BannerFeaturedImage' => [BlockContentBanner::class, 'setBannerFeaturedImage', [NULL], 'field_c_b_featured_image', NULL];
    yield 'BlockContentBanner::BannerBlendMode' => [BlockContentBanner::class, 'setBannerBlendMode', ['[TEST] Value'], 'field_c_b_banner_blend_mode', '[TEST] Value'];
    yield 'BlockContentBanner::ComponentTheme' => [BlockContentBanner::class, 'setComponentTheme', ['[TEST] Value'], 'field_c_b_theme', '[TEST] Value'];
    yield 'BlockContentComponentBlock::Components' => [BlockContentComponentBlock::class, 'setComponents', [[]], 'field_c_b_components', []];
    yield 'BlockContentMobileNavigation::Bottom' => [BlockContentMobileNavigation::class, 'setBottom', [NULL], 'field_c_b_bottom', NULL];
    yield 'BlockContentMobileNavigation::Top' => [BlockContentMobileNavigation::class, 'setTop', [NULL], 'field_c_b_top', NULL];
    yield 'BlockContentMobileNavigation::TriggerText' => [BlockContentMobileNavigation::class, 'setTriggerText', ['[TEST] Value'], 'field_c_b_trigger_text', '[TEST] Value'];
    yield 'BlockContentMobileNavigation::TriggerTheme' => [BlockContentMobileNavigation::class, 'setTriggerTheme', ['[TEST] Value'], 'field_c_b_trigger_theme', '[TEST] Value'];
    yield 'BlockContentSearch::LinkInMobileMenu' => [BlockContentSearch::class, 'setLinkInMobileMenu', [TRUE], 'field_c_b_link_in_mobile_menu', TRUE];
    yield 'BlockContentSearch::Link' => [BlockContentSearch::class, 'setLink', ['https://example.com', '[TEST] Link'], 'field_c_b_link', ['uri' => 'https://example.com', 'title' => '[TEST] Link']];
    yield 'BlockContentSocialLinks::SocialIcons' => [BlockContentSocialLinks::class, 'setSocialIcons', [[]], 'field_c_b_social_icons', []];
    yield 'BlockContentSocialLinks::WithBorder' => [BlockContentSocialLinks::class, 'setWithBorder', [TRUE], 'field_c_b_with_border', TRUE];
    yield 'MediaAudio::AudioFile' => [MediaAudio::class, 'setAudioFile', [NULL], 'field_c_m_audio_file', NULL];
    yield 'MediaAudio::MediaTags' => [MediaAudio::class, 'setMediaTags', [[]], 'field_c_m_media_tags', []];
    yield 'MediaDocument::Document' => [MediaDocument::class, 'setDocument', [NULL], 'field_c_m_document', NULL];
    yield 'MediaIcon::Icon' => [MediaIcon::class, 'setIcon', [NULL], 'field_c_m_icon', NULL];
    yield 'MediaImage::Caption' => [MediaImage::class, 'setCaption', ['[TEST] Value'], 'field_c_m_caption', '[TEST] Value'];
    yield 'MediaRemoteVideo::OembedVideo' => [MediaRemoteVideo::class, 'setOembedVideo', ['[TEST] Value'], 'field_c_m_oembed_video', '[TEST] Value'];
    yield 'MediaRemoteVideo::Transcript' => [MediaRemoteVideo::class, 'setTranscript', ['<p>[TEST] Text</p>', 'plain_text'], 'field_c_m_transcript', ['value' => '<p>[TEST] Text</p>', 'format' => 'plain_text']];
    yield 'MediaRemoteVideo::TranscriptLink' => [MediaRemoteVideo::class, 'setTranscriptLink', ['https://example.com', '[TEST] Link'], 'field_c_m_transcript_link', ['uri' => 'https://example.com', 'title' => '[TEST] Link']];
    yield 'MediaVideo::VideoFile' => [MediaVideo::class, 'setVideoFile', [NULL], 'field_c_m_video_file', NULL];
    yield 'NodeAlert::AlertPageVisibility' => [NodeAlert::class, 'setAlertPageVisibility', ['[TEST] Value'], 'field_c_n_alert_page_visibility', '[TEST] Value'];
    yield 'NodeAlert::AlertType' => [NodeAlert::class, 'setAlertType', ['[TEST] Value'], 'field_c_n_alert_type', '[TEST] Value'];
    yield 'NodeAlert::Body' => [NodeAlert::class, 'setBody', ['<p>[TEST] Text</p>', 'plain_text'], 'field_c_n_body', ['value' => '<p>[TEST] Text</p>', 'format' => 'plain_text']];
    yield 'NodeAlert::DateRange' => [NodeAlert::class, 'setDateRange', ['2026-01-01T10:00:00', '2026-01-02T10:00:00'], 'field_c_n_date_range', ['value' => '2026-01-01T10:00:00', 'end_value' => '2026-01-02T10:00:00']];
    yield 'NodeAlert::DateRange cleared' => [NodeAlert::class, 'setDateRange', [NULL], 'field_c_n_date_range', NULL];
    yield 'NodeEvent::Attachments' => [NodeEvent::class, 'setAttachments', [[]], 'field_c_n_attachments', []];
    yield 'NodeEvent::Location' => [NodeEvent::class, 'setLocation', [[]], 'field_c_n_location', []];
    yield 'NodeEvent::ShowLastUpdated' => [NodeEvent::class, 'setShowLastUpdated', [TRUE], 'field_c_n_show_last_updated', TRUE];
    yield 'NodeEvent::CustomLastUpdated' => [NodeEvent::class, 'setCustomLastUpdated', ['2026-01-01'], 'field_c_n_custom_last_updated', '2026-01-01'];
    yield 'NodeEvent::ShowToc' => [NodeEvent::class, 'setShowToc', [TRUE], 'field_c_n_show_toc', TRUE];
    yield 'NodeEvent::HideSidebar' => [NodeEvent::class, 'setHideSidebar', [TRUE], 'field_c_n_hide_sidebar', TRUE];
    yield 'NodeEvent::SiteSection' => [NodeEvent::class, 'setSiteSection', [NULL], 'field_c_n_site_section', NULL];
    yield 'NodeEvent::SummaryText' => [NodeEvent::class, 'setSummaryText', ['[TEST] Value'], 'field_c_n_summary', '[TEST] Value'];
    yield 'NodeEvent::Thumbnail' => [NodeEvent::class, 'setThumbnail', [NULL], 'field_c_n_thumbnail', NULL];
    yield 'NodeEvent::Topics' => [NodeEvent::class, 'setTopics', [[]], 'field_c_n_topics', []];
    yield 'NodeEvent::VerticalSpacing' => [NodeEvent::class, 'setVerticalSpacing', ['[TEST] Value'], 'field_c_n_vertical_spacing', '[TEST] Value'];
    yield 'NodePage::BannerType' => [NodePage::class, 'setBannerType', ['[TEST] Value'], 'field_c_n_banner_type', '[TEST] Value'];
    yield 'NodePage::BannerTheme' => [NodePage::class, 'setBannerTheme', ['[TEST] Value'], 'field_c_n_banner_theme', '[TEST] Value'];
    yield 'NodePage::BannerBackground' => [NodePage::class, 'setBannerBackground', [NULL], 'field_c_n_banner_background', NULL];
    yield 'NodePage::BannerFeaturedImage' => [NodePage::class, 'setBannerFeaturedImage', [NULL], 'field_c_n_banner_featured_image', NULL];
    yield 'NodePage::BannerBlendMode' => [NodePage::class, 'setBannerBlendMode', ['[TEST] Value'], 'field_c_n_banner_blend_mode', '[TEST] Value'];
    yield 'NodePage::BannerTitle' => [NodePage::class, 'setBannerTitle', ['[TEST] Value'], 'field_c_n_banner_title', '[TEST] Value'];
    yield 'NodePage::BannerHideBreadcrumb' => [NodePage::class, 'setBannerHideBreadcrumb', [TRUE], 'field_c_n_banner_hide_breadcrumb', TRUE];
    yield 'NodePage::BannerComponents' => [NodePage::class, 'setBannerComponents', [[]], 'field_c_n_banner_components', []];
    yield 'NodePage::BannerComponentsBottom' => [NodePage::class, 'setBannerComponentsBottom', [[]], 'field_c_n_banner_components_bott', []];
    yield 'NodePage::Components' => [NodePage::class, 'setComponents', [[]], 'field_c_n_components', []];
    yield 'NodePage::HideTags' => [NodePage::class, 'setHideTags', [TRUE], 'field_c_n_hide_tags', TRUE];
    yield 'ParagraphAccordion::Panels' => [ParagraphAccordion::class, 'setPanels', [[]], 'field_c_p_panels', []];
    yield 'ParagraphAccordion::Background' => [ParagraphAccordion::class, 'setBackground', [TRUE], 'field_c_p_background', TRUE];
    yield 'ParagraphAccordion::Expand' => [ParagraphAccordion::class, 'setExpand', [TRUE], 'field_c_p_expand', TRUE];
    yield 'ParagraphAccordion::ComponentTheme' => [ParagraphAccordion::class, 'setComponentTheme', ['[TEST] Value'], 'field_c_p_theme', '[TEST] Value'];
    yield 'ParagraphAccordion::VerticalSpacing' => [ParagraphAccordion::class, 'setVerticalSpacing', ['[TEST] Value'], 'field_c_p_vertical_spacing', '[TEST] Value'];
    yield 'ParagraphAccordionPanel::Content' => [ParagraphAccordionPanel::class, 'setContent', ['<p>[TEST] Text</p>', 'plain_text'], 'field_c_p_content', ['value' => '<p>[TEST] Text</p>', 'format' => 'plain_text']];
    yield 'ParagraphAccordionPanel::Title' => [ParagraphAccordionPanel::class, 'setTitle', ['[TEST] Value'], 'field_c_p_title', '[TEST] Value'];
    yield 'ParagraphAttachment::Attachments' => [ParagraphAttachment::class, 'setAttachments', [[]], 'field_c_p_attachments', []];
    yield 'ParagraphAutomatedList::ListContentType' => [ParagraphAutomatedList::class, 'setListContentType', ['[TEST] Value'], 'field_c_p_list_content_type', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListFiltersExp' => [ParagraphAutomatedList::class, 'setListFiltersExp', [['first' => '[TEST] First', 'second' => '[TEST] Second']], 'field_c_p_list_filters_exp', ['[TEST] First', '[TEST] Second']];
    yield 'ParagraphAutomatedList::ListItemTheme' => [ParagraphAutomatedList::class, 'setListItemTheme', ['[TEST] Value'], 'field_c_p_list_item_theme', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListItemViewAs' => [ParagraphAutomatedList::class, 'setListItemViewAs', ['[TEST] Value'], 'field_c_p_list_item_view_as', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListLimit' => [ParagraphAutomatedList::class, 'setListLimit', [3], 'field_c_p_list_limit', 3];
    yield 'ParagraphAutomatedList::ListLimitType' => [ParagraphAutomatedList::class, 'setListLimitType', ['[TEST] Value'], 'field_c_p_list_limit_type', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListSiteSections' => [ParagraphAutomatedList::class, 'setListSiteSections', [[]], 'field_c_p_list_site_sections', []];
    yield 'ParagraphAutomatedList::ListTopics' => [ParagraphAutomatedList::class, 'setListTopics', [[]], 'field_c_p_list_topics', []];
    yield 'ParagraphAutomatedList::ListType' => [ParagraphAutomatedList::class, 'setListType', ['[TEST] Value'], 'field_c_p_list_type', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListColumnCount' => [ParagraphAutomatedList::class, 'setListColumnCount', [3], 'field_c_p_list_column_count', 3];
    yield 'ParagraphAutomatedList::ListFillWidth' => [ParagraphAutomatedList::class, 'setListFillWidth', [TRUE], 'field_c_p_list_fill_width', TRUE];
    yield 'ParagraphAutomatedList::ListLinkAbove' => [ParagraphAutomatedList::class, 'setListLinkAbove', ['https://example.com', '[TEST] Link'], 'field_c_p_list_link_above', ['uri' => 'https://example.com', 'title' => '[TEST] Link']];
    yield 'ParagraphAutomatedList::ListLinkBelow' => [ParagraphAutomatedList::class, 'setListLinkBelow', ['https://example.com', '[TEST] Link'], 'field_c_p_list_link_below', ['uri' => 'https://example.com', 'title' => '[TEST] Link']];
    yield 'ParagraphCallout::Links' => [ParagraphCallout::class, 'setLinks', [[2 => ['uri' => 'internal:/']]], 'field_c_p_links', [['uri' => 'internal:/']]];
    yield 'ParagraphCampaign::Date' => [ParagraphCampaign::class, 'setDate', ['2026-01-01'], 'field_c_p_date', '2026-01-01'];
    yield 'ParagraphCampaign::ImagePosition' => [ParagraphCampaign::class, 'setImagePosition', ['[TEST] Value'], 'field_c_p_image_position', '[TEST] Value'];
    yield 'ParagraphCampaign::Topics' => [ParagraphCampaign::class, 'setTopics', [[]], 'field_c_p_topics', []];
    yield 'ParagraphEventCard::Location' => [ParagraphEventCard::class, 'setLocation', ['[TEST] Value'], 'field_c_p_location', '[TEST] Value'];
    yield 'ParagraphEventCard::DateRange' => [ParagraphEventCard::class, 'setDateRange', ['2026-01-01T10:00:00', '2026-01-02T10:00:00'], 'field_c_p_date_range', ['value' => '2026-01-01T10:00:00', 'end_value' => '2026-01-02T10:00:00']];
    yield 'ParagraphEventCard::DateRange cleared' => [ParagraphEventCard::class, 'setDateRange', [NULL], 'field_c_p_date_range', NULL];
    yield 'ParagraphEventCard::Link' => [ParagraphEventCard::class, 'setLink', ['https://example.com', '[TEST] Link'], 'field_c_p_link', ['uri' => 'https://example.com', 'title' => '[TEST] Link']];
    yield 'ParagraphEventCard::SummaryText' => [ParagraphEventCard::class, 'setSummaryText', ['[TEST] Value'], 'field_c_p_summary', '[TEST] Value'];
    yield 'ParagraphEventCardRef::Reference' => [ParagraphEventCardRef::class, 'setReference', [NULL], 'field_c_p_reference', NULL];
    yield 'ParagraphFastFactCard::Icon' => [ParagraphFastFactCard::class, 'setIcon', [NULL], 'field_c_p_icon', NULL];
    yield 'ParagraphIframe::Height' => [ParagraphIframe::class, 'setHeight', ['[TEST] Value'], 'field_c_p_height', '[TEST] Value'];
    yield 'ParagraphIframe::Url' => [ParagraphIframe::class, 'setUrl', ['[TEST] Value'], 'field_c_p_url', '[TEST] Value'];
    yield 'ParagraphIframe::Width' => [ParagraphIframe::class, 'setWidth', ['[TEST] Value'], 'field_c_p_width', '[TEST] Value'];
    yield 'ParagraphManualList::ListItems' => [ParagraphManualList::class, 'setListItems', [[]], 'field_c_p_list_items', []];
    yield 'ParagraphMap::Address' => [ParagraphMap::class, 'setAddress', ['[TEST] Value'], 'field_c_p_address', '[TEST] Value'];
    yield 'ParagraphMap::EmbedUrl' => [ParagraphMap::class, 'setEmbedUrl', ['https://example.com', '[TEST] Link'], 'field_c_p_embed_url', ['uri' => 'https://example.com', 'title' => '[TEST] Link']];
    yield 'ParagraphMap::ViewLink' => [ParagraphMap::class, 'setViewLink', ['https://example.com', '[TEST] Link'], 'field_c_p_view_link', ['uri' => 'https://example.com', 'title' => '[TEST] Link']];
    yield 'ParagraphMessage::MessageType' => [ParagraphMessage::class, 'setMessageType', ['[TEST] Value'], 'field_c_p_message_type', '[TEST] Value'];
    yield 'ParagraphNavigationCard::ShowImageAsIcon' => [ParagraphNavigationCard::class, 'setShowImageAsIcon', [TRUE], 'field_c_p_show_image_as_icon', TRUE];
    yield 'ParagraphPromoCard::Subtitle' => [ParagraphPromoCard::class, 'setSubtitle', ['[TEST] Value'], 'field_c_p_subtitle', '[TEST] Value'];
    yield 'ParagraphPublicationCard::Document' => [ParagraphPublicationCard::class, 'setDocument', [[]], 'field_c_p_document', []];
    yield 'ParagraphSlider::Slides' => [ParagraphSlider::class, 'setSlides', [[]], 'field_c_p_slides', []];
    yield 'ParagraphSliderSlideRef::LinkText' => [ParagraphSliderSlideRef::class, 'setLinkText', ['[TEST] Value'], 'field_c_p_link_text', '[TEST] Value'];
    yield 'ParagraphWebform::Webform' => [ParagraphWebform::class, 'setWebform', [NULL], 'field_c_p_webform', NULL];
  }

  /**
   * Creates a bundle class mock that stubs only the given methods.
   *
   * @param class-string<T> $class
   *   The bundle class.
   * @param list<non-empty-string> $methods
   *   The methods to stub.
   *
   * @return T&\PHPUnit\Framework\MockObject\MockObject
   *   The mock.
   *
   * @template T of object
   */
  protected function mockEntity(string $class, array $methods): MockObject {
    return $this->getMockBuilder($class)->disableOriginalConstructor()->onlyMethods($methods)->getMock();
  }

}
