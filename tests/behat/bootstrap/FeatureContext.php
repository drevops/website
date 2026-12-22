<?php

/**
 * @file
 * Drupal context for Behat testing.
 */

declare(strict_types=1);

use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use DrevOps\BehatSteps\DrupalContext;
use Drupal\linkchecker\LinkCheckerLinkInterface;
use Drupal\node\NodeInterface;

/**
 * Defines application features from the specific context.
 */
class FeatureContext extends DrupalContext {

  /**
   * Assert that a content item is published.
   *
   * Checks both the published flag and the moderation state. The content is
   * reloaded from storage because the UI action that published it ran in a
   * separate web request, leaving this process's entity cache stale.
   *
   * @code
   * Then the "civictheme_page" content "[TEST] Article" should be published
   * @endcode
   */
  #[Then('the :content_type content :title should be published')]
  public function contentShouldBePublished(string $content_type, string $title): void {
    // @phpstan-ignore globalDrupalDependencyInjection.useDependencyInjection
    $storage = \Drupal::entityTypeManager()->getStorage('node');

    $nids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', $content_type)
      ->condition('title', $title)
      ->execute();

    if (count($nids) !== 1) {
      throw new \RuntimeException(sprintf('Expected exactly one "%s" content item with the title "%s", but found %d.', $content_type, $title, count($nids)));
    }

    $nid = (int) reset($nids);
    $storage->resetCache([$nid]);
    $node = $storage->load($nid);

    if (!$node instanceof NodeInterface) {
      throw new \RuntimeException(sprintf('Unable to load "%s" content with the title "%s".', $content_type, $title));
    }

    $state = $node->get('moderation_state')->value;

    if ($state !== 'published' || !$node->isPublished()) {
      throw new \RuntimeException(sprintf('Expected "%s" to be published, but its moderation state is "%s" and its published flag is %s.', $title, $state, $node->isPublished() ? 'true' : 'false'));
    }
  }

  /**
   * Assert that a directive of the content security policy lists a source.
   *
   * Sources are compared as whole tokens, so a path under a host does not
   * count as the host itself.
   *
   * @code
   * Then the content security policy directive "script-src" should list the source "https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/"
   * @endcode
   */
  #[Then('the content security policy directive :directive should list the source :source')]
  public function cspDirectiveShouldListSource(string $directive, string $source): void {
    if (!in_array($source, $this->cspDirectiveSources($directive), TRUE)) {
      throw new \RuntimeException(sprintf('The "%s" directive does not list the source "%s".', $directive, $source));
    }
  }

  /**
   * Assert that a directive of the content security policy omits a source.
   *
   * @code
   * Then the content security policy directive "script-src" should not list the source "https://cdnjs.cloudflare.com"
   * @endcode
   */
  #[Then('the content security policy directive :directive should not list the source :source')]
  public function cspDirectiveShouldNotListSource(string $directive, string $source): void {
    if (in_array($source, $this->cspDirectiveSources($directive), TRUE)) {
      throw new \RuntimeException(sprintf('The "%s" directive lists the source "%s".', $directive, $source));
    }
  }

  /**
   * Returns the sources a directive of the response's policy enforces.
   *
   * The csp module omits a directive that matches the one it falls back to,
   * so an absent directive resolves through the CSP fallback chain.
   *
   * @return string[]
   *   The sources, in header order.
   */
  protected function cspDirectiveSources(string $directive): array {
    $fallbacks = [
      'script-src-elem' => 'script-src',
      'script-src-attr' => 'script-src',
      'style-src-elem' => 'style-src',
      'style-src-attr' => 'style-src',
      'script-src' => 'default-src',
      'style-src' => 'default-src',
    ];

    $header = (string) $this->getSession()->getResponseHeader('Content-Security-Policy');
    $directives = [];

    foreach (explode(';', $header) as $entry) {
      $tokens = preg_split('/\s+/', trim($entry), -1, PREG_SPLIT_NO_EMPTY) ?: [];

      if ($tokens !== []) {
        $directives[$tokens[0]] = array_slice($tokens, 1);
      }
    }

    $name = $directive;

    while (!isset($directives[$name]) && isset($fallbacks[$name])) {
      $name = $fallbacks[$name];
    }

    if (!isset($directives[$name])) {
      throw new \RuntimeException(sprintf('The content security policy has no "%s" directive and none to fall back to: %s', $directive, $header));
    }

    return $directives[$name];
  }

