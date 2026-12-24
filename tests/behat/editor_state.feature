@local @local_awareness @javascript
Feature: The editor tells the truth about a notice that reaches nobody
  In order to notice that a published notice is not actually being shown
  As an administrator
  I need the page to say so rather than paint a green badge over it

  Background:
    Given the following config values are set as admin:
      | allow_update | 1 | local_awareness |
    And I log in as "admin"

  Scenario: A published notice whose window has closed says so
    # The badge judges the display window, not the enabled flag alone: an enabled notice past its
    # expiry reaches nobody.
    Given the following site notices exist
      | title              | content            | enabled | timestart  | timeend    |
      | Expired notice     | <p>Body</p>        | 1       | 1600000000 | 1600086400 |
    When I navigate to "Awareness > Manage" in site administration
    # Switched on, so that the window is the only reason nobody is seeing it.
    And the following config values are set as admin:
      | enabled | 1 | local_awareness |
    And I click on "Edit" "link" in the "Expired notice" "table_row"
    Then I should see "Published · nobody is seeing it"
    And I should see "This notice stopped displaying on"
    And I should not see "Live · being shown"

  Scenario: A start date with no expiry runs from that date onwards
    # A zero bound is unbounded on that side, so a zero timeend must not be read as "ended".
    Given the following site notices exist
      | title              | content            | enabled | timestart  | timeend |
      | Open ended notice  | <p>Body</p>        | 1       | 1600000000 | 0       |
    When I navigate to "Awareness > Manage" in site administration
    # Switched on only now: a live notice opens over the page it is shown on, the list included.
    And the following config values are set as admin:
      | enabled | 1 | local_awareness |
    And I click on "Edit" "link" in the "Open ended notice" "table_row"
    Then I should see "Live · being shown"
    And I should not see "Published · nobody is seeing it"

  Scenario: A notice that is genuinely being shown still says Live
    # The control. Without it, a change that painted every notice as blocked would satisfy both
    # scenarios above while making the badge useless.
    Given the following site notices exist
      | title              | content            | enabled | timestart | timeend |
      | Perpetual notice   | <p>Body</p>        | 1       | 0         | 0       |
    When I navigate to "Awareness > Manage" in site administration
    # Switched on only now, as above.
    And the following config values are set as admin:
      | enabled | 1 | local_awareness |
    And I click on "Edit" "link" in the "Perpetual notice" "table_row"
    Then I should see "Live · being shown"
    And I should not see "Published · nobody is seeing it"

  Scenario: While notices are switched off for the site, a published one is not called live
    # Off is how the plugin is installed. The page says why, above the form, and so does the list.
    Given the following site notices exist
      | title              | content            | enabled | timestart | timeend |
      | Perpetual notice   | <p>Body</p>        | 1       | 0         | 0       |
    When I navigate to "Awareness > Manage" in site administration
    Then I should see "Notices are switched off for the whole site"
    When I click on "Edit" "link" in the "Perpetual notice" "table_row"
    Then I should see "Published · nobody is seeing it"
    And I should see "Notices are switched off for the whole site"
    And I should not see "Live · being shown"

  Scenario: The save-state line stops claiming a time once the form is touched
    Given the following site notices exist
      | title              | content            | enabled |
      | Saved notice       | <p>Body</p>        | 1       |
    When I navigate to "Awareness > Manage" in site administration
    And I click on "Edit" "link" in the "Saved notice" "table_row"
    Then I should see "Saved"
    And I should not see "Unsaved changes"
    When I set the field "Title" to "Touched"
    Then I should see "Unsaved changes"

  Scenario: Saving a notice that was deleted in the meantime creates nothing
    # "Not found" must not be read as "new notice", or the save would create a duplicate without
    # the original's acknowledgements. The renamed title is what a duplicate would carry, so its
    # absence from the list is the proof.
    Given the following site notices exist
      | title      | content     |
      | Stale copy | <p>Body</p> |
    When I navigate to "Awareness > Manage" in site administration
    And I click on "Edit" "link" in the "Stale copy" "table_row"
    And the site notice "Stale copy" has been deleted
    And I set the field "Title" to "Stale copy edited"
    And I press "Save changes"
    Then I should see "The notice does not exist"
    And I should not see "Stale copy edited"

  Scenario: A notice written in the editor is saved, and so is the next one, and a user reads it
    # The only scenario that creates a notice through the form: every other one edits a notice a
    # step made, and none of them noticed when the form could no longer create one.
    Given the following "users" exist:
      | username | firstname | lastname | email                      |
      | bilbo    | Bilbo     | Baggins  | bilbo@westfarthing.invalid |
    When I navigate to "Awareness > Manage" in site administration
    And I click on "Create new notice" "link"
    And I set the field "Title" to "Library hours"
    And I set the field "Content" to "The library closes at four."
    And I press "Save changes"
    Then "Library hours" "table_row" should exist
    When I click on "Create new notice" "link"
    And I click on "Expand all" "link"
    And I set the field "Title" to "Canteen hours"
    And I set the field "Content" to "The canteen opens at noon."
    And I set the field "Enable notice" to "No"
    And I press "Save changes"
    Then "Canteen hours" "table_row" should exist
    And "Library hours" "table_row" should exist
    # Enabled only now: a notice opens over the page it is shown on, the list included.
    And the following config values are set as admin:
      | enabled | 1 | local_awareness |
    And I log out
    When I log in as "bilbo"
    And I am on site homepage
    Then I should see "The library closes at four."
    And I should not see "The canteen opens at noon."
