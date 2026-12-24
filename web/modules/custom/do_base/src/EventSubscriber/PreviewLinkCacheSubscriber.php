<?php

declare(strict_types=1);

namespace Drupal\do_base\EventSubscriber;

use Drupal\Core\PageCache\ResponsePolicy\KillSwitch;
use Drupal\Core\Routing\RouteObjectInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Route;

/**
 * Keeps preview link responses out of every cache.
 *
 * A preview link shows unpublished content to anyone holding its token, and the
 * token can expire or be regenerated at any time. A copy in a shared or browser
 * cache would still show the content after the token stops working.
 */
final class PreviewLinkCacheSubscriber implements EventSubscriberInterface {

  public function __construct(
    protected KillSwitch $killSwitch,
  ) {}

  /**
   * Marks a preview link response as never storable.
   */
  public function onResponse(ResponseEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }

    $route = $event->getRequest()->attributes->get(RouteObjectInterface::ROUTE_OBJECT);

    if (!$route instanceof Route || $route->getOption('_preview_link_route') !== TRUE) {
      return;
    }

    // The internal page cache decides from the response policy rather than
    // from the header, so setting the header alone would not stop it storing
    // the page.
    $this->killSwitch->trigger();

    // Rendering the page starts a session, which only marks the response as
    // 'private'. A browser can still store a private response, so 'no-store'
    // is set as well.
    $event->getResponse()->headers->set('Cache-Control', 'no-store');
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Later than FinishResponseSubscriber, which sets Cache-Control itself.
    return [KernelEvents::RESPONSE => ['onResponse', -10]];
  }

}
