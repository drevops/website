<?php

declare(strict_types=1);

namespace Drupal\do_base\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\user\UserInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Emails the site address every time a user logs in.
 */
final class LoginEmailHook {

  public function __construct(
    protected MailManagerInterface $mailManager,
    protected ConfigFactoryInterface $configFactory,
    protected LanguageManagerInterface $languageManager,
    protected RequestStack $requestStack,
  ) {}

  /**
   * Implements hook_user_login().
   */
  #[Hook('user_login')]
  public function userLogin(UserInterface $account): void {
    $to = (string) $this->configFactory->get('system.site')->get('mail');

    $this->mailManager->mail('do_base', 'user_login', $to, $this->languageManager->getDefaultLanguage()->getId(), [
      'name' => $account->getAccountName(),
      'url' => $account->toUrl('canonical', ['absolute' => TRUE])->toString(),
      'ip' => (string) $this->requestStack->getCurrentRequest()?->getClientIp(),
      // Core shows a failed delivery to the user logging in unless this is off.
      '_error_message' => FALSE,
    ]);
  }

  /**
   * Implements hook_mail().
   */
  #[Hook('mail')]
  public function mail(string $key, array &$message, array $params): void {
    if ($key !== 'user_login') {
      return;
    }

    $message['subject'] = sprintf('%s logged in to %s', $params['name'], $this->configFactory->get('system.site')->get('name'));
    $message['body'][] = sprintf("User: %s\nIP address: %s\nAccount: %s", $params['name'], $params['ip'], $params['url']);
  }

}
