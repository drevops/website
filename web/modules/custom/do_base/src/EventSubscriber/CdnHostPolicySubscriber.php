<?php

declare(strict_types=1);

namespace Drupal\do_base\EventSubscriber;

use Drupal\csp\Event\PolicyAlterEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Removes host-wide public CDN sources from the script directives.
 *
 * The csp module adds the host of every external library an enabled extension
 * declares. Each of these hosts serves any published package, so only the
 * paths listed in csp.settings remain.
 */
final class CdnHostPolicySubscriber implements EventSubscriberInterface {

  /**
   * Event the csp module dispatches to alter a response policy.
   */
  public const string POLICY_ALTER = 'csp.policy_alter';

  /**
   * Host-wide CDN sources, with and without a scheme.
   */
  public const array HOST_SOURCES = [
    'https://cdnjs.cloudflare.com',
    'cdnjs.cloudflare.com',
    'https://cdn.jsdelivr.net',
    'cdn.jsdelivr.net',
    'https://unpkg.com',
    'unpkg.com',
  ];

  /**
   * Directives that load scripts.
   */
  public const array DIRECTIVES = ['script-src', 'script-src-elem'];

  /**
   * Removes the host-wide CDN sources from the policy.
   */
  public function onPolicyAlter(PolicyAlterEvent $event): void {
    $policy = $event->getPolicy();

    foreach (self::DIRECTIVES as $directive) {
      if (!$policy->hasDirective($directive)) {
        continue;
      }

      $sources = $policy->getDirective($directive);

      if (!is_array($sources) || array_intersect($sources, self::HOST_SOURCES) === []) {
        continue;
      }

      $policy->setDirective($directive, array_values(array_diff($sources, self::HOST_SOURCES)));
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // The container builds this list without csp installed, so the event name
    // is a local constant. Later than the library sources at 0 and the nonces
    // and hashes at -32.
    return [self::POLICY_ALTER => ['onPolicyAlter', -100]];
  }

}