  /**
   * Assert that an image renders at the aspect ratio of its source.
   *
   * A box whose ratio differs from the source either stretches the image or,
   * for a vector, letterboxes the artwork away from the box edges.
   *
   * @code
   * Then the image ".ct-header__logo .ct-logo__image--desktop" should be rendered at its natural aspect ratio
   * @endcode
   *
   * @javascript
   */
  #[Then('the image :selector should be rendered at its natural aspect ratio')]
  public function imageAssertNaturalAspectRatio(string $selector): void {
    $script = <<<JS
      var box = {{ELEMENT}}.getBoundingClientRect();
      return [box.width, box.height, {{ELEMENT}}.naturalWidth, {{ELEMENT}}.naturalHeight];
JS;
    [$width, $height, $natural_width, $natural_height] = $this->elementExecuteJs($selector, $script);

    if ($width <= 0 || $height <= 0) {
      throw new \RuntimeException(sprintf('The image "%s" is not displayed.', $selector));
    }

    if ($natural_width <= 0 || $natural_height <= 0) {
      throw new \RuntimeException(sprintf('The image "%s" has not loaded.', $selector));
    }

    $ratio = $width / $height;
    $natural_ratio = $natural_width / $natural_height;

    if (abs($ratio - $natural_ratio) / $natural_ratio > 0.02) {
      throw new \RuntimeException(sprintf('Expected image "%s" to render at its natural aspect ratio of %.2f, but its %dx%d box has a ratio of %.2f.', $selector, $natural_ratio, $width, $height, $ratio));
    }
  }

  /**
   * Assert that an element starts at the left edge of another element.
   *
   * @code
   * Then the element ".ct-header__logo img" should start at the left edge of the element ".ct-header__middle .container"
   * @endcode
   *
   * @javascript
   */
  #[Then('the element :selector should start at the left edge of the element :reference')]
  public function elementAssertStartsAtLeftEdge(string $selector, string $reference): void {
    $reference_js = json_encode($reference, JSON_UNESCAPED_SLASHES);
    $script = <<<JS
      var reference = document.querySelector({$reference_js});
      if (!reference) {
        throw new Error('Element with selector ' + {$reference_js} + ' not found.');
      }
      return [{{ELEMENT}}.getBoundingClientRect().left, reference.getBoundingClientRect().left];
JS;
    [$left, $reference_left] = $this->elementExecuteJs($selector, $script);

    if (abs($left - $reference_left) > 1) {
      throw new \RuntimeException(sprintf('Expected element "%s" to start at the left edge of "%s" (x=%d), but it starts at x=%d.', $selector, $reference, $reference_left, $left));
    }
  }

  /**
   * Assert that the displayed child elements of an element share 1 row.
   *
   * Children on 1 row can sit at different heights under cross-axis
   * alignment, so the check looks for a horizontal band that crosses every
   * child rather than for a shared top edge.
   *
   * @code
   * Then the child elements of ".ct-header .ct-navigation__menu" should be on a single row
   * @endcode
   *
   * @javascript
   */
  #[Then('the child elements of :selector should be on a single row')]
  public function elementAssertChildrenOnSingleRow(string $selector): void {
    $script = <<<JS
      return Array.prototype.filter.call({{ELEMENT}}.children, function (child) {
        return child.getBoundingClientRect().height > 0;
      }).map(function (child) {
        var box = child.getBoundingClientRect();
        return [box.top, box.bottom];
      });
JS;
    $boxes = $this->elementExecuteJs($selector, $script);
    $tops = array_column($boxes, 0);
    $bottoms = array_column($boxes, 1);

    if ($tops === [] || $bottoms === []) {
      throw new \RuntimeException(sprintf('The element "%s" has no displayed child elements.', $selector));
    }

    $max_top = max($tops);
    $min_bottom = min($bottoms);

    if ($max_top >= $min_bottom) {
      throw new \RuntimeException(sprintf('Expected the child elements of "%s" to be on a single row, but a child starts at y=%d, at or below the bottom of another child at y=%d.', $selector, $max_top, $min_bottom));
    }
  }

