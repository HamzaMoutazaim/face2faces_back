Feature: Manage Quickanswer
  In order to manage Quickanswer
  I need to be able to create, retrieve, update and delete them through the API.

  Scenario: [POST QUICKANSWER] Create quickanswer 1
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/quickanswers" with body:
    """
    {
      "title": "Top",
      "message": "Merci beaucoup c'est super"
    }
    """
    Then the response status code should be 201
    And the JSON node "@type" should contain "Quickanswer"
    And the JSON node "id" should be saved in "idquickanswer"

  Scenario: [POST QUICKANSWER] Create quickanswer 2
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/quickanswers" with body:
    """
    {
      "title": "Bad",
      "message": "Ce n'est pas top !! à refaire"
    }
    """
    Then the response status code should be 201
    And the JSON node "@type" should contain "Quickanswer"
    And the JSON node "id" should be saved in "idquickanswer2"


  Scenario: [PUT QUICKANSWER] Put quickanswer 2
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/quickanswers/:idquickanswer" with body:
    """
    {
      "title": "Bad (Edit)",
      "message": "Ce n'est pas top !! à refaire (Edit)"
    }
    """
    Then the response status code should be 200
    And the JSON node "@type" should contain "Quickanswer"

  Scenario: [GET QUICKANSWERS] Get the list of quickanswers
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/quickanswers"
    Then the response status code should be 200
    And the JSON node "@id" should contain "/api/quickanswers"

  Scenario: [GET QUICKANSWER] Get on quickanswer
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/quickanswers/:idquickanswer"
    Then the response status code should be 200
    And the JSON node "@type" should contain "Quickanswer"

  Scenario: [DELETE QUICKANSWER] Delete quickanswers
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "DELETE" request to "/api/quickanswers/:idquickanswer2"
    Then the response status code should be 204