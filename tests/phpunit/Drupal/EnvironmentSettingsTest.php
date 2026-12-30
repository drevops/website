<?php

declare(strict_types=1);

namespace Drupal;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Class EnvironmentSettingsTest.
 *
 * Settings and configs within tests are sorted alphabetically.
 *
 * The main purpose of these tests is to ensure that the settings and configs
 * appear in every environment as expected.
 *
 * phpcs:disable Squiz.WhiteSpace.FunctionSpacing.Before
 * phpcs:disable Squiz.WhiteSpace.FunctionSpacing.After
 * phpcs:disable Squiz.WhiteSpace.FunctionSpacing.AfterLast
 * phpcs:disable Drupal.Classes.ClassDeclaration.CloseBraceAfterBody
 */
#[Group('drupal_settings')]
class EnvironmentSettingsTest extends SettingsTestCase {

  /**
   * Test the detection of the resulting environment type.
   */
  #[DataProvider('dataProviderEnvironmentTypeDetection')]
  public function testEnvironmentTypeDetection(array $vars, string $expected_env): void {
    $this->setEnvVars($vars);

    $this->requireSettingsFile();

    $this->assertEquals($expected_env, $this->settings['environment'], var_export($vars, TRUE));
  }

  /**
   * Data provider for testing environment type detection.
   */
  public static function dataProviderEnvironmentTypeDetection(): \Iterator {
    // The default environment type is local.
    yield [[], self::ENVIRONMENT_LOCAL];

    // CI.
    yield [
      [
        'CI' => 1,
      ],
      self::ENVIRONMENT_CI,
    ];

    // Container.
    yield [
      [
        'LOCALDEV_URL' => 'https://example-site.docker.amazee.io',
      ],
      self::ENVIRONMENT_LOCAL,
    ];

    // Lagoon.
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
      ],
      self::ENVIRONMENT_DEV,
    ];

    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'production',
      ],
      self::ENVIRONMENT_PROD,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_GIT_BRANCH' => 'main',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => 'main',
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
      ],
      self::ENVIRONMENT_PROD,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_GIT_BRANCH' => 'main',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => 'master',
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
      ],
      self::ENVIRONMENT_UAT,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_GIT_BRANCH' => 'main',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => 'production',
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
      ],
      self::ENVIRONMENT_UAT,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_GIT_BRANCH' => 'main',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => '0',
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
      ],
      self::ENVIRONMENT_UAT,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_GIT_BRANCH' => 'production',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => 'production',
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
      ],
      self::ENVIRONMENT_PROD,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_GIT_BRANCH' => 'master',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => 'production',
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
      ],
      self::ENVIRONMENT_STAGE,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_GIT_BRANCH' => 'master',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => FALSE,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
      ],
      self::ENVIRONMENT_STAGE,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_GIT_BRANCH' => 'master',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => FALSE,
        'LAGOON_ENVIRONMENT_TYPE' => 'production',
      ],
      self::ENVIRONMENT_PROD,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_GIT_BRANCH' => 'main',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => FALSE,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
      ],
      self::ENVIRONMENT_STAGE,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_GIT_BRANCH' => 'main',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => FALSE,
        'LAGOON_ENVIRONMENT_TYPE' => 'production',
      ],
      self::ENVIRONMENT_PROD,
    ];

    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'LAGOON_GIT_BRANCH' => 'release',
      ],
      self::ENVIRONMENT_DEV,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'LAGOON_GIT_BRANCH' => 'release/1.2.3',
      ],
      self::ENVIRONMENT_STAGE,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'LAGOON_GIT_BRANCH' => 'hotfix',
      ],
      self::ENVIRONMENT_DEV,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'LAGOON_GIT_BRANCH' => 'hotfix/1.2.3',
      ],
      self::ENVIRONMENT_STAGE,
    ];

    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'LAGOON_GIT_BRANCH' => FALSE,
      ],
      self::ENVIRONMENT_DEV,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => FALSE,
      ],
      self::ENVIRONMENT_DEV,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'LAGOON_GIT_BRANCH' => FALSE,
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => FALSE,
      ],
      self::ENVIRONMENT_DEV,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'LAGOON_GIT_BRANCH' => 'somebranch',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => FALSE,
      ],
      self::ENVIRONMENT_DEV,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'LAGOON_GIT_BRANCH' => FALSE,
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => 'otherbranch',
      ],
      self::ENVIRONMENT_DEV,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'LAGOON_GIT_BRANCH' => 'somebranch',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => 'otherbranch',
      ],
      self::ENVIRONMENT_DEV,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'LAGOON_GIT_BRANCH' => '',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => '',
      ],
      self::ENVIRONMENT_DEV,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
        'LAGOON_GIT_BRANCH' => 'mainbranch',
        'VORTEX_LAGOON_PRODUCTION_BRANCH' => 'mainbranch',
      ],
      self::ENVIRONMENT_PROD,
    ];
    yield [
      [
        'LAGOON_KUBERNETES' => 1,
        'LAGOON_ENVIRONMENT_TYPE' => 'development',
      ],
      self::ENVIRONMENT_DEV,
    ];
  }

  /**
   * Test settings without any environment overrides.
   */
  public function testEnvironmentNoOverrides(): void {
    $this->setEnvVars([
      'ENVIRONMENT_TYPE' => self::ENVIRONMENT_SUT,
    ]);

    $this->requireSettingsFile();

    $config['cloudflare.settings']['valid_credentials'] = FALSE;
    $config['environment_indicator.indicator']['bg_color'] = '#006600';
    $config['environment_indicator.indicator']['fg_color'] = '#ffffff';
    $config['environment_indicator.indicator']['name'] = self::ENVIRONMENT_SUT;
    $config['environment_indicator.settings']['favicon'] = TRUE;
    $config['environment_indicator.settings']['toolbar_integration'] = [TRUE];
    $config['robotstxt.settings']['content'] = "User-agent: *\nDisallow: /";
    $config['shield.settings']['shield_enable'] = TRUE;
    $config['system.performance']['cache']['page']['max_age'] = 900;
    $config['testmode.settings']['views_node'] = ['content', 'civictheme_automated_list'];
    $config['reroute_email.settings']['enable'] = TRUE;
    $config['reroute_email.settings']['address'] = 'webmaster@drevops.com';
    $config['reroute_email.settings']['allowed'] = '*@drevops.com';
    $config['purge.plugins']['processors'] = [['plugin_id' => 'cron', 'status' => FALSE]];
    $config['purge.plugins']['queuers'] = [['plugin_id' => 'coretags', 'status' => FALSE]];
    $config['purge_control.settings']['disable_purge'] = TRUE;
    $config['purge_control.settings']['purge_auto_control'] = FALSE;
    $this->assertConfig($config);

    $settings['auto_create_htaccess'] = FALSE;
    $settings['config_exclude_modules'] = ['devel', 'do_generated_content', 'generated_content', 'purge_control', 'reroute_email', 'sdc_devel', 'testmode'];
    $settings['container_yamls'][0] = $this->app_root . '/' . $this->site_path . '/services.yml';
    $settings['entity_update_batch_size'] = 50;
    $settings['environment'] = self::ENVIRONMENT_SUT;
    $settings['fast404_allow_anon_imagecache'] = TRUE;
    $settings['fast404_exts'] = '/^(?!\/robots)^(?!\/system\/files).*\.(txt|png|gif|jpe?g|css|js|ico|swf|flv|cgi|bat|pl|dll|exe|asp)$/i';
    $settings['fast404_html'] = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML+RDFa 1.0//EN" "http://www.w3.org/MarkUp/DTD/xhtml-rdfa-1.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL "@path" was not found on this server.</p></body></html>';
    $settings['fast404_path_check'] = FALSE;
    $settings['fast404_respect_redirect'] = FALSE;
    $settings['fast404_url_whitelisting'] = TRUE;
    $settings['fast404_whitelist'] = [
      'index.php',
      'rss.xml',
      'cron.php',
      'xmlrpc.php',
    ];
    $settings['file_public_path'] = 'sites/default/files';
    $settings['file_private_path'] = 'sites/default/files/private';
    $settings['file_temp_path'] = '/tmp';
    $settings['file_scan_ignore_directories'] = [
      'node_modules',
      'bower_components',
    ];
    $settings['config_sync_directory'] = '../config/default';
    $settings['hash_salt'] = self::HASH_SALT;
    $settings['maintenance_theme'] = 'claro';
    $settings['core_admin_theme_use_sticky_action_buttons'] = 'always';
    $settings['trusted_host_patterns'] = [
      '^localhost$',
    ];
    $settings['xmlsitemap_base_url'] = 'https://www.drevops.com';
    $this->assertSettings($settings);
  }

  /**
   * Test environment variable overrides.
   */
  public function testEnvironmentOverrides(): void {
    $this->setEnvVars([
      'ENVIRONMENT_TYPE' => self::ENVIRONMENT_SUT,
      // Database configuration.
      'DATABASE_NAME' => 'custom_db',
      'DATABASE_USERNAME' => 'custom_user',
      'DATABASE_PASSWORD' => 'custom_pass',
      'DATABASE_HOST' => 'custom_host',
      'DATABASE_PORT' => '5432',
      'DATABASE_CHARSET' => 'utf8',
      'DATABASE_COLLATION' => 'utf8_general_ci',
      // General Drupal settings.
      'DRUPAL_CONFIG_PATH' => 'custom_config',
      'DRUPAL_PUBLIC_FILES' => 'custom_public',
      'DRUPAL_PRIVATE_FILES' => 'custom_private',
      'DRUPAL_TEMPORARY_FILES' => 'custom_temp',
      'DRUPAL_HASH_SALT' => 'custom_hash_salt',
      'DRUPAL_TIMEZONE' => 'Australia/Melbourne',
      'DRUPAL_MAINTENANCE_THEME' => 'custom_theme',
      // Performance settings.
      'DRUPAL_CACHE_PAGE_MAX_AGE' => '1800',
    ]);

    $this->requireSettingsFile();

    // Verify database settings.
    $databases['default']['default']['database'] = 'custom_db';
    $databases['default']['default']['username'] = 'custom_user';
    $databases['default']['default']['password'] = 'custom_pass';
    $databases['default']['default']['host'] = 'custom_host';
    $databases['default']['default']['port'] = '5432';
    $databases['default']['default']['charset'] = 'utf8';
    $databases['default']['default']['collation'] = 'utf8_general_ci';
    $databases['default']['default']['driver'] = 'mysql';
    $databases['default']['default']['prefix'] = '';
    $this->assertEquals($databases, $this->databases);

    // Verify key config overrides.
    $config['cloudflare.settings']['valid_credentials'] = FALSE;
    $config['environment_indicator.indicator']['bg_color'] = '#006600';
    $config['environment_indicator.indicator']['fg_color'] = '#ffffff';
    $config['environment_indicator.indicator']['name'] = self::ENVIRONMENT_SUT;
    $config['environment_indicator.settings']['favicon'] = TRUE;
    $config['environment_indicator.settings']['toolbar_integration'] = [TRUE];
    $config['robotstxt.settings']['content'] = "User-agent: *\nDisallow: /";
    $config['shield.settings']['shield_enable'] = TRUE;
    $config['system.performance']['cache']['page']['max_age'] = 1800;
    $config['testmode.settings']['views_node'] = ['content', 'civictheme_automated_list'];
    $config['reroute_email.settings']['enable'] = TRUE;
    $config['reroute_email.settings']['address'] = 'webmaster@drevops.com';
    $config['reroute_email.settings']['allowed'] = '*@drevops.com';
    $config['purge.plugins']['processors'] = [['plugin_id' => 'cron', 'status' => FALSE]];
    $config['purge.plugins']['queuers'] = [['plugin_id' => 'coretags', 'status' => FALSE]];
    $config['purge_control.settings']['disable_purge'] = TRUE;
    $config['purge_control.settings']['purge_auto_control'] = FALSE;
    $this->assertConfig($config);

    // Verify settings overrides.
    $settings['auto_create_htaccess'] = FALSE;
    $settings['config_exclude_modules'] = ['devel', 'do_generated_content', 'generated_content', 'purge_control', 'reroute_email', 'sdc_devel', 'testmode'];
    $settings['config_sync_directory'] = 'custom_config';
    $settings['container_yamls'][0] = $this->app_root . '/' . $this->site_path . '/services.yml';
    $settings['entity_update_batch_size'] = 50;
    $settings['environment'] = self::ENVIRONMENT_SUT;
    $settings['fast404_allow_anon_imagecache'] = TRUE;
    $settings['fast404_exts'] = '/^(?!\/robots)^(?!\/system\/files).*\.(txt|png|gif|jpe?g|css|js|ico|swf|flv|cgi|bat|pl|dll|exe|asp)$/i';
    $settings['fast404_html'] = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML+RDFa 1.0//EN" "http://www.w3.org/MarkUp/DTD/xhtml-rdfa-1.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL "@path" was not found on this server.</p></body></html>';
    $settings['fast404_path_check'] = FALSE;
    $settings['fast404_respect_redirect'] = FALSE;
    $settings['fast404_url_whitelisting'] = TRUE;
    $settings['fast404_whitelist'] = [
      'index.php',
      'rss.xml',
      'cron.php',
      'xmlrpc.php',
    ];
    $settings['file_public_path'] = 'custom_public';
    $settings['file_private_path'] = 'custom_private';
    $settings['file_temp_path'] = 'custom_temp';
    $settings['file_scan_ignore_directories'] = [
      'node_modules',
      'bower_components',
    ];
    $settings['hash_salt'] = 'custom_hash_salt';
    $settings['maintenance_theme'] = 'custom_theme';
    $settings['core_admin_theme_use_sticky_action_buttons'] = 'always';
    $settings['trusted_host_patterns'] = [
      '^localhost$',
    ];

    $settings['xmlsitemap_base_url'] = 'https://www.drevops.com';
    $this->assertSettings($settings);
  }

  /**
   * Test the hash salt resolution.
   */
  #[DataProvider('dataProviderHashSalt')]
  public function testHashSalt(array $vars, string $expected): void {
    $this->setEnvVars($vars);

    $this->requireSettingsFile();

    $this->assertSame($expected, $this->settings['hash_salt']);
  }

  /**
   * Data provider for testHashSalt().
   */
  public static function dataProviderHashSalt(): \Iterator {
    yield 'local, not set' => [['DRUPAL_HASH_SALT' => NULL], hash('sha256', 'localhost')];
    yield 'local, empty' => [['DRUPAL_HASH_SALT' => ''], hash('sha256', 'localhost')];
    yield 'local, not set, custom database host' => [['DRUPAL_HASH_SALT' => NULL, 'DATABASE_HOST' => 'custom_host'], hash('sha256', 'custom_host')];
    yield 'local, set' => [['ENVIRONMENT_TYPE' => self::ENVIRONMENT_LOCAL, 'DRUPAL_HASH_SALT' => 'custom_hash_salt'], 'custom_hash_salt'];
    yield 'ci, not set' => [['CI' => 1, 'DRUPAL_HASH_SALT' => NULL], hash('sha256', 'localhost')];
    yield 'ci, set' => [['CI' => 1, 'DRUPAL_HASH_SALT' => 'custom_hash_salt'], 'custom_hash_salt'];
    yield 'dev, set' => [['ENVIRONMENT_TYPE' => self::ENVIRONMENT_DEV, 'DRUPAL_HASH_SALT' => 'custom_hash_salt'], 'custom_hash_salt'];
    yield 'stage, set' => [['ENVIRONMENT_TYPE' => self::ENVIRONMENT_STAGE, 'DRUPAL_HASH_SALT' => 'custom_hash_salt'], 'custom_hash_salt'];
    yield 'prod, set' => [['ENVIRONMENT_TYPE' => self::ENVIRONMENT_PROD, 'DRUPAL_HASH_SALT' => 'custom_hash_salt'], 'custom_hash_salt'];
    yield 'custom environment type, set' => [['ENVIRONMENT_TYPE' => self::ENVIRONMENT_SUT, 'DRUPAL_HASH_SALT' => 'custom_hash_salt'], 'custom_hash_salt'];
  }

  /**
   * Test that a missing hash salt stops non-local and non-CI environments.
   */
  #[DataProvider('dataProviderHashSaltMissing')]
  public function testHashSaltMissing(array $vars, string $expected_environment): void {
    $this->setEnvVars($vars);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('DRUPAL_HASH_SALT is not set. Set a unique, long, random value for the "%s" environment.', $expected_environment));

    $this->requireSettingsFile();
  }

  /**
   * Data provider for testHashSaltMissing().
   */
  public static function dataProviderHashSaltMissing(): \Iterator {
    yield 'dev, not set' => [['ENVIRONMENT_TYPE' => self::ENVIRONMENT_DEV, 'DRUPAL_HASH_SALT' => NULL], self::ENVIRONMENT_DEV];
    yield 'stage, not set' => [['ENVIRONMENT_TYPE' => self::ENVIRONMENT_STAGE, 'DRUPAL_HASH_SALT' => NULL], self::ENVIRONMENT_STAGE];
    yield 'prod, not set' => [['ENVIRONMENT_TYPE' => self::ENVIRONMENT_PROD, 'DRUPAL_HASH_SALT' => NULL], self::ENVIRONMENT_PROD];
    yield 'prod, empty' => [['ENVIRONMENT_TYPE' => self::ENVIRONMENT_PROD, 'DRUPAL_HASH_SALT' => ''], self::ENVIRONMENT_PROD];
    yield 'custom environment type, not set' => [['ENVIRONMENT_TYPE' => self::ENVIRONMENT_SUT, 'DRUPAL_HASH_SALT' => NULL], self::ENVIRONMENT_SUT];
    yield 'ci overridden to prod, not set' => [['CI' => 1, 'ENVIRONMENT_TYPE' => self::ENVIRONMENT_PROD, 'DRUPAL_HASH_SALT' => NULL], self::ENVIRONMENT_PROD];
    yield 'lagoon production, not set' => [['LAGOON_KUBERNETES' => 1, 'LAGOON_ENVIRONMENT_TYPE' => 'production', 'DRUPAL_HASH_SALT' => NULL], self::ENVIRONMENT_PROD];
    yield 'lagoon development, not set' => [['LAGOON_KUBERNETES' => 1, 'LAGOON_ENVIRONMENT_TYPE' => 'development', 'DRUPAL_HASH_SALT' => NULL], self::ENVIRONMENT_DEV];
  }

  /**
   * Test that the Gemini API key is injected from the environment variable.
   */
  public function testGeminiProviderApiKey(): void {
    $this->setEnvVars([
      'ENVIRONMENT_TYPE' => self::ENVIRONMENT_SUT,
      'DRUPAL_AI_PROVIDER_GEMINI_API_KEY' => 'test_gemini_api_key',
    ]);

    $this->requireSettingsFile();

    $config['key.key.gemini']['key_provider_settings']['key_value'] = 'test_gemini_api_key';
    $this->assertConfigContains($config);
  }

  /**
   * Test that the Gemini API key is not injected when the variable is unset.
   */
  public function testGeminiProviderApiKeyNotSet(): void {
    $this->setEnvVars([
      'ENVIRONMENT_TYPE' => self::ENVIRONMENT_SUT,
      'DRUPAL_AI_PROVIDER_GEMINI_API_KEY' => FALSE,
    ]);

    $this->requireSettingsFile();

    $config['key.key.gemini']['key_provider_settings']['key_value'] = 'test_gemini_api_key';
    $this->assertConfigNotContains($config);
  }

  /**
   * Test per-environment settings for Local environment.
   */
  public function testEnvironmentLocal(): void {
    $this->setEnvVars([
      'ENVIRONMENT_TYPE' => self::ENVIRONMENT_LOCAL,
    ]);

    $this->requireSettingsFile();

    $config['automated_cron.settings']['interval'] = 0;
    $config['cloudflare.settings']['bypass_host'] = 'localhost';
    $config['cloudflare.settings']['valid_credentials'] = FALSE;
    $config['config_split.config_split.local']['status'] = TRUE;
    $config['environment_indicator.indicator']['bg_color'] = '#006600';
    $config['environment_indicator.indicator']['fg_color'] = '#ffffff';
    $config['environment_indicator.indicator']['name'] = self::ENVIRONMENT_LOCAL;
    $config['environment_indicator.settings']['favicon'] = TRUE;
    $config['environment_indicator.settings']['toolbar_integration'] = [TRUE];
    $config['robotstxt.settings']['content'] = "User-agent: *\nDisallow: /";
    $config['shield.settings']['shield_enable'] = FALSE;
    $config['system.logging']['error_level'] = 'all';
    $config['system.performance']['cache']['page']['max_age'] = 900;
    $config['csp.settings']['enforce']['directives']['upgrade-insecure-requests'] = FALSE;
    $config['seckit.settings']['seckit_xss']['csp']['checkbox'] = FALSE;
    $config['seckit.settings']['seckit_xss']['csp']['upgrade-req'] = FALSE;
    $config['testmode.settings']['views_node'] = ['content', 'civictheme_automated_list'];
    $config['reroute_email.settings']['enable'] = FALSE;
    $config['reroute_email.settings']['address'] = 'webmaster@drevops.com';
    $config['reroute_email.settings']['allowed'] = '*@drevops.com';
    $config['purge.plugins']['processors'] = [['plugin_id' => 'cron', 'status' => FALSE]];
    $config['purge.plugins']['queuers'] = [['plugin_id' => 'coretags', 'status' => FALSE]];
    $config['purge_control.settings']['disable_purge'] = TRUE;
    $config['purge_control.settings']['purge_auto_control'] = FALSE;
    $this->assertConfig($config);

    $settings['auto_create_htaccess'] = FALSE;
    $settings['config_exclude_modules'] = ['devel', 'do_generated_content', 'generated_content', 'purge_control', 'reroute_email', 'sdc_devel', 'testmode'];
    $settings['container_yamls'][0] = $this->app_root . '/' . $this->site_path . '/services.yml';
    $settings['disable_captcha'] = TRUE;
    $settings['entity_update_batch_size'] = 50;
    $settings['environment'] = self::ENVIRONMENT_LOCAL;
    $settings['fast404_allow_anon_imagecache'] = TRUE;
    $settings['fast404_exts'] = '/^(?!\/robots)^(?!\/system\/files).*\.(txt|png|gif|jpe?g|css|js|ico|swf|flv|cgi|bat|pl|dll|exe|asp)$/i';
    $settings['fast404_html'] = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML+RDFa 1.0//EN" "http://www.w3.org/MarkUp/DTD/xhtml-rdfa-1.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL "@path" was not found on this server.</p></body></html>';
    $settings['fast404_path_check'] = FALSE;
    $settings['fast404_respect_redirect'] = FALSE;
    $settings['fast404_url_whitelisting'] = TRUE;
    $settings['fast404_whitelist'] = [
      'index.php',
      'rss.xml',
      'cron.php',
      'xmlrpc.php',
    ];
    $settings['file_public_path'] = 'sites/default/files';
    $settings['file_private_path'] = 'sites/default/files/private';
    $settings['file_temp_path'] = '/tmp';
    $settings['file_scan_ignore_directories'] = [
      'node_modules',
      'bower_components',
    ];
    $settings['config_sync_directory'] = '../config/default';
    $settings['hash_salt'] = self::HASH_SALT;
    $settings['maintenance_theme'] = 'claro';
    $settings['core_admin_theme_use_sticky_action_buttons'] = 'always';
    $settings['skip_permissions_hardening'] = TRUE;
    $settings['trusted_host_patterns'] = [
      '^localhost$',
    ];
    $settings['xmlsitemap_base_url'] = 'https://www.drevops.com';
    $this->assertSettings($settings);
  }

  /**
   * Test per-environment settings for Local with container provider.
   */
  public function testEnvironmentLocalContainer(): void {
    $this->setEnvVars([
      'LOCALDEV_URL' => 'https://example-site.docker.amazee.io',
    ]);

    $this->requireSettingsFile();

    $config['automated_cron.settings']['interval'] = 0;
    $config['cloudflare.settings']['bypass_host'] = 'https://example-site.docker.amazee.io';
    $config['cloudflare.settings']['valid_credentials'] = FALSE;
    $config['config_split.config_split.local']['status'] = TRUE;
    $config['environment_indicator.indicator']['bg_color'] = '#006600';
    $config['environment_indicator.indicator']['fg_color'] = '#ffffff';
    $config['environment_indicator.indicator']['name'] = self::ENVIRONMENT_LOCAL;
    $config['environment_indicator.settings']['favicon'] = TRUE;
    $config['environment_indicator.settings']['toolbar_integration'] = [TRUE];
    $config['robotstxt.settings']['content'] = "User-agent: *\nDisallow: /";
    $config['shield.settings']['shield_enable'] = FALSE;
    $config['system.logging']['error_level'] = 'all';
    $config['system.performance']['cache']['page']['max_age'] = 900;
    $config['csp.settings']['enforce']['directives']['upgrade-insecure-requests'] = FALSE;
    $config['seckit.settings']['seckit_xss']['csp']['checkbox'] = FALSE;
    $config['seckit.settings']['seckit_xss']['csp']['upgrade-req'] = FALSE;
    $config['testmode.settings']['views_node'] = ['content', 'civictheme_automated_list'];
    $config['reroute_email.settings']['enable'] = FALSE;
    $config['reroute_email.settings']['address'] = 'webmaster@drevops.com';
    $config['reroute_email.settings']['allowed'] = '*@drevops.com';
    $config['purge.plugins']['processors'] = [['plugin_id' => 'cron', 'status' => FALSE]];
    $config['purge.plugins']['queuers'] = [['plugin_id' => 'coretags', 'status' => FALSE]];
    $config['purge_control.settings']['disable_purge'] = TRUE;
    $config['purge_control.settings']['purge_auto_control'] = FALSE;
    $this->assertConfig($config);

    $settings['auto_create_htaccess'] = FALSE;
    $settings['config_exclude_modules'] = ['devel', 'do_generated_content', 'generated_content', 'purge_control', 'reroute_email', 'sdc_devel', 'testmode'];
    $settings['container_yamls'][0] = $this->app_root . '/' . $this->site_path . '/services.yml';
    $settings['disable_captcha'] = TRUE;
    $settings['entity_update_batch_size'] = 50;
    $settings['environment'] = self::ENVIRONMENT_LOCAL;
    $settings['fast404_allow_anon_imagecache'] = TRUE;
    $settings['fast404_exts'] = '/^(?!\/robots)^(?!\/system\/files).*\.(txt|png|gif|jpe?g|css|js|ico|swf|flv|cgi|bat|pl|dll|exe|asp)$/i';
    $settings['fast404_html'] = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML+RDFa 1.0//EN" "http://www.w3.org/MarkUp/DTD/xhtml-rdfa-1.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL "@path" was not found on this server.</p></body></html>';
    $settings['fast404_path_check'] = FALSE;
    $settings['fast404_respect_redirect'] = FALSE;
    $settings['fast404_url_whitelisting'] = TRUE;
    $settings['fast404_whitelist'] = [
      'index.php',
      'rss.xml',
      'cron.php',
      'xmlrpc.php',
    ];
    $settings['file_public_path'] = 'sites/default/files';
    $settings['file_private_path'] = 'sites/default/files/private';
    $settings['file_temp_path'] = '/tmp';
    $settings['file_scan_ignore_directories'] = [
      'node_modules',
      'bower_components',
    ];
    $settings['config_sync_directory'] = '../config/default';
    $settings['hash_salt'] = self::HASH_SALT;
    $settings['maintenance_theme'] = 'claro';
    $settings['core_admin_theme_use_sticky_action_buttons'] = 'always';
    $settings['skip_permissions_hardening'] = TRUE;
    $settings['trusted_host_patterns'] = [
      '^localhost$',
      '^example\-site\.docker\.amazee\.io$',
      '^nginx$',
    ];
    $settings['xmlsitemap_base_url'] = 'https://www.drevops.com';
    $this->assertSettings($settings);
  }

  /**
   * Test that every local development URL becomes its own trusted host pattern.
   */
  public function testEnvironmentLocalContainerMultipleUrls(): void {
    $this->setEnvVars([
      'LOCALDEV_URL' => 'https://example-site.docker.amazee.io , http://second-site.docker.amazee.io,',
    ]);

    $this->requireSettingsFile();

    $this->assertSettingsContains([
      'trusted_host_patterns' => [
        '^localhost$',
        '^example\-site\.docker\.amazee\.io$',
        '^second\-site\.docker\.amazee\.io$',
        '^nginx$',
      ],
    ]);
  }

  /**
   * Test per-environment settings for GitHub Actions.
   */
  public function testEnvironmentGha(): void {
    $this->setEnvVars([
      'CI' => TRUE,
    ]);

    $this->requireSettingsFile();

    $config['automated_cron.settings']['interval'] = 0;
    $config['cloudflare.settings']['bypass_host'] = 'localhost';
    $config['cloudflare.settings']['valid_credentials'] = FALSE;
    $config['config_split.config_split.ci']['status'] = TRUE;
    $config['environment_indicator.indicator']['bg_color'] = '#006600';
    $config['environment_indicator.indicator']['fg_color'] = '#ffffff';
    $config['environment_indicator.indicator']['name'] = self::ENVIRONMENT_CI;
    $config['environment_indicator.settings']['favicon'] = TRUE;
    $config['environment_indicator.settings']['toolbar_integration'] = [TRUE];
    $config['robotstxt.settings']['content'] = "User-agent: *\nDisallow: /";
    $config['shield.settings']['shield_enable'] = FALSE;
    $config['system.logging']['error_level'] = 'all';
    $config['system.mail']['interface']['default'] = 'test_mail_collector';
    $config['system.performance']['cache']['page']['max_age'] = 900;
    $config['csp.settings']['enforce']['directives']['upgrade-insecure-requests'] = FALSE;
    $config['seckit.settings']['seckit_xss']['csp']['checkbox'] = FALSE;
    $config['seckit.settings']['seckit_xss']['csp']['upgrade-req'] = FALSE;
    $config['testmode.settings']['views_node'] = ['content', 'civictheme_automated_list'];
    $config['reroute_email.settings']['enable'] = FALSE;
    $config['reroute_email.settings']['address'] = 'webmaster@drevops.com';
    $config['reroute_email.settings']['allowed'] = '*@drevops.com';
    $config['purge.plugins']['processors'] = [['plugin_id' => 'cron', 'status' => FALSE]];
    $config['purge.plugins']['queuers'] = [['plugin_id' => 'coretags', 'status' => FALSE]];
    $config['purge_control.settings']['disable_purge'] = TRUE;
    $config['purge_control.settings']['purge_auto_control'] = FALSE;
    $this->assertConfig($config);

    $settings['auto_create_htaccess'] = FALSE;
    $settings['config_exclude_modules'] = ['devel', 'do_generated_content', 'generated_content', 'purge_control', 'reroute_email', 'sdc_devel', 'testmode'];
    $settings['container_yamls'][0] = $this->app_root . '/' . $this->site_path . '/services.yml';
    $settings['disable_captcha'] = TRUE;
    $settings['entity_update_batch_size'] = 50;
    $settings['environment'] = self::ENVIRONMENT_CI;
    $settings['fast404_allow_anon_imagecache'] = TRUE;
    $settings['fast404_exts'] = '/^(?!\/robots)^(?!\/system\/files).*\.(txt|png|gif|jpe?g|css|js|ico|swf|flv|cgi|bat|pl|dll|exe|asp)$/i';
    $settings['fast404_html'] = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML+RDFa 1.0//EN" "http://www.w3.org/MarkUp/DTD/xhtml-rdfa-1.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL "@path" was not found on this server.</p></body></html>';
    $settings['fast404_path_check'] = FALSE;
    $settings['fast404_respect_redirect'] = FALSE;
    $settings['fast404_url_whitelisting'] = TRUE;
    $settings['fast404_whitelist'] = [
      'index.php',
      'rss.xml',
      'cron.php',
      'xmlrpc.php',
    ];
    $settings['file_public_path'] = 'sites/default/files';
    $settings['file_private_path'] = 'sites/default/files/private';
    $settings['file_temp_path'] = '/tmp';
    $settings['file_scan_ignore_directories'] = [
      'node_modules',
      'bower_components',
    ];
    $settings['hash_salt'] = self::HASH_SALT;
    $settings['maintenance_theme'] = 'claro';
    $settings['core_admin_theme_use_sticky_action_buttons'] = 'always';
    $settings['skip_permissions_hardening'] = TRUE;
    $settings['config_sync_directory'] = '../config/default';
    $settings['trusted_host_patterns'] = [
      '^localhost$',
    ];
    $settings['xmlsitemap_base_url'] = 'https://www.drevops.com';
    $this->assertSettings($settings);
  }

  /**
   * Test trusted host patterns for container provider URLs without a scheme.
   */
  public function testEnvironmentLocalContainerSchemelessUrls(): void {
    $this->setEnvVars([
      'LOCALDEV_URL' => 'Example-Site.docker.amazee.io:8080 , second-site.docker.amazee.io/subpath',
    ]);

    $this->requireSettingsFile();

    $this->assertSettingsContains([
      'trusted_host_patterns' => [
        '^localhost$',
        '^example\-site\.docker\.amazee\.io$',
        '^second\-site\.docker\.amazee\.io$',
        '^nginx$',
      ],
    ]);
  }

  /**
   * Test per-environment settings for preview environment.
   */
  public function testEnvironmentLagoonPreview(): void {
    $this->setEnvVars([
      'LAGOON_KUBERNETES' => 1,
      'LAGOON_ENVIRONMENT_TYPE' => 'development',
      'LAGOON_ROUTES' => 'http://example1.com,https://example2/com',
      'LAGOON_PROJECT' => 'test_project',
      'LAGOON_GIT_BRANCH' => 'test_branch',
      'LAGOON_GIT_SAFE_BRANCH' => 'test_branch',
    ]);

    $this->requireSettingsFile();

    $config['cloudflare.settings']['valid_credentials'] = FALSE;
    $config['config_split.config_split.dev']['status'] = TRUE;
    $config['environment_indicator.indicator']['bg_color'] = '#4caf50';
    $config['environment_indicator.indicator']['fg_color'] = '#000000';
    $config['environment_indicator.indicator']['name'] = self::ENVIRONMENT_DEV;
    $config['environment_indicator.settings']['favicon'] = TRUE;
    $config['environment_indicator.settings']['toolbar_integration'] = [TRUE];
    $config['robotstxt.settings']['content'] = "User-agent: *\nDisallow: /";
    $config['shield.settings']['shield_enable'] = TRUE;
    $config['system.performance']['cache']['page']['max_age'] = 900;
    $config['testmode.settings']['views_node'] = ['content', 'civictheme_automated_list'];
    $config['reroute_email.settings']['enable'] = TRUE;
    $config['reroute_email.settings']['address'] = 'webmaster@drevops.com';
    $config['reroute_email.settings']['allowed'] = '*@drevops.com';
    $config['purge.plugins']['processors'] = [['plugin_id' => 'cron', 'status' => FALSE]];
    $config['purge.plugins']['queuers'] = [['plugin_id' => 'coretags', 'status' => FALSE]];
    $config['purge_control.settings']['disable_purge'] = TRUE;
    $config['purge_control.settings']['purge_auto_control'] = FALSE;
    $this->assertConfig($config);

    $settings['auto_create_htaccess'] = FALSE;
    $settings['cache_prefix']['default'] = 'test_project_test_branch';
    $settings['config_exclude_modules'] = ['devel', 'do_generated_content', 'generated_content', 'purge_control', 'reroute_email', 'sdc_devel', 'testmode'];
    $settings['config_sync_directory'] = '../config/default';
    $settings['container_yamls'][0] = $this->app_root . '/' . $this->site_path . '/services.yml';
    $settings['entity_update_batch_size'] = 50;
    $settings['environment'] = self::ENVIRONMENT_DEV;
    $settings['fast404_allow_anon_imagecache'] = TRUE;
    $settings['fast404_exts'] = '/^(?!\/robots)^(?!\/system\/files).*\.(txt|png|gif|jpe?g|css|js|ico|swf|flv|cgi|bat|pl|dll|exe|asp)$/i';
    $settings['fast404_html'] = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML+RDFa 1.0//EN" "http://www.w3.org/MarkUp/DTD/xhtml-rdfa-1.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL "@path" was not found on this server.</p></body></html>';
    $settings['fast404_path_check'] = FALSE;
    $settings['fast404_respect_redirect'] = FALSE;
    $settings['fast404_url_whitelisting'] = TRUE;
    $settings['fast404_whitelist'] = [
      'index.php',
      'rss.xml',
      'cron.php',
      'xmlrpc.php',
    ];
    $settings['file_public_path'] = 'sites/default/files';
    $settings['file_private_path'] = 'sites/default/files/private';
    $settings['file_temp_path'] = '/tmp';
    $settings['file_scan_ignore_directories'] = [
      'node_modules',
      'bower_components',
    ];
    $settings['hash_salt'] = self::HASH_SALT;
    $settings['maintenance_theme'] = 'claro';
    $settings['core_admin_theme_use_sticky_action_buttons'] = 'always';
    $settings['trusted_host_patterns'] = [
      '^localhost$',
      '^nginx\-php$',
      '^example1\.com$',
      '^example2$',
    ];
    $settings['xmlsitemap_base_url'] = 'https://www.drevops.com';
    $this->assertSettings($settings);
  }

  /**
   * Test per-environment settings for Dev environment.
   */
  public function testEnvironmentLagoonDev(): void {
    $this->setEnvVars([
      'LAGOON_KUBERNETES' => 1,
      'LAGOON_ENVIRONMENT_TYPE' => 'development',
      'LAGOON_ROUTES' => 'http://example1.com,https://example2/com',
      'LAGOON_PROJECT' => 'test_project',
      'LAGOON_GIT_BRANCH' => 'develop',
      'LAGOON_GIT_SAFE_BRANCH' => 'develop',
    ]);

    $this->requireSettingsFile();

    $config['cloudflare.settings']['valid_credentials'] = FALSE;
    $config['config_split.config_split.dev']['status'] = TRUE;
    $config['environment_indicator.indicator']['bg_color'] = '#4caf50';
    $config['environment_indicator.indicator']['fg_color'] = '#000000';
    $config['environment_indicator.indicator']['name'] = self::ENVIRONMENT_DEV;
    $config['environment_indicator.settings']['favicon'] = TRUE;
    $config['environment_indicator.settings']['toolbar_integration'] = [TRUE];
    $config['robotstxt.settings']['content'] = "User-agent: *\nDisallow: /";
    $config['shield.settings']['shield_enable'] = TRUE;
    $config['system.performance']['cache']['page']['max_age'] = 900;
    $config['testmode.settings']['views_node'] = ['content', 'civictheme_automated_list'];
    $config['reroute_email.settings']['enable'] = TRUE;
    $config['reroute_email.settings']['address'] = 'webmaster@drevops.com';
    $config['reroute_email.settings']['allowed'] = '*@drevops.com';
    $config['purge.plugins']['processors'] = [['plugin_id' => 'cron', 'status' => FALSE]];
    $config['purge.plugins']['queuers'] = [['plugin_id' => 'coretags', 'status' => FALSE]];
    $config['purge_control.settings']['disable_purge'] = TRUE;
    $config['purge_control.settings']['purge_auto_control'] = FALSE;
    $this->assertConfig($config);

    $settings['auto_create_htaccess'] = FALSE;
    $settings['cache_prefix']['default'] = 'test_project_develop';
    $settings['config_exclude_modules'] = ['devel', 'do_generated_content', 'generated_content', 'purge_control', 'reroute_email', 'sdc_devel', 'testmode'];
    $settings['config_sync_directory'] = '../config/default';
    $settings['container_yamls'][0] = $this->app_root . '/' . $this->site_path . '/services.yml';
    $settings['entity_update_batch_size'] = 50;
    $settings['environment'] = self::ENVIRONMENT_DEV;
    $settings['fast404_allow_anon_imagecache'] = TRUE;
    $settings['fast404_exts'] = '/^(?!\/robots)^(?!\/system\/files).*\.(txt|png|gif|jpe?g|css|js|ico|swf|flv|cgi|bat|pl|dll|exe|asp)$/i';
    $settings['fast404_html'] = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML+RDFa 1.0//EN" "http://www.w3.org/MarkUp/DTD/xhtml-rdfa-1.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL "@path" was not found on this server.</p></body></html>';
    $settings['fast404_path_check'] = FALSE;
    $settings['fast404_respect_redirect'] = FALSE;
    $settings['fast404_url_whitelisting'] = TRUE;
    $settings['fast404_whitelist'] = [
      'index.php',
      'rss.xml',
      'cron.php',
      'xmlrpc.php',
    ];
    $settings['file_public_path'] = 'sites/default/files';
    $settings['file_private_path'] = 'sites/default/files/private';
    $settings['file_temp_path'] = '/tmp';
    $settings['file_scan_ignore_directories'] = [
      'node_modules',
      'bower_components',
    ];
    $settings['hash_salt'] = self::HASH_SALT;
    $settings['maintenance_theme'] = 'claro';
    $settings['core_admin_theme_use_sticky_action_buttons'] = 'always';
    $settings['trusted_host_patterns'] = [
      '^localhost$',
      '^nginx\-php$',
      '^example1\.com$',
      '^example2$',
    ];
    $settings['xmlsitemap_base_url'] = 'https://www.drevops.com';
    $this->assertSettings($settings);
  }

  /**
   * Test per-environment settings for Test environment.
   */
  public function testEnvironmentLagoonTest(): void {
    $this->setEnvVars([
      'LAGOON_KUBERNETES' => 1,
      'LAGOON_ENVIRONMENT_TYPE' => 'development',
      'LAGOON_ROUTES' => 'http://example1.com,https://example2/com',
      'LAGOON_PROJECT' => 'test_project',
      'LAGOON_GIT_BRANCH' => 'master',
      'LAGOON_GIT_SAFE_BRANCH' => 'master',
    ]);

    $this->requireSettingsFile();

    $config['cloudflare.settings']['valid_credentials'] = FALSE;
    $config['config_split.config_split.stage']['status'] = TRUE;
    $config['environment_indicator.indicator']['bg_color'] = '#fff176';
    $config['environment_indicator.indicator']['fg_color'] = '#000000';
    $config['environment_indicator.indicator']['name'] = self::ENVIRONMENT_STAGE;
    $config['environment_indicator.settings']['favicon'] = TRUE;
    $config['environment_indicator.settings']['toolbar_integration'] = [TRUE];
    $config['robotstxt.settings']['content'] = "User-agent: *\nDisallow: /";
    $config['shield.settings']['shield_enable'] = TRUE;
    $config['system.performance']['cache']['page']['max_age'] = 900;
    $config['testmode.settings']['views_node'] = ['content', 'civictheme_automated_list'];
    $config['reroute_email.settings']['enable'] = TRUE;
    $config['reroute_email.settings']['address'] = 'webmaster@drevops.com';
    $config['reroute_email.settings']['allowed'] = '*@drevops.com';
    $config['purge.plugins']['processors'] = [['plugin_id' => 'cron', 'status' => FALSE]];
    $config['purge.plugins']['queuers'] = [['plugin_id' => 'coretags', 'status' => FALSE]];
    $config['purge_control.settings']['disable_purge'] = TRUE;
    $config['purge_control.settings']['purge_auto_control'] = FALSE;
    $this->assertConfig($config);

    $settings['auto_create_htaccess'] = FALSE;
    $settings['cache_prefix']['default'] = 'test_project_master';
    $settings['config_exclude_modules'] = ['devel', 'do_generated_content', 'generated_content', 'purge_control', 'reroute_email', 'sdc_devel', 'testmode'];
    $settings['config_sync_directory'] = '../config/default';
    $settings['container_yamls'][0] = $this->app_root . '/' . $this->site_path . '/services.yml';
    $settings['entity_update_batch_size'] = 50;
    $settings['environment'] = self::ENVIRONMENT_STAGE;
    $settings['fast404_allow_anon_imagecache'] = TRUE;
    $settings['fast404_exts'] = '/^(?!\/robots)^(?!\/system\/files).*\.(txt|png|gif|jpe?g|css|js|ico|swf|flv|cgi|bat|pl|dll|exe|asp)$/i';
    $settings['fast404_html'] = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML+RDFa 1.0//EN" "http://www.w3.org/MarkUp/DTD/xhtml-rdfa-1.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL "@path" was not found on this server.</p></body></html>';
    $settings['fast404_path_check'] = FALSE;
    $settings['fast404_respect_redirect'] = FALSE;
    $settings['fast404_url_whitelisting'] = TRUE;
    $settings['fast404_whitelist'] = [
      'index.php',
      'rss.xml',
      'cron.php',
      'xmlrpc.php',
    ];
    $settings['file_public_path'] = 'sites/default/files';
    $settings['file_private_path'] = 'sites/default/files/private';
    $settings['file_temp_path'] = '/tmp';
    $settings['file_scan_ignore_directories'] = [
      'node_modules',
      'bower_components',
    ];
    $settings['hash_salt'] = self::HASH_SALT;
    $settings['maintenance_theme'] = 'claro';
    $settings['core_admin_theme_use_sticky_action_buttons'] = 'always';
    $settings['trusted_host_patterns'] = [
      '^localhost$',
      '^nginx\-php$',
      '^example1\.com$',
      '^example2$',
    ];
    $settings['xmlsitemap_base_url'] = 'https://www.drevops.com';
    $this->assertSettings($settings);
  }

  /**
   * Test per-environment settings for UAT environment.
   */
  public function testEnvironmentLagoonUat(): void {
    $this->setEnvVars([
      'LAGOON_KUBERNETES' => 1,
      'LAGOON_ENVIRONMENT_TYPE' => 'development',
      'LAGOON_ROUTES' => 'http://example1.com,https://example2/com',
      'LAGOON_PROJECT' => 'test_project',
      'LAGOON_GIT_BRANCH' => 'main',
      'LAGOON_GIT_SAFE_BRANCH' => 'main',
      'VORTEX_LAGOON_PRODUCTION_BRANCH' => 'production',
    ]);

    $this->requireSettingsFile();

    $config['cloudflare.settings']['valid_credentials'] = FALSE;
    $config['config_split.config_split.uat']['status'] = TRUE;
    $config['environment_indicator.indicator']['bg_color'] = '#e5922f';
    $config['environment_indicator.indicator']['fg_color'] = '#000000';
    $config['environment_indicator.indicator']['name'] = self::ENVIRONMENT_UAT;
    $config['environment_indicator.settings']['favicon'] = TRUE;
    $config['environment_indicator.settings']['toolbar_integration'] = [TRUE];
    $config['robotstxt.settings']['content'] = "User-agent: *\nDisallow: /";
    $config['reroute_email.settings']['enable'] = FALSE;
    $config['reroute_email.settings']['address'] = 'webmaster@drevops.com';
    $config['reroute_email.settings']['allowed'] = '*@drevops.com';
    $config['shield.settings']['shield_enable'] = TRUE;
    $config['system.performance']['cache']['page']['max_age'] = 900;
    $config['system.performance']['css']['preprocess'] = TRUE;
    $config['system.performance']['js']['preprocess'] = TRUE;
    $config['testmode.settings']['views_node'] = ['content', 'civictheme_automated_list'];
    $config['purge.plugins']['processors'] = [['plugin_id' => 'cron', 'status' => FALSE]];
    $config['purge.plugins']['queuers'] = [['plugin_id' => 'coretags', 'status' => FALSE]];
    $config['purge_control.settings']['disable_purge'] = TRUE;
    $config['purge_control.settings']['purge_auto_control'] = FALSE;
    $this->assertConfig($config);

    $settings['auto_create_htaccess'] = FALSE;
    $settings['cache_prefix']['default'] = 'test_project_main';
    $settings['config_exclude_modules'] = ['devel', 'do_generated_content', 'generated_content', 'purge_control', 'reroute_email', 'sdc_devel', 'testmode'];
    $settings['config_sync_directory'] = '../config/default';
    $settings['container_yamls'][0] = $this->app_root . '/' . $this->site_path . '/services.yml';
    $settings['entity_update_batch_size'] = 50;
    $settings['environment'] = self::ENVIRONMENT_UAT;
    $settings['fast404_allow_anon_imagecache'] = TRUE;
    $settings['fast404_exts'] = '/^(?!\/robots)^(?!\/system\/files).*\.(txt|png|gif|jpe?g|css|js|ico|swf|flv|cgi|bat|pl|dll|exe|asp)$/i';
    $settings['fast404_html'] = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML+RDFa 1.0//EN" "http://www.w3.org/MarkUp/DTD/xhtml-rdfa-1.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL "@path" was not found on this server.</p></body></html>';
    $settings['fast404_path_check'] = FALSE;
    $settings['fast404_respect_redirect'] = FALSE;
    $settings['fast404_url_whitelisting'] = TRUE;
    $settings['fast404_whitelist'] = [
      'index.php',
      'rss.xml',
      'cron.php',
      'xmlrpc.php',
    ];
    $settings['file_public_path'] = 'sites/default/files';
    $settings['file_private_path'] = 'sites/default/files/private';
    $settings['file_temp_path'] = '/tmp';
    $settings['file_scan_ignore_directories'] = [
      'node_modules',
      'bower_components',
    ];
    $settings['hash_salt'] = self::HASH_SALT;
    $settings['maintenance_theme'] = 'claro';
    $settings['core_admin_theme_use_sticky_action_buttons'] = 'always';
    $settings['trusted_host_patterns'] = [
      '^localhost$',
      '^nginx\-php$',
      '^example1\.com$',
      '^example2$',
    ];
    $settings['xmlsitemap_base_url'] = 'https://www.drevops.com';
    $this->assertSettings($settings);
  }

  /**
   * Test per-environment settings for Prod environment.
   */
  public function testEnvironmentLagoonProd(): void {
    $this->setEnvVars([
      'LAGOON_KUBERNETES' => 1,
      'LAGOON_ENVIRONMENT_TYPE' => 'production',
      'LAGOON_ROUTES' => 'http://example1.com,https://example2/com',
      'LAGOON_PROJECT' => 'test_project',
      'LAGOON_GIT_BRANCH' => 'production',
      'LAGOON_GIT_SAFE_BRANCH' => 'production',
      'VORTEX_LAGOON_PRODUCTION_BRANCH' => 'production',
    ]);

    $this->requireSettingsFile();

    $config['cloudflare.settings']['valid_credentials'] = FALSE;
    $config['environment_indicator.indicator']['bg_color'] = '#ef5350';
    $config['environment_indicator.indicator']['fg_color'] = '#000000';
    $config['environment_indicator.indicator']['name'] = self::ENVIRONMENT_PROD;
    $config['environment_indicator.settings']['favicon'] = TRUE;
    $config['environment_indicator.settings']['toolbar_integration'] = [TRUE];
    $config['system.performance']['cache']['page']['max_age'] = 900;
    $config['system.performance']['css']['preprocess'] = TRUE;
    $config['system.performance']['js']['preprocess'] = TRUE;
    $config['testmode.settings']['views_node'] = ['content', 'civictheme_automated_list'];
    $config['reroute_email.settings']['enable'] = FALSE;
    $config['reroute_email.settings']['address'] = 'webmaster@drevops.com';
    $config['reroute_email.settings']['allowed'] = '*@drevops.com';
    $this->assertConfig($config);

    $settings['auto_create_htaccess'] = FALSE;
    $settings['cache_prefix']['default'] = 'test_project_production';
    $settings['config_exclude_modules'] = ['devel', 'do_generated_content', 'generated_content', 'purge_control', 'reroute_email', 'sdc_devel', 'testmode'];
    $settings['config_sync_directory'] = '../config/default';
    $settings['container_yamls'][0] = $this->app_root . '/' . $this->site_path . '/services.yml';
    $settings['entity_update_batch_size'] = 50;
    $settings['environment'] = self::ENVIRONMENT_PROD;
    $settings['fast404_allow_anon_imagecache'] = TRUE;
    $settings['fast404_exts'] = '/^(?!\/robots)^(?!\/system\/files).*\.(txt|png|gif|jpe?g|css|js|ico|swf|flv|cgi|bat|pl|dll|exe|asp)$/i';
    $settings['fast404_html'] = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML+RDFa 1.0//EN" "http://www.w3.org/MarkUp/DTD/xhtml-rdfa-1.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL "@path" was not found on this server.</p></body></html>';
    $settings['fast404_path_check'] = FALSE;
    $settings['fast404_respect_redirect'] = FALSE;
    $settings['fast404_url_whitelisting'] = TRUE;
    $settings['fast404_whitelist'] = [
      'index.php',
      'rss.xml',
      'cron.php',
      'xmlrpc.php',
    ];
    $settings['file_public_path'] = 'sites/default/files';
    $settings['file_private_path'] = 'sites/default/files/private';
    $settings['file_temp_path'] = '/tmp';
    $settings['file_scan_ignore_directories'] = [
      'node_modules',
      'bower_components',
    ];
    $settings['hash_salt'] = self::HASH_SALT;
    $settings['maintenance_theme'] = 'claro';
    $settings['core_admin_theme_use_sticky_action_buttons'] = 'always';
    $settings['trusted_host_patterns'] = [
      '^localhost$',
      '^nginx\-php$',
      '^example1\.com$',
      '^example2$',
    ];
    $settings['xmlsitemap_base_url'] = 'https://www.drevops.com';
    $this->assertSettings($settings);
  }

  /**
   * Test trusted host patterns for Lagoon routes without a scheme.
   */
  public function testEnvironmentLagoonSchemelessRoutes(): void {
    $this->setEnvVars([
      'LAGOON_KUBERNETES' => 1,
      'LAGOON_ENVIRONMENT_TYPE' => 'development',
      'LAGOON_ROUTES' => 'Example1.com:8443 , example2.com/subpath, https://nginx-php.main.example.au2.amazee.io',
    ]);

    $this->requireSettingsFile();

    $this->assertSettingsContains([
      'trusted_host_patterns' => [
        '^localhost$',
        '^nginx\-php$',
        '^example1\.com$',
        '^example2\.com$',
        '^nginx\-php\.main\.example\.au2\.amazee\.io$',
      ],
    ]);
  }

  /**
   * Test that Lagoon trusts only the hosts of the environment's routes.
   */
  public function testEnvironmentLagoonTrustedHostsLimitedToRoutes(): void {
    $this->setEnvVars([
      'LAGOON_KUBERNETES' => 1,
      'LAGOON_ENVIRONMENT_TYPE' => 'development',
      'LAGOON_ROUTES' => 'https://nginx-php.main.test-project.au2.amazee.io,https://example1.com',
      'LAGOON_AUTOGENERATED_ROUTES' => 'https://nginx-php.main.test-project.au2.amazee.io',
    ]);

    $this->requireSettingsFile();

    $patterns = $this->settings['trusted_host_patterns'];
    $this->assertSame([
      '^localhost$',
      '^nginx\-php$',
      '^nginx\-php\.main\.test\-project\.au2\.amazee\.io$',
      '^example1\.com$',
    ], $patterns);

    $hosts = [
      'nginx-php.main.test-project.au2.amazee.io' => TRUE,
      'example1.com' => TRUE,
      'nginx-php.main.other-project.au2.amazee.io' => FALSE,
      'attacker.amazee.io' => FALSE,
      'nginx-php.main.test-project.au2.amazee.io.attacker.example' => FALSE,
    ];

    foreach ($hosts as $host => $is_trusted) {
      $matches = array_filter($patterns, fn(string $pattern): bool => (bool) preg_match('{' . $pattern . '}i', $host));
      $this->assertSame($is_trusted, !empty($matches), sprintf('Host "%s" is %s.', $host, $is_trusted ? 'trusted' : 'not trusted'));
    }
  }

}