  /**
   * Assert that an element is not covered by another element above it.
   *
   * @code
   * Then the element ".webform-confirmation" should not be covered by the element ".ct-header"
   * @endcode
   *
   * @javascript
   */
  #[Then('the element :selector should not be covered by the element :reference')]
  public function elementAssertNotCoveredBy(string $selector, string $reference): void {
    $reference_js = json_encode($reference, JSON_UNESCAPED_SLASHES);
    $script = <<<JS
      var reference = document.querySelector({$reference_js});
      if (!reference) {
        throw new Error('Element with selector ' + {$reference_js} + ' not found.');
      }
      return [{{ELEMENT}}.getBoundingClientRect().top, reference.getBoundingClientRect().bottom];
JS;
    [$top, $reference_bottom] = $this->elementExecuteJs($selector, $script);

    if ($top < $reference_bottom) {
      throw new \RuntimeException(sprintf('Expected element "%s" to start below "%s" (y=%d), but it starts at y=%d.', $selector, $reference, $reference_bottom, $top));
    }
  }

  /**
   * Assert the opacity of an element's background colour.
   *
   * @code
   * Then the element ".ct-header__middle" should have a background opacity of "0.92"
   * @endcode
   *
   * @javascript
   */
  #[Then('the element :selector should have a background opacity of :opacity')]
  public function elementAssertBackgroundOpacity(string $selector, string $opacity): void {
    $script = <<<JS
      return window.getComputedStyle({{ELEMENT}}).getPropertyValue('background-color');
JS;
    $color = trim((string) $this->elementExecuteJs($selector, $script));

    // Computed colours carry alpha as 'rgba(r, g, b, a)' or as
    // 'color(... / a)'.
    $alpha = 1.0;

    if ($color === 'transparent') {
      $alpha = 0.0;
    }
    elseif (preg_match('/\/\s*([\d.]+)(%?)\s*\)$/', $color, $matches) || preg_match('/^rgba\(.*,\s*([\d.]+)(%?)\s*\)$/', $color, $matches)) {
      $alpha = $matches[2] === '%' ? (float) $matches[1] / 100 : (float) $matches[1];
    }

    if (abs($alpha - (float) $opacity) > 0.005) {
      throw new \RuntimeException(sprintf('Expected element "%s" to have a background opacity of %s, but its background colour is "%s".', $selector, $opacity, $color));
    }
  }

  /**
   * Stop clicked links from leaving the page.
   *
   * The page must stay loaded for the events a click sends to be read back.
   *
   * @code
   * When I disable link navigation
   * @endcode
   *
   * @javascript
   */
  #[When('I disable link navigation')]
  public function analyticsDisableLinkNavigation(): void {
    $this->getSession()->executeScript("document.addEventListener('click', function (event) { if (event.target.closest('a[href]')) { event.preventDefault(); } });");
  }

  /**
   * Clear the local storage of the current origin.
   *
   * The browser keeps local storage between scenarios, so state a page saved
   * in one scenario is read back by the next.
   *
   * @code
   * When I clear the local storage
   * @endcode
   *
   * @javascript
   */
  #[When('I clear the local storage')]
  public function browserClearLocalStorage(): void {
    $this->getSession()->executeScript('window.localStorage.clear();');
  }

