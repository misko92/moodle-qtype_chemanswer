@qtype @qtype_chemanswer
Feature: Typing chemistry with buttons and a formatted line
  In order to type charges and equations quickly on a tablet
  As a student
  I need buttons for the symbols and a line that shows what I typed

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student  | Sam       | Student  |
      | teacher  | Terry     | Teacher  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | student | C1     | student        |
      | teacher | C1     | editingteacher |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype      | name         | template |
      | Test questions   | chemanswer | Net ionic 01 | netionic |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And quiz "Quiz 1" contains the following questions:
      | question     | page |
      | Net ionic 01 | 1    |

  @javascript
  Scenario: A student uses the buttons, and the teacher sees the wrong answer in the report
    Given I am on the "Quiz 1" "quiz activity" page logged in as "student"
    And I press "Attempt quiz"
    And I should not see "You typed:"
    When I set the field with xpath "//input[@aria-label='Net ionic equation']" to "Na"
    And I click on "Type ^" "button"
    And I click on "Type +" "button"
    And I click on "Type +" "button"
    And I click on "Type →" "button"
    Then the field with xpath "//input[@aria-label='Net ionic equation']" matches value "Na^+ + -> "
    And I should see "You typed:"
    And "//*[@data-region='text']/sup[text()='+']" "xpath_element" should exist
    And I set the field with xpath "//input[@aria-label='Net ionic equation']" to "Na^+ -> NaCl2"
    And "//*[@data-region='text']/sub[text()='2']" "xpath_element" should exist
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should not see "You typed:"
    And I am on the "Course 1" "course" page logged in as "teacher"
    And I navigate to "Reports > Common wrong chemistry answers" in current page administration
    And I should see "Na^+ -> NaCl2" in the "generaltable" "table"
    And I should see "1 of 1"
