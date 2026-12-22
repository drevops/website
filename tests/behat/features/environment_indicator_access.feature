Feature: Environment indicator access for site administrator

  As a site administrator
  I want to see the environment indicator on the administration sidebar
  So that I know which environment I'm working in

  @javascript
  Scenario: Site administrator sees the environment colour on the Navigation sidebar
    Given I am logged in as a user with the role "civictheme_site_administrator"
    When I visit "/"
    Then the element "body" with the attribute "style" and a value containing "--environment-indicator-navigation-color" should exist
    And the element ".admin-toolbar" should have the CSS property "border-inline-start-width" with the value "8px"

  @javascript
  Scenario: Site administrator sees the environment colour in the administration theme
    Given I am logged in as a user with the role "civictheme_site_administrator"
    When I visit "/admin/content"
    Then the element ".admin-toolbar" should have the CSS property "border-inline-start-width" with the value "8px"
    And the element ".admin-toolbar" should have the CSS property "border-inline-start-style" with the value "solid"
    And the element ".admin-toolbar" should have the CSS property "border-inline-start-color" with the value "rgb(0, 102, 0)"
    And I should not see a "#environment-indicator" element

  @javascript
  Scenario: Site administrator no longer sees the full width indicator strip
    Given I am logged in as a user with the role "civictheme_site_administrator"
    When I visit "/"
    Then I should not see a "#environment-indicator" element

  @javascript
  Scenario: Content author without the environment indicator permission sees no environment colour
    Given I am logged in as a user with the role "civictheme_content_author"
    When I visit "/"
    Then I should see an "#admin-toolbar" element
    And the element ".admin-toolbar" should have the CSS property "border-inline-start-width" with the value "0px"
