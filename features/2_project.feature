Feature: Manage Project
  In order to manage Project
  I need to be able to create, retrieve, update and delete them through the API.

  @dropSchema
  @createSchema  
  Scenario: [POST PROJECT] Create a project
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/projects" with body:
    """
    {
      "libelle": "Projet Face 1",
      "description": "Ceci est le premier projet créé par behat"
    }
    """
    Then the response status code should be 201
    And the JSON node "id" should be saved in "idproject"

  Scenario: [PUT PROJECT] Update the project
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/projects/:idproject" with body:
    """
    {
      "libelle": "Projet Face 1 (edité)"
    }
    """
    Then the response status code should be 200
    And the JSON node "id" should be saved in "idproject2"

  Scenario: [POST USERPROJECT] Add user to the project By ID
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "isAdmin": true,
      "isMember": true,
      "user": "/api/users/:idrenaud",
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 201

  Scenario: [POST USERPROJECT] Try to Add again the same user to the project By ID
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "isAdmin": true,
      "isMember": true,
      "user": "/api/users/:idrenaud",
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 400

  Scenario: [POST USERPROJECT] Add user to the project By existing Email user (David)
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "email": "test3@test.com",
      "isAdmin": false,
      "isMember": true,
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 201
    And the JSON node "id" should be saved in "iduserproject"

  Scenario: [POST USERPROJECT] Add the same user to the project By existing Email user (David)
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "email": "test3@test.com",
      "isAdmin": false,
      "isMember": true,
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 400

  Scenario: [POST USERPROJECT] Add user to the project By existing Email user (Thomas)
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "email": "test4@test.com",
      "isAdmin": true,
      "isMember": true,
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 201
    And the JSON node "id" should be saved in "idupthomas"


  Scenario: [POST USERPROJECT] Add user to the project By existing Email user (Pascal)
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "email": "test5@test.com",
      "isAdmin": true,
      "isMember": true,
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 201
    And the JSON node "id" should be saved in "iduppascal"

  Scenario: [POST USERPROJECT] Add user to the project By existing Email user (Nicolas)
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "email": "test30@test.com",
      "isAdmin": false,
      "isMember": true,
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 201
    And the JSON node "id" should be saved in "idupnicolas"

  Scenario: [POST USERPROJECT] Add user to the project By existing Email user (Emmanuel)
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "email": "test31@test.com",
      "isAdmin": false,
      "isMember": true,
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 201
    And the JSON node "id" should be saved in "idupemmanuel"


  Scenario: [POST USERPROJECT] Add user to the project By non registered Email
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "email": "test17@test.com",
      "isAdmin": false,
      "isMember": true,
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 201

  Scenario: [POST USERPROJECT] Add user to the project By non registered Email
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "email": "test50@test.com",
      "isAdmin": false,
      "isMember": true,
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 201

  Scenario: [POST USERPROJECT] Add user to the project By non registered Email 
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "email": "test8@test.com",
      "isAdmin": false,
      "isMember": true,
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 201

  Scenario: [PUT USERPROJECT] Grant the user David Admin
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/user-projects/:iduserproject" with body:
    """
    {
      "isAdmin": true
    }
    """
    Then the response status code should be 200

  Scenario: [PUT USERPROJECT] Remove the admin to Thomas Admin
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/user-projects/:idupthomas" with body:
    """
    {
      "isAdmin": false
    }
    """
    Then the response status code should be 200

  Scenario: [GET USERPROJECT] Get the invitation of Thomas
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/user-projects/:idupthomas"
    Then the response status code should be 200
    And the JSON node "@type" should contain "UserProject"

  Scenario: [PUT USERPROJECT] The user David then accept the invitation
    Given I am authenticated as a REST user: "test3@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/user-projects/:iduserproject" with body:
    """
    {
      "status": "ACCEPTED"
    }
    """
    Then the response status code should be 200

  Scenario: [PUT USERPROJECT] The user Emmanuel then accept the invitation
    Given I am authenticated as a REST user: "test31@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/user-projects/:idupemmanuel" with body:
    """
    {
      "status": "ACCEPTED"
    }
    """
    Then the response status code should be 200

  Scenario: [PUT USERPROJECT] The user Nicolas then accept the invitation
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/user-projects/:idupnicolas" with body:
    """
    {
      "status": "ACCEPTED"
    }
    """
    Then the response status code should be 200

  Scenario: [GET USERPROJECT] Then status of the user David must be ACCEPTED
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/user-projects/:iduserproject"
    Then the response status code should be 200
    And the JSON node "@type" should contain "UserProject"
    And the JSON node "status" should contain "ACCEPTED"

  Scenario: [POST USER] Create a user and link it to the project
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/register" with body:
    """
    {
      "email": "test7@test.com",
      "gender": "Female",
      "givenName": "Emilie",
      "familyName": "Boston",
      "jobTitle": "Responsable Team client",
      "description": "Sogeti",
      "telephone": "0676884319",
      "country": "FR",
      "plainPassword": "Password86"
    } 
    """
    Then the response status code should be 201
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/ld+json; charset=utf-8"
    And the JSON node "@type" should contain "http://schema.org/Person"
    And the JSON node "id" should be saved in "idemilie"
    And on entity "User" the field "ConfirmationToken" where "Email" eq "test7@test.com" should be saved in "tokenconfemilie"

  Scenario: [PUT USER] Enable the Emilie account with confirmation token
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/user-confirmation" with body:
    """
    {
      "confirmationToken": ":tokenconfemilie"
    }
    """
    Then the response status code should be 204

  Scenario: [POST USERPROJECT] Add user Emilie to the project By ID
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/user-projects" with body:
    """
    {
      "isAdmin": false,
      "isMember": true,
      "user": "/api/users/:idemilie",
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 201
    And the JSON node "id" should be saved in "idupemilie"

  Scenario: [PUT USERPROJECT] The user emilie then accept the invitation
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/user-projects/:idupemilie" with body:
    """
    {
      "status": "ACCEPTED"
    }
    """
    Then the response status code should be 200

  Scenario: [DELETE USERPROJECT] Delete the user pascal on the project
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "DELETE" request to "/api/user-projects/:iduppascal"
    Then the response status code should be 204

  Scenario: [GET USERPROJECTS] Get the list of my projects
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/user-projects"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/UserProject"

  Scenario: [POST PROJECT] Create a project 2
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/projects" with body:
    """
    {
      "libelle": "Projet Face 2",
      "description": "Ceci est le deuxieme projet créé par behat"
    }
    """
    Then the response status code should be 201
    And the JSON node "id" should be saved in "idproject2"

  Scenario: [POST PROJECT] Create project with image
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I send a multipart "POST" request to "/api/projects" with form data:
      | libelle            | description                    | imageFile        |
      | Projectissime      | Desctiption project with image | projecticone.jpg |
    Then the Guzzle JSON node "id" should be saved in "idprojimage"


  Scenario: [PUT PROJECT] Bulk add user project
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/projects/:idprojimage" with body:
    """
    {
      "libelle": "Projectissime Edit",
      "userProject": [
        {
          "isAdmin": false,
          "isCreator": false,
          "isMember": true,
          "user": "/api/users/:idrenaud"
        }
      ]
    }
    """
    Then the response status code should be 200
    And the JSON node "userProject" should have 2 elements