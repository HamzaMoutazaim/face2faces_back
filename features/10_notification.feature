Feature: Check Notification
  In order to check Notification
  I need to be able to get all the projects notification for a given user.

  Scenario: [GET Notifications] Get Notifications for emilie
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/notifications"
    Then the response status code should be 200
