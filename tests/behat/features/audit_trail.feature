@p1 @drevops @audittrail
Feature: Audit trail and login history

  As a site administrator
  I want logins and changes to be recorded
  So that I can find out who did what on the site

  Scenario: A login is recorded in both reports
    Given the following users exist:
      | name             | mail                         | roles         |
      | test_audit_admin | test_audit_admin@example.com | administrator |
    And I am logged in as the user "test_audit_admin"
    When I visit "/admin/reports/login-history"
    Then I should see "test_audit_admin"
    When I visit "/admin/reports/audit-trail?type[]=authentication&operation[]=login"
    Then I should see "test_audit_admin"

  Scenario: A failed login is recorded with the name that was tried
    Given I am an anonymous user
    When I go to "/user/login"
    And I fill in "name" with "test_audit_intruder"
    And I fill in "pass" with "wrong"
    And I press "Log in"
    And I am logged in as a user with the role "administrator"
    And I visit "/admin/reports/audit-trail"
    Then I should see "test_audit_intruder"

  Scenario: Saving a page is recorded
    Given the following "civictheme_page" content exists:
      | title                   | status |
      | [TEST] Page Audit trail | 1      |
    And I am logged in as a user with the role "administrator"
    When I visit the "civictheme_page" content edit page with the title "[TEST] Page Audit trail"
    And I press "Save"
    And I visit "/admin/reports/audit-trail"
    Then I should see "[TEST] Page Audit trail"

  Scenario Outline: Only administrators can open the reports
    Given I am logged in as a user with the role "civictheme_site_administrator"
    When I go to "<path>"
    Then the response status code should be 403
    Given I am an anonymous user
    When I go to "<path>"
    Then the response status code should be 403

    Examples:
      | path                         |
      | /admin/reports/audit-trail   |
      | /admin/reports/login-history |
