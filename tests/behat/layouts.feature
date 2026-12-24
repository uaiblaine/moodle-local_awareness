@local @local_awareness
Feature: A notice arrives in the layout, the position and the entrance its author chose
  In order to give an announcement the shape it needs
  As a site administrator
  I need a notice to render as the layout I picked, and to preview it as the reader will get it

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                      |
      | bilbo    | Bilbo     | Baggins  | bilbo@westfarthing.invalid |
    And I change window size to "large"
    And I log in as "admin"
    And I navigate to "Awareness > Settings" in site administration
    And I click on "Enabled" "checkbox"
    And I click on "Save changes" "button"
    And I log out

  @javascript
  Scenario: A card notice arrives compact, in the corner it was given
    Given the following site notices exist
      | title   | content                   | template | position | animation |
      | App tip | get the app for reminders | card     | top-end  | fade      |
    When I log in as "bilbo"
    And I am on site homepage
    Then I should see "get the app for reminders"
    And ".local-awareness-notice.local-awareness-tpl-card.local-awareness-pos-top-end" "css_element" should exist
    # A card is a compact layout, so the modal-lg class the template bakes in is taken off.
    And ".local-awareness-notice.modal-lg" "css_element" should not exist
    And I click on "awareness-closebtn-footer" "button"
    And I should see "You are logged in as Bilbo Baggins"

  @javascript
  Scenario: A video notice shows a player the site's own filter built, and video.js took it over
    Given the following site notices exist
      | title | content           | template | videourl                     |
      | Tour  | watch the library | video    | https://example.com/tour.mp4 |
    When I log in as "bilbo"
    And I am on site homepage
    Then I should see "watch the library"
    # The markup is the filter's; the vjs-paused class is stamped by video.js when it initialises,
    # which proves the loader already on the page picked up a player the page did not render.
    And ".local-awareness-notice.local-awareness-tpl-video .mediaplugin_videojs" "css_element" should exist
    And ".local-awareness-notice.local-awareness-tpl-video .video-js.vjs-paused" "css_element" should exist

  @javascript
  Scenario: An image notice is the picture alone, and its close is what records the visit
    Given the following site notices exist
      | title  | content | template | bgimage    |
      | Poster |         | image    | poster.png |
    When I log in as "bilbo"
    And I am on site homepage
    # The picture, named by the title; no footer, so the header's close is the only exit.
    Then "//img[contains(@class, 'local-awareness-image')][@alt='Poster']" "xpath_element" should exist
    And ".local-awareness-notice.local-awareness-tpl-image" "css_element" should exist
    And "awareness-closebtn-footer" "button" should not be visible
    When I click on "awareness-closebtn" "button"
    Then I should see "You are logged in as Bilbo Baggins"
    And I reload the page
    And ".local-awareness-notice.local-awareness-tpl-image" "css_element" should not exist

  @javascript
  Scenario Outline: A layout drawn on its picture is the classic one when the picture is not there
    Given the following site notices exist
      | title   | content            | template   | bgimage   | brokenimage |
      | Welcome | the term has begun  | <template> | <bgimage> | <broken>    |
    When I log in as "bilbo"
    And I am on site homepage
    Then ".local-awareness-notice.local-awareness-tpl-<worn>" "css_element" should exist
    And I should see "the term has begun"
    And I click on "<exit>" "button"
    And I should see "You are logged in as Bilbo Baggins"

    # The first row is the control: with its picture there, the hero stays the hero.
    Examples:
      | template | bgimage    | broken | worn    | exit                      |
      | hero     | poster.png | 0      | hero    | awareness-closebtn-footer |
      | hero     |            | 0      | classic | awareness-closebtn-footer |
      | hero     | poster.png | 1      | classic | awareness-closebtn-footer |
      | image    |            | 0      | classic | awareness-closebtn-footer |
      | image    | poster.png | 1      | classic | awareness-closebtn-footer |

  @javascript
  Scenario: A banner is a strip against the edge it was given
    Given the following site notices exist
      | title  | content            | template | position |
      | Strike | the library closes | banner   | bottom   |
    When I log in as "bilbo"
    And I am on site homepage
    Then I should see "the library closes"
    And ".local-awareness-notice.local-awareness-tpl-banner.local-awareness-pos-bottom" "css_element" should exist
    And ".local-awareness-notice.modal-lg" "css_element" should not exist

  @javascript
  Scenario: A carousel turns its slides one at a time
    Given the following site notices exist
      | title | content           | template |
      | News  | the semester news | carousel |
    And the following site notice slides exist
      | notice | sortorder | caption                | image   |
      | News   | 0         | the new computer lab   | lab.png |
      | News   | 1         | the library opens late |         |
    When I log in as "bilbo"
    And I am on site homepage
    Then I should see "the new computer lab"
    And I should not see "the library opens late"
    When I click on "awareness-carousel-next" "button"
    Then I should see "the library opens late"
    And I should not see "the new computer lab"

  @javascript
  Scenario: A slide moved up is the first one the reader gets
    Given the following config values are set as admin:
      | allow_update | 1 | local_awareness |
    And the following site notices exist
      | title | content           | template |
      | News  | the semester news | carousel |
    And the following site notice slides exist
      | notice | sortorder | caption                | image   |
      | News   | 0         | the new computer lab   | lab.png |
      | News   | 1         | the library opens late |         |
    And I log in as "admin"
    # The notice reaches the administrator too, over the dashboard; it is in the way of the navigation.
    And I click on "awareness-closebtn-footer" "button"
    And I navigate to "Awareness > Manage" in site administration
    And I click on "Edit" "link" in the "News" "table_row"
    And I expand all fieldsets
    # The press re-renders the form with the two rows exchanged; nothing is saved yet.
    When I click on "slide_moveup[1]" "button"
    Then the field with xpath "//input[@name='slide_caption[0]']" matches value "the library opens late"
    And the field with xpath "//input[@name='slide_caption[1]']" matches value "the new computer lab"
    When I press "Save changes"
    And I log out
    And I log in as "bilbo"
    And I am on site homepage
    Then I should see "the library opens late"
    And I should not see "the new computer lab"

  @javascript
  Scenario: The editor previews the layout the author picked, in the real dialogue
    Given I log in as "admin"
    And I navigate to "Awareness > Manage" in site administration
    And I click on "Create new notice" "link"
    And I set the field "Title" to "Scheduled maintenance"
    And I set the field "Content" to "The library closes at six."
    And I expand all fieldsets
    # The slide rows, their heading's buttons included, belong to the carousel alone.
    And "slide_moveup[0]" "button" should not be visible
    # The radio itself is clipped off-screen behind its card-shaped label; the label is what a person clicks.
    And I click on "Card" "text"
    And I click on "Preview" "button"
    Then I should see "The library closes at six." in the "Scheduled maintenance" "dialogue"
    And ".local-awareness-notice.local-awareness-tpl-card" "css_element" should exist
    When I press the escape key
    Then I should not see "The library closes at six."
