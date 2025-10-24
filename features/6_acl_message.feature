Feature: Manage ACL Message
  In order to manage ACL Message
  I need to check that users access only to the messages of the projects they belong

  Scenario: [GET MESSAGE] Get a message of the project I belong
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/messages/:idmessagewithdoc1"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Message"

  Scenario: [GET MESSAGE] Get a message of the project I belong but I don't accept yet
    Given I am authenticated as a REST user: "test4@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/messages/:idmessagewithdoc1"
    Then the response status code should be 404
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [GET MESSAGE] Get a message of the project I don't belong
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/messages/:idmessage4"
    Then the response status code should be 404
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [PUT MESSAGE] Update message when I'm the author
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idmessage1" with body:
    """
    {
      "isCommentActivated": false
    }
    """
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Message"
    And the JSON node "isCommentActivated" should be false

  Scenario: [PUT MESSAGE] Update message when I'm the administrator of the project
    Given I am authenticated as a REST user: "test3@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idmessage1" with body:
    """
    {
      "isCommentActivated": true
    }
    """
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Message"
    And the JSON node "isCommentActivated" should be true

  Scenario: [PUT MESSAGE] Update message when I have not accept yet the project
    Given I am authenticated as a REST user: "test4@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idmessage1" with body:
    """
    {
      "isCommentActivated": false
    }
    """
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"


  Scenario: [POST QUESTION] Post message when user is not member of the project
    Given I am authenticated as a REST user: "test32@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/questions" with body:
    """
    {
      "type": "QUESTION",
      "text": "Ceci est un message de test",
      "isPrivate": false,
      "isCommentActivated": true,
      "project": "/api/projects/:idproject",
      "recipient": "/api/users/:monid",
      "deadline": "2018-06-14",
      "copy": [
        {
          "user": "/api/users/:idrenaud"
        },
        {
          "user": "/api/users/:idthomas"
        }
      ],
      "tags": [
        {
          "libelle": "PHP"
        },
        {
          "libelle": "Java"
        },
        {
          "libelle": "JavaScript"
        }
      ]
    }
    """
    Then the response status code should be 400

  Scenario: [PUT TAGS] Add Tags to the message when the user is not the author of the message
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idmessage1/tags" with body:
    """
    {
      "tags": [
        {
          "libelle": "newTag 2"
        }
      ]
    }
    """
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [PUT COPIES] Add Copies to the message when the user is not the author of the message
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idmessage1/copies" with body:
    """
    {
      "copy": [
        {
          "user": ":iddavid"
        }
      ]
    }
    """
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [PUT MESSAGE] Disable the question after the question is being answered
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idmessage1" with body:
    """
    {
      "isMessageDisabled": true
    }
    """
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [PUT MESSAGE] disable the comment on the message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idmessage1" with body:
    """
    {
      "isCommentActivated": false
    }
    """
    Then the response status code should be 200
    And the JSON node "isCommentActivated" should be false

  Scenario: [POST COMMENT] Try to add comment after the comment is being disabled on the message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/comments" with body:
    """
    {
      "type": "COMMENT",
      "text": "Commentaire sur la question 1",
      "isPrivate": false,
      "parentItem": "/api/messages/:idmessage1",
      "project": "/api/projects/:idproject",
      "copy": [
        {
          "user": "/api/users/:idrenaud"
        },
        {
          "user": "/api/users/:idthomas"
        }
      ],
      "tags": [
        {
          "libelle": "PHP"
        },
        {
          "libelle": "Java"
        },
        {
          "libelle": "JavaScript"
        }
      ]
    }
    """
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [POST COPY] Add copie to the first message
    Given I am authenticated as a REST user: "test32@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/copies" with body:
    """
    {
      "project": "/api/projects/:idproject",
      "message": "/api/messages/:idmessage2",
      "user": "/api/users/:idemilie"
    }
    """
    Then the response status code should be 400

  Scenario: [LOGIN USER] Login attempt for getting ID Francois
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/login" with body:
    """
    {
      "email": "test32@test.com",
      "plainPassword": "Password86"
    }
    """
    Then the response status code should be 200
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/json"
    And the response should contain "token"
    And the JSON node "id" should be saved in "idfrancois"

  Scenario: [POST COPY] Add in copy user who don't belong to the project
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/copies" with body:
    """
    {
      "project": "/api/projects/:idproject",
      "message": "/api/messages/:idmessage2",
      "user": "/api/users/:idfrancois"
    }
    """
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"


  Scenario: [POST USER] Create a user and link it to the project
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/register" with body:
    """
    {
      "email": "test50@test.com",
      "gender": "Male",
      "givenName": "Abdoulaye",
      "familyName": "Wade",
      "jobTitle": "President du Sénégal",
      "description": "Gouvernement du Sénégal",
      "telephone": "0676884319",
      "country": "FR",
      "plainPassword": "Password86"
    }
    """
    Then the response status code should be 201
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/ld+json; charset=utf-8"
    And the JSON node "@type" should contain "http://schema.org/Person"
    And the JSON node "id" should be saved in "idabdoulaye"

  Scenario: [GET FILES] Get the list of all file message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/filegenerics"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Filegeneric"
    And the JSON node "hydra:member" should have 2 elements
    And the JSON node "hydra:totalItems" should contain "2"

  Scenario: [POST QUESTION] with document
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I send a multipart "POST" request to "/api/questions" with form data:
      | type      | text             | project                  | recipient            | copy[0][user]         | isCommentActivated | isPrivate   | filegeneric[0][type] | filegeneric[0][libelle] | filegeneric[0][file] |
      | QUESTION  | Message avec doc | /api/projects/:idproject | /api/users/:idemilie | /api/users/:idnicolas | true               | true        | FILE                 | document de test        | renault.jpg          |
    Then the Guzzle JSON node "id" should be saved in "idmessagewithdoc3"
    Then the Guzzle JSON node parent "filegeneric" "0" "id" should be saved in "idfile3"

  Scenario: [GET FILES] Get the list of all file message after sending private msg
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/filegenerics"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Filegeneric"
    And the JSON node "hydra:member" should have 2 elements
    And the JSON node "hydra:totalItems" should contain "2"

  Scenario: [GET FILES] Get the list of all file message for the sender of private msg
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/filegenerics"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Filegeneric"
    And the JSON node "hydra:member" should have 3 elements
    And the JSON node "hydra:totalItems" should contain "3"

  Scenario: [GET FILE] Try to get file that is private
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/filegenerics/:idfile3"
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [GET FILE] Try to get private file that is mine
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/filegenerics/:idfile3"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Filegeneric"

  Scenario: [GET FILE] Try to get private file when I'm in copy of the message
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/filegenerics/:idfile3"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Filegeneric"

  Scenario: [GET MESSAGES] Get the list of message project when I'm in copy of a private message
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/journal?project=/api/projects/:idproject"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Message"
    And the JSON node "hydra:member" should have 4 elements
    And the JSON node "hydra:totalItems" should contain "4"

  Scenario: [GET MESSAGES] Get the list of message project when I'm not copy of a private message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/journal?project=/api/projects/:idproject"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Message"
    And the JSON node "hydra:member" should have 4 elements
    And the JSON node "hydra:totalItems" should contain "4"

  Scenario: [GET MESSAGE] Get a private message when I'm not the author, the recipient or in copies
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/messages/:idmessagewithdoc3"
    Then the response status code should be 404

  Scenario: [GET MESSAGES] Get the list of message project to test private message
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/journal?project=/api/projects/:idproject"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Message"
    And the JSON node "hydra:member" should have 5 elements
    And the JSON node "hydra:totalItems" should contain "5"

  Scenario: [GET FILES] Get the list of all file message for the copy of private msg
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/filegenerics"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Filegeneric"
    And the JSON node "hydra:member" should have 3 elements
    And the JSON node "hydra:totalItems" should contain "3"

  Scenario: [DELETE FILE] Try to delete file that is not mine
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "DELETE" request to "/api/filegenerics/:idfile3"
    Then the response status code should be 403
    And the JSON node "@context" should contain "/api/contexts/Error"

  Scenario: [POST RECALLS] Send recall to private question you do not have access
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/recalls" with body:
    """
    {
      "message": "/api/messages/:idmessagewithdoc3"
    }
    """
    Then the response status code should be 400

  Scenario: [POST RECALLS] Send recall to question
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/recalls" with body:
    """
    {
      "message": "/api/messages/:idmessagewithdoc3"
    }
    """
    Then the response status code should be 201
    And the JSON node "id" should be saved in "idrecall"

  Scenario: [GET RECALL] Get the information copy of Emilie
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/recalls/:idrecall"
    Then the response status code should be 200

  Scenario: [DELETE FILE] Delete the second message
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "DELETE" request to "/api/filegenerics/:idfile3"
    Then the response status code should be 204

  Scenario: [POST TAG] Add tag to the Global Project
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/tags" with body:
    """
    {
      "libelle": "Tagin 5",
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 403

  Scenario: [GET RECALL] Get the information copy of Emilie
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/tags/:idtagtagin"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Tag"

  Scenario: [POST TAG] Add tag to the Global Project
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/tags" with body:
    """
    {
      "libelle": "Tagin never updated",
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 403

  Scenario: [PUT TAG] update project tag
    Given I am authenticated as a REST user: "test30@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/tags/:idtagtagin" with body:
    """
    {
      "libelle": "Tagin should be updated"
    }
    """
    Then the response status code should be 403

  Scenario: [PUT TAG] update project tag
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/tags/:idtagtagin" with body:
    """
    {
      "libelle": "Tagin should be updated"
    }
    """
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/Tag"

  Scenario: [DELETE FILE] Delete the second message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "DELETE" request to "/api/tags/:idtagtagin"
    Then the response status code should be 204