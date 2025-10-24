Feature: Manage ACL Configuration
  In order to manage ACL Configuration
  I need to check that users access only to the configurations they own

  Scenario: [GET CONFIGURATION] Get one configuration that is not belong to me
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/configurations/:idconfiguration"
    Then the response status code should be 404
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [PUT CONFIGURATION] Edit configuration that is not belong to me
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/configurations/:idconfiguration2" with body:
    """
    {
      "propertyID": "NOTIF_COMMENTED_MESSAGE",
      "value": "12"
    }
    """
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [DELETE CONFIGURATION] Try to Delete configurations when you are the owner
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "DELETE" request to "/api/configurations/:idconfiguration2"
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"