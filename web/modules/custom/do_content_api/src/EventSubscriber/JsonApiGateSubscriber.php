<?php

declare(strict_types=1);

namespace Drupal\do_content_api\EventSubscriber;

use Drupal\Core\Session\AccountInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Restricts JSON:API requests to the content authoring API.
 *
 * JSON:API exposes every entity type that a role can view or edit, so reads
 * and writes both require the dedicated authoring permission.
 */
final class JsonApiGateSubscriber implements EventSubscriberInterface {

  public function __construct(
    protected AccountInterface $account,
  ) {}

  /**
   * Denies JSON:API requests to anyone without the authoring permission.
   */
  public function onRequest(RequestEvent $event): void {
    $request = $event->getRequest();

    if (!str_starts_with((string) $request->attributes->get('_route'), 'jsonapi.')) {
      return;
    }

    if (!$this->account->hasPermission('use content authoring api')) {
      throw new AccessDeniedHttpException('JSON:API is restricted to the content authoring API.');
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Run after the router has resolved the route name but before the
    // controller is invoked.
    return [KernelEvents::REQUEST => ['onRequest', 30]];
  }

}
