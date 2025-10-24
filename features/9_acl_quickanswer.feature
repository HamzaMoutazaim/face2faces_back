Feature: Manage ACL Quickanswer
  In order to manage ACL Quickanswer
  I need to check that users access only to the Quickanswer they own

  Scenario: [POST QUICKANSWER] Create quickanswer 3
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/quickanswers" with body:
    """
    {
      "title": "Topissime yahooo",
      "message": "C'est toooop !!"
    }
    """
    Then the response status code should be 201
    And the JSON node "@type" should contain "Quickanswer"
    And the JSON node "id" should be saved in "idquickanswer3"

  Scenario: [GET QUICKANSWER] Get on quickanswer
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/quickanswers/:idquickanswer3"
    Then the response status code should be 404

  Scenario: [PUT QUICKANSWER] Update quickanswer 2
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/quickanswers/:idquickanswer3" with body:
    """
    {
      "title": "Bad (Edit 2)",
      "message": "Ce n'est pas top !! à refaire (Edit)"
    }
    """
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [DELETE QUICKANSWER] Delete quickanswers
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "DELETE" request to "/api/quickanswers/:idquickanswer3"
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [GET QUICKANSWERS] Get the list of quickanswers
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/quickanswers"
    Then the response status code should be 200
    And the JSON node "@id" should contain "/api/quickanswers"
    And the JSON node "hydra:member" should have 0 element
    And the JSON node "hydra:totalItems" should contain "0"