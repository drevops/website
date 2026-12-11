<?php

declare(strict_types=1);

namespace Drupal\do_content_api\Hook;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;
use Drupal\ct_entity\Entity\Paragraph\Accordion;
use Drupal\ct_entity\Entity\Paragraph\AccordionPanel;
use Drupal\ct_entity\Entity\Paragraph\Callout;
use Drupal\ct_entity\Entity\Paragraph\Campaign;
use Drupal\ct_entity\Entity\Paragraph\Content;
use Drupal\ct_entity\Entity\Paragraph\EventCard;
use Drupal\ct_entity\Entity\Paragraph\FastFactCard;
use Drupal\ct_entity\Entity\Paragraph\ManualList;
use Drupal\ct_entity\Entity\Paragraph\NavigationCard;
use Drupal\ct_entity\Entity\Paragraph\NextStep;
use Drupal\ct_entity\Entity\Paragraph\Promo;
use Drupal\ct_entity\Entity\Paragraph\PromoCard;
use Drupal\ct_entity\Entity\Paragraph\PublicationCard;
use Drupal\ct_entity\Entity\Paragraph\ServiceCard;
use Drupal\ct_entity\Entity\Paragraph\Snippet;
use Drupal\ct_entity\Entity\Paragraph\SubjectCard;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Grants paragraph create access to authorised content-authoring clients.
 */
final class EntityCreateAccessHook {

  public function __construct(
    protected RequestStack $requestStack,
  ) {}

  /**
   * Paragraph bundles that may be created through the authoring API.
   */
  public const array ALLOWED_PARAGRAPH_BUNDLES = [
    Content::BUNDLE,
    Callout::BUNDLE,
    Promo::BUNDLE,
    Campaign::BUNDLE,
    NextStep::BUNDLE,
    Accordion::BUNDLE,
    AccordionPanel::BUNDLE,
    ManualList::BUNDLE,
    PromoCard::BUNDLE,
    EventCard::BUNDLE,
    SubjectCard::BUNDLE,
    NavigationCard::BUNDLE,
    PublicationCard::BUNDLE,
    ServiceCard::BUNDLE,
    FastFactCard::BUNDLE,
    Snippet::BUNDLE,
  ];

  /**
   * Implements hook_entity_create_access().
   */
  #[Hook('entity_create_access')]
  public function entityCreateAccess(AccountInterface $account, array $context, ?string $entity_bundle): AccessResultInterface {
    if (($context['entity_type_id'] ?? NULL) !== 'paragraph') {
      return AccessResult::neutral();
    }

    // The paragraphs access handler already grants create access on HTML
    // requests, and a forbidden result here would override it for every role
    // that bypasses permission checks and so matches the gate below.
    if ($this->requestStack->getCurrentRequest()?->getRequestFormat() === 'html') {
      return AccessResult::neutral()->addCacheContexts(['request_format']);
    }

    // Editorial users keep the stock paragraphs access behaviour.
    if (!$account->hasPermission('use content authoring api')) {
      return AccessResult::neutral()->cachePerPermissions()->addCacheContexts(['request_format']);
    }

    // A bundle-less capability check gets no opinion.
    if ($entity_bundle === NULL) {
      return AccessResult::neutral()->cachePerPermissions()->addCacheContexts(['request_format']);
    }

    // The paragraphs access handler returns neutral for every non-HTML request
    // format. Restore create access for the allow-listed bundles and explicitly
    // deny the rest so no other handler can widen the authoring surface.
    return in_array($entity_bundle, self::ALLOWED_PARAGRAPH_BUNDLES, TRUE)
      ? AccessResult::allowed()->cachePerPermissions()->addCacheContexts(['request_format'])
      : AccessResult::forbidden()->cachePerPermissions()->addCacheContexts(['request_format']);
  }

}
