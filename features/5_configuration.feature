Feature: Manage Configuration
  In order to manage Configuration
  I need to be able to create, retrieve, update and delete them through the API.

  Scenario: [POST CONFIGURATION] Create Failed configuration
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/configurations" with body:
    """
    {
      "propertyID": "EmailNotification",
      "value": "1"
    }
    """
    Then the response status code should be 400


  Scenario: [POST CONFIGURATION] Create configuration 1
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/configurations" with body:
    """
    {
      "propertyID": "NOTIF_ACTOR_ANSWER",
      "value": "1"
    }
    """
    Then the response status code should be 201
    And the JSON node "@type" should contain "http://schema.org/PropertyValue"
    And the JSON node "id" should be saved in "idconfiguration"

  Scenario: [POST CONFIGURATION] Create configuration 2
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/configurations" with body:
    """
    {
      "propertyID": "NOTIF_ACTOR_QUESTION",
      "value": "10"
    }
    """
    Then the response status code should be 201
    And the JSON node "@type" should contain "http://schema.org/PropertyValue"
    And the JSON node "id" should be saved in "idconfiguration2"


  Scenario: [PUT CONFIGURATION] Edit configuration 2
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/configurations/:idconfiguration2" with body:
    """
    {
      "propertyID": "NOTIF_ACTOR_QUESTION",
      "value": "12"
    }
    """
    Then the response status code should be 200
    And the JSON node "@type" should contain "http://schema.org/PropertyValue"

  Scenario: [GET CONFIGURATIONS] Get the list of configurations
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/configurations"
    Then the response status code should be 200
    And the JSON node "@id" should contain "/api/configurations"

  Scenario: [GET CONFIGURATION] Get one configuration
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/configurations/:idconfiguration"
    Then the response status code should be 200
    And the JSON node "@type" should contain "http://schema.org/PropertyValue"