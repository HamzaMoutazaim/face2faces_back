Feature: Manage Message
  In order to manage Message
  I need to be able to create, retrieve, update and delete them through the API.

  @dropSchema
  @createSchema  
  Scenario: [LOGIN USER] Login as a user Thomas to get his ID
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/login" with body:
    """
    {
      "email": "test4@test.com",
      "plainPassword": "Password86"
    }
    """
    Then the response status code should be 200
    And the JSON node "id" should be saved in "idthomas"

  Scenario: [LOGIN USER] Login as a user David to get his ID
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/login" with body:
    """
    {
      "email": "test3@test.com",
      "plainPassword": "Password86"
    }
    """
    Then the response status code should be 200
    And the JSON node "id" should be saved in "iddavid"

  Scenario: [POST QUESTION] Send a message to myself (with deadline date)
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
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
    Then the response status code should be 201
    And the JSON node "tags" should have 3 elements
    And the JSON node "copy" should have 2 elements
    And the JSON node "id" should be saved in "idmessage1"


  Scenario: [POST QUESTION] with document
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I send a multipart "POST" request to "/api/questions" with form data:
      | type      | text             | project                  | recipient         | filegeneric[0][type] | filegeneric[0][libelle] | filegeneric[0][file] |
      | QUESTION  | Message avec doc | /api/projects/:idproject | /api/users/:monid | FILE                 | document de test        | renault.jpg          |   
    Then the Guzzle JSON node "id" should be saved in "idmessagewithdoc1"

  Scenario: [POST FILEGENERIC] Add file to a message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I send a multipart "POST" request to "/api/messages/:idmessagewithdoc1/files" with form data:
      | filegeneric[0][type] | filegeneric[0][libelle] | filegeneric[0][file] |
      | FILE                 | Gmail                   | gmail.png            |   

  Scenario: [GET MESSAGE] Get the message with document
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/messages/:idmessagewithdoc1"
    Then the response status code should be 200
    And the JSON node "filegeneric" should have 2 elements

  Scenario: [PUT COPIES] Add Copies to the message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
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
    Then the response status code should be 200
    And the JSON node "copy" should have 3 elements

  Scenario: [PUT TAGS] Add Tags to the message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idmessage1/tags" with body:
    """
    {
      "tags": [
        {
          "libelle": "newTag"
        }
      ]
    }
    """
    Then the response status code should be 200
    And the JSON node "tags" should have 4 elements

  Scenario: [POST QUESTION] Send a private question
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/questions" with body:
    """
    {
      "type": "QUESTION",
      "text": "Ceci est un message de test privé du premier projet",
      "isPrivate": true,
      "isCommentActivated": true,
      "project": "/api/projects/:idproject",
      "recipient": "/api/users/:idemilie",
      "deadline": "2018-06-14",
      "copy": [
        {
          "user": "/api/users/:idrenaud"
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
    Then the response status code should be 201
    And the JSON node "tags" should have 3 elements

  Scenario: [POST QUESTION] Send a question to the project 2
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/questions" with body:
    """
    {
      "type": "QUESTION",
      "text": "Ceci est un message de test du deuxieme projet",
      "isPrivate": false,
      "isCommentActivated": true,
      "project": "/api/projects/:idproject2",
      "recipient": "/api/users/:idemilie",
      "deadline": "2018-06-14",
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
    Then the response status code should be 201
    And the JSON node "tags" should have 3 elements
    And the JSON node "id" should be saved in "idmessage4"

  Scenario: [POST QUESTION] Send a message to renaud (with deadline datetime)
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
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
      "recipient": "/api/users/:idrenaud",
      "deadline": "2018-06-14T14:32:54.340Z",
      "copy": [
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
          "libelle": "HTML"
        },
        {
          "libelle": "CSS"
        }
      ]
    }
    """
    Then the response status code should be 201
    And the JSON node "tags" should have 4 elements
    And the JSON node "copy" should have 1 elements
    And the JSON node "id" should be saved in "idmessage2"

  Scenario: [POST QUESTION] Send again a message to renaud (with deadline datetime)
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/questions" with body:
    """
    {
      "type": "QUESTION",
      "text": "Ceci est un message de test à supprimer",
      "isPrivate": false,
      "isCommentActivated": true,
      "project": "/api/projects/:idproject",
      "recipient": "/api/users/:idrenaud",
      "deadline": "2018-06-14T14:32:54.340Z",
      "copy": [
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
          "libelle": "HTML"
        }
      ]
    }
    """
    Then the response status code should be 201
    And the JSON node "tags" should have 3 elements
    And the JSON node "copy" should have 1 elements
    And the JSON node "id" should be saved in "idmessage3"

  Scenario: [PUT MESSAGE] Set the message as private
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idmessage1" with body:
    """
    {
      "isCommentActivated": true,
      "isMessageDisabled": false
    }
    """
    Then the response status code should be 200
    And the JSON node "isCommentActivated" should be true
    And the JSON node "isMessageDisabled" should be false

  Scenario: [POST ANSWER] Answer to the first message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/answers" with body:
    """
    {
      "type": "ANSWER",
      "text": "Reponse à la premiere question",
      "isPrivate": false,
      "question": "/api/messages/:idmessage1",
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
    Then the response status code should be 201
    And the JSON node "tags" should have 3 elements
    And the JSON node "id" should be saved in "idanswermessage1"


  Scenario: [PUT MESSAGE] Set the message as read
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idanswermessage1" with body:
    """
    {
      "isRecipientRead": true
    }
    """
    Then the response status code should be 200
    And the JSON node "isRecipientRead" should be true


  Scenario: [POST COMMENT] Comment the first message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/comments" with body:
    """
    {
      "type": "COMMENT",
      "text": "Commentaire de la premiere question",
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
    Then the response status code should be 201
    And the JSON node "tags" should have 3 elements
    And the JSON node "id" should be saved in "idcommentmessage1"

   Scenario: [DELETE MESSAGE] Delete the second message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "DELETE" request to "/api/messages/:idmessage3"
    Then the response status code should be 204

  Scenario: [GET MESSAGE] Get the the first message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/messages/:idmessage1"
    Then the response status code should be 200
    And the JSON node "@type" should contain "Message"
    And the JSON node "answer.type" should contain "ANSWER"
    And the JSON node "comment[0].type" should contain "COMMENT"
    And the JSON node "isPrivate" should be false

  Scenario: [PUT MESSAGE] Change de recipient of a qestion
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idmessage1" with body:
    """
    {
      "recipient": "/api/users/:idrenaud"
    }
    """
    Then the response status code should be 403

  Scenario: [PUT MESSAGE] Update the recipient with the same recipient
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/messages/:idmessage1" with body:
    """
    {
      "recipient": "/api/users/:monid"
    }
    """
    Then the response status code should be 200
    

  Scenario: [POST TAG] Add tag to the Global Project
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/tags" with body:
    """
    {
      "libelle": "Tagin",
      "project": "/api/projects/:idproject"
    }
    """
    Then the response status code should be 201
    And the JSON node "id" should be saved in "idtagtagin"

  Scenario: [POST TAG] Create Tag and attach it to the first message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/tags" with body:
    """
    {
      "libelle": "TypeScript",
      "project": "/api/projects/:idproject",
      "message": [
        "/api/messages/:idmessage1"
      ]
    }
    """
    Then the response status code should be 201


  Scenario: [POST COPY] Add copie to the first message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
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
    Then the response status code should be 201
    And the JSON node "@type" should contain "Copy"
    And the JSON node "id" should be saved in "idcopieemilie"

  Scenario: [POST COPY] Add the same copie again to the first message
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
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

  Scenario: [PUT COPY] Mark the message as read by Emilie
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/copies/:idcopieemilie" with body:
    """
    {
      "isRead": true
    }
    """
    Then the response status code should be 200
    And the JSON node "@type" should contain "Copy"
    And the JSON node "isRead" should be true

  Scenario: [GET COPY] Get the information copy of Emilie
    Given I am authenticated as a REST user: "test7@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/copies/:idcopieemilie"
    Then the response status code should be 200
    And the JSON node "@type" should contain "Copy"
    And the JSON node "isRead" should be true

  Scenario: [DELETE COPY] Delete Emilie to the list of copies
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "DELETE" request to "/api/copies/:idcopieemilie"
    Then the response status code should be 204

  Scenario: [POST RECALLS] Send recall to question already answered
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/recalls" with body:
    """
    {
      "message": "/api/messages/:idmessage1"
    }
    """
    Then the response status code should be 400

  Scenario: [POST RECALLS] Send recall to recipient
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/recalls" with body:
    """
    {
      "message": "/api/messages/:idmessage2"
    }
    """
    Then the response status code should be 201