  /**
   * Assert that an analytics event was sent with the given parameters.
   *
   * Reads the events the Google tag queued on the page, so it only sees the
   * events sent to visitors the tag is configured for.
   *
   * @code
   * Then the analytics event "component_click" should have been sent with:
   *   | component | promo_card |
   *   | link_type | external   |
   * @endcode
   *
   * @javascript
   */
  #[Then('the analytics event :name should have been sent with:')]
  public function analyticsAssertEventSent(string $name, TableNode $table): void {
    $expected = [];

    foreach ($table->getRows() as [$param, $value]) {
      $expected[$param] = $value;
    }

    $events = $this->analyticsEvents($name);

    foreach ($events as $params) {
      $sent = array_map(static fn(mixed $value): string => is_scalar($value) ? (string) $value : (string) json_encode($value), $params);

      if (array_intersect_assoc($expected, $sent) === $expected) {
        return;
      }
    }

    throw new \RuntimeException(sprintf('No "%s" analytics event was sent with %s. Sent: %s', $name, json_encode($expected), json_encode($events)));
  }

  /**
   * Assert that at least 2 analytics events of a name sent 1 parameter value.
   *
   * @code
   * Then the analytics events "field_complete" should all have the same "form_id"
   * @endcode
   *
   * @javascript
   */
  #[Then('the analytics events :name should all have the same :param')]
  public function analyticsAssertEventsShareParam(string $name, string $param): void {
    $events = $this->analyticsEvents($name);
    $values = array_unique(array_map(static fn(array $params): string => (string) ($params[$param] ?? ''), $events));

    if (count($events) < 2 || count($values) !== 1 || reset($values) === '') {
      throw new \RuntimeException(sprintf('Expected at least 2 "%s" analytics events with 1 non-empty "%s". Sent: %s', $name, $param, json_encode($events)));
    }
  }

  /**
   * Read the parameters of the analytics events of a name sent so far.
   *
   * @return array<int, array<string, mixed>>
   *   The parameters of each event, oldest first.
   */
  protected function analyticsEvents(string $name): array {
    $name_js = json_encode($name);
    $script = <<<JS
      return Array.prototype.filter.call(window.dataLayer || [], function (entry) {
        return entry && entry[0] === 'event' && entry[1] === {$name_js};
      }).map(function (entry) {
        return entry[2] || {};
      });
JS;

    return (array) $this->getSession()->getDriver()->evaluateScript($script);
  }

  /**
   * Record the links of the content saved by the test process.
   *
   * The module extracts links when a request terminates. The test process
   * outlives the scenario, so this step runs the extraction on demand.
   *
   * @code
   * When the link checker records the links of the saved content
   * @endcode
   */
  #[When('the link checker records the links of the saved content')]
  public function linkcheckerRecordLinks(): void {
    // @phpstan-ignore globalDrupalDependencyInjection.useDependencyInjection
    \Drupal::service('linkchecker.extractor')->destruct();
  }

  /**
   * Check the recorded links whose URL contains a value.
   *
   * The module's Drush command and cron check every link that is due, so this
   * step limits the requests to the links a scenario created.
   *
   * @code
   * When the link checker checks the links containing "do-test-unreachable"
   * @endcode
   */
  #[When('the link checker checks the links containing :partial_url')]
  public function linkcheckerCheckLinks(string $partial_url): void {
    // @phpstan-ignore globalDrupalDependencyInjection.useDependencyInjection
    $storage = \Drupal::entityTypeManager()->getStorage('linkcheckerlink');

    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('url', $partial_url, 'CONTAINS')
      ->execute();

    if (empty($ids)) {
      throw new \RuntimeException(sprintf('No recorded link has a URL containing "%s".', $partial_url));
    }

    // @phpstan-ignore globalDrupalDependencyInjection.useDependencyInjection
    $checker = \Drupal::service('linkchecker.checker');

    foreach ($storage->loadMultiple($ids) as $link) {
      if (!$link instanceof LinkCheckerLinkInterface) {
        continue;
      }

      $checker->check($link)->wait();
    }
  }

}
