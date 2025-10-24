Feature: Manage User
  In order to manage User
  I need to be able to create, retrieve, update and delete them through the API.

  @dropSchema
  @createSchema
  Scenario: [POST USER] Create a user Fabrice Pastorek
  	When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/register" with body:
    """
    {
  	  "email": "test1@test.com",
  	  "gender": "Male",
  	  "givenName": "Fabrice",
  	  "familyName": "Pastorek",
  	  "jobTitle": "Ingenieur en Informatique",
  	  "description": "Architecte logiciel developper d'application",
  	  "telephone": "0676884319",
  	  "country": "FR",
  	  "plainPassword": "Password86"
  	}
    """
    Then the response status code should be 201
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/ld+json; charset=utf-8"
    And the JSON node "@type" should contain "http://schema.org/Person"
    And the JSON node "id" should be saved in "monid"


  Scenario: [POST USER] Create a user Fabrice Pastorek 2
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/register" with body:
    """
    {
      "email": "test0@test.com",
      "gender": "Male",
      "givenName": "Fabrice",
      "familyName": "Pastorek",
      "jobTitle": "Ingenieur en Informatique",
      "description": "Architecte logiciel developper d'application",
      "telephone": "0676884319",
      "country": "FR",
      "plainPassword": "Password86"
    }
    """
    Then the response status code should be 201
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/ld+json; charset=utf-8"
    And the JSON node "@type" should contain "http://schema.org/Person"
    And the JSON node "fullName" should contain "Fabrice Pastorek 2"

  Scenario: [POST USER] Create a user with profil image
    When I send a multipart "POST" request to "/api/pub/register" with form data:
      | email            | gender             | givenName  | familyName | jobTitle        | description | telephone  | country  | plainPassword | imageFile  |
      | test23@test.com  | Male               | Avatar     | Colombiana | Danseuse etoile | Cool        | 0676884319 | FR   | Password86    | avatar.jpg |
    Then the Guzzle JSON node "id" should be saved in "iduserwithimage1"

  Scenario: [POST USER] Create a user Renaud
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/register" with body:
    """
    {
      "email": "test6@test.com",
      "gender": "Male",
      "givenName": "Renaud",
      "familyName": "Mazaleyrat",
      "jobTitle": "Graphiste designer",
      "description": "Graphiste au niveau de la société Eden Factory",
      "telephone": "0676884319",
      "country": "FR",
      "plainPassword": "Password86"
    }
    """
    Then the response status code should be 201
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/ld+json; charset=utf-8"
    And the JSON node "@type" should contain "http://schema.org/Person"
    And the JSON node "id" should be saved in "idrenaud"

  Scenario: [LOGIN USER] Try login a user without enabling his account
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/login" with body:
    """
    {
      "email": "test1@test.com",
      "plainPassword": "Password86"
    }
    """
    Then the response status code should be 403
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/problem+json; charset=utf-8"
    And the user with email "test1@test.com" should be activated


  Scenario: [LOGIN USER] Try to login the user again after enabling his account
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/login" with body:
    """
    {
      "email": "test1@test.com",
      "plainPassword": "Password86"
    }
    """
    Then the response status code should be 200
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/json"
    And the response should contain "token"

  Scenario: [LOGIN USER] I try authenticate with invalid credentials
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/login" with body:
    """
    {
      "email": "test1@test.com",
      "plainPassword": "WRONG PASSWORD"
    }
    """
    Then the response status code should be 401

  Scenario: [LOGIN USER] I try authenticate with invalid json
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a POST request to "/api/pub/login" with body:
    """
    {
    }
    """
    Then the response status code should be 400

  Scenario: [FORGET PWD] Forget password request
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a POST request to "/api/pub/forgot-password-request" with body:
    """
    {
      "email": "fordiagne@gmail.com"
    }
    """
    Then the response status code should be 204
    And the token of user "fordiagne@gmail.com" should be saved in "tokenfor"


  Scenario: [RESET PWD] Reset the password
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a POST request to "/api/pub/reset-password-confirmation" with body:
    """
    {
      "passwordResetToken": ":tokenfor",
      "plainPassword": "TheNewPassword86"
    }
    """
    Then the response status code should be 204

  Scenario: [LOGIN USER] Login attempt after changing password
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/login" with body:
    """
    {
      "email": "fordiagne@gmail.com",
      "plainPassword": "TheNewPassword86"
    }
    """
    Then the response status code should be 200
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/json"
    And the response should contain "token"

  Scenario: [RENEW CONFIRMAIL] Renew user confirmation on user already activated
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a POST request to "/api/pub/renew-user-confirmation" with body:
    """
    {
      "email": "fordiagne@gmail.com"
    }
    """
    Then the response status code should be 403

  Scenario: [RENEW CONFIRMAIL] Renew user confirmation on user not activated
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a POST request to "/api/pub/renew-user-confirmation" with body:
    """
    {
      "email": "test2@test.com"
    }
    """
    Then the response status code should be 204
    And on entity "User" the field "ConfirmationToken" where "Email" eq "test2@test.com" should be saved in "tokenconf"

  Scenario: [ENABLE ACCOUNT] Enable the account with confirmation token
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/user-confirmation" with body:
    """
    {
      "confirmationToken": ":tokenconf"
    }
    """
    Then the response status code should be 204

  Scenario: [LOGIN USER] Login attempt after enabling the user
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/login" with body:
    """
    {
      "email": "test2@test.com",
      "plainPassword": "Password86"
    }
    """
    Then the response status code should be 200
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/json"
    And the response should contain "token"
    And the JSON node "id" should be saved in "idmarc"

  Scenario: [LOGIN USER] Login attempt after enabling the user
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/login" with body:
    """
    {
      "email": "test31@test.com",
      "plainPassword": "Password86"
    }
    """
    Then the response status code should be 200
    And the JSON node "id" should be saved in "idemmanuel"


  Scenario: [LOGIN USER] Login as a user David to get his ID
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/login" with body:
    """
    {
      "email": "test30@test.com",
      "plainPassword": "Password86"
    }
    """
    Then the response status code should be 200
    And the JSON node "id" should be saved in "idnicolas"

  Scenario: [LOGIN USER] Login attempt thoma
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
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/json"
    And the response should contain "token"
    And the JSON node "id" should be saved in "idthomas"


  Scenario: [PUT USER] Update user thomas fullname
    Given I am authenticated as a REST user: "test4@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/users/:idthomas" with body:
    """
    {
      "givenName": "Fabrice",
      "familyName": "Pastorek"
    }
    """
    Then the response status code should be 200
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/ld+json; charset=utf-8"
    And the JSON node "fullName" should contain "Fabrice Pastorek 3"

  Scenario: [PUT USER] Update user change password without setting oldpassword
    Given I am authenticated as a REST user: "test2@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/users/:idmarc" with body:
    """
    {
      "plainPassword": "TheNewPassword86"
    }
    """
    Then the response status code should be 400
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/ld+json; charset=utf-8"

  Scenario: [PUT USER] Update user change profil picture
    Given I am authenticated as a REST user: "test2@test.com" with password: "Password86"
    When I send a multipart "POST" request to "/api/users/:idmarc/profil" with form data:
      | imageFile       |
      | marc-avatar.png |

  Scenario: [PUT USER] Update user change password 
    Given I am authenticated as a REST user: "test2@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/users/:idmarc" with body:
    """
    {
      "plainPassword": "TheNewPassword86",
      "oldPassword": "Password86"
    }
    """
    Then the response status code should be 200
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/ld+json; charset=utf-8"

  Scenario: [LOGIN USER] Login attempt after changing password
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "POST" request to "/api/pub/login" with body:
    """
    {
      "email": "test2@test.com",
      "plainPassword": "TheNewPassword86"
    }
    """
    Then the response status code should be 200
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/json"
    And the response should contain "token"

  Scenario: [PUT USER] Change Email of user without setting oldPassword
    Given I am authenticated as a REST user: "test2@test.com" with password: "TheNewPassword86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/users/:idmarc" with body:
    """
    {
      "newemail": "test42@test.com"
    }
    """
    Then the response status code should be 400
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/ld+json; charset=utf-8"

  Scenario: [PUT USER] Change Email of user
    Given I am authenticated as a REST user: "test2@test.com" with password: "TheNewPassword86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "PUT" request to "/api/users/:idmarc" with body:
    """
    {
      "newemail": "test42@test.com",
      "oldPassword": "TheNewPassword86"
    }
    """
    Then the response status code should be 200
    And the response should be in JSON
    And the header "Content-Type" should be equal to "application/ld+json; charset=utf-8"


  Scenario: [GET CONTACTS] Get the list of my own contact
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/contacts"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/User"

  Scenario: [GET USERS] Get the list of all users
    Given I am authenticated as a REST user: "test1@test.com" with password: "Password86"
    When I add "Content-Type" header equal to "application/ld+json"
    And I add "Accept" header equal to "application/ld+json"
    And I send a "GET" request to "/api/users"
    Then the response status code should be 200
    And the JSON node "@context" should contain "/api/contexts/User"