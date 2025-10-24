Feature: Manage ACL Project
  In order to manage ACL Project
  I need to check that users access only to the projects they belong

  Scenario: [GET PROJECTS] Get the list of my projects
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/projects"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Project"
    And the JSON node "hydra:member" should have 1 elements
    And the JSON node "hydra:totalItems" should contain "1"

  Scenario: [GET PROJECTS] Get the list of my projects
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/projects"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Project"
    And the JSON node "hydra:member" should have 3 elements
    And the JSON node "hydra:totalItems" should contain "3"


  Scenario: [GET PROJECTS] Get the common project bettween emilie and fabrice
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/projects?withuser_id=/api/users/:monid"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Project"
    And the JSON node "hydra:member" should have 1 elements
    And the JSON node "hydra:totalItems" should contain "1"

  Scenario: [GET PROJECT] Try to get project that I don't belong
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/projects/:idproject2"
    Then the response status code should be 404

  Scenario: [GET PROJECT] Try to get project that I have accepted
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/projects/:idproject2"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Project"

  Scenario: [PUT PROJECT] Update the project
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/projects/:idproject" with body:
    """
    {
      "libelle": "Projet Face 1 (edité 2)"
    }
    """
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [POST PROJECT] Create a project (Nicolas)
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/projects" with body:
    """
    {
      "libelle": "Projet to delete",
      "description": "Ceci est le premier projet créé par behat"
    }
    """
    Then the response status code should be 201
    And the JSON node "id" should be saved in "idproject3"

  Scenario: [POST USERPROJECT] Add user to the project By existing Email user (Emmanuel)
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "email": "test31@test.com",
      "isAdmin": false,
      "isMember": true,
      "project": "/api/projects/:idproject3"
    }
    """
    Then the response status code should be 201

  Scenario: [DELETE PROJECT] Delete the user pascal on the project
    Given I am authenticated as a REST user: "test31@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "DELETE" request to "/api/projects/:idproject3"
    Then the response status code should be 403

  Scenario: [DELETE PROJECT] Delete the user pascal on the project
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "DELETE" request to "/api/projects/:idproject3"
    Then the response status code should be 204

  Scenario: [PUT USERPROJECT] User try to refuse invitation which not belong to him
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/user-projects/:idupemilie" with body:
    """
    {
      "status": "REFUSED"
    }
    """
    Then the response status code should be 403

  Scenario: [PUT USERPROJECT] User try to refuse invitation which not belong to him
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/user-projects/:idupemilie" with body:
    """
    {
      "isAdmin": true
    }
    """
    Then the response status code should be 200
    And the JSON node "isAdmin" should be true