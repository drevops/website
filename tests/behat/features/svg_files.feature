@svg_files @p2
Feature: SVG files

  As a site owner
  I want uploaded SVG files stripped of script and served as sandboxed documents
  So that an SVG opened directly cannot run script on the site

  Scenario: An SVG file is stored without script and served sandboxed
    Given the following managed files exist:
      | path                  | uri                                  | status |
      | image-with-script.svg | public://behat-image-with-script.svg | 1      |
    And I am an anonymous user
    When I go to "/sites/default/files/behat-image-with-script.svg"
    Then the response status code should be 200
    And the response header "Content-Security-Policy" should contain "sandbox"
    And the response header "Content-Security-Policy" should contain "default-src 'none'"
    And the response header "X-Content-Type-Options" should contain "nosniff"
    And the response should contain "<rect"
    And the response should not contain "<script"
    And the response should not contain "onload"
