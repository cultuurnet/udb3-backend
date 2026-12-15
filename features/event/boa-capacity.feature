Feature: Test declaring the maximum daily BOA capacity of an event

  Background:
    Given I am using the UDB3 base URL
    And I am using an UiTID v1 API key of consumer "uitdatabank"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I send and accept "application/json"
    And I create a minimal place and save the "url" as "placeUrl"
    And I create a minimal permanent event and save the "url" as "eventUrl"
    And I keep the value of the JSON response at "id" as "eventId"

  Scenario: Declare a limited max daily capacity
    Given I set the JSON request payload to:
    """
    {
      "type": "limited",
      "maximum": 30
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "204"
    When I send a GET request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "200"
    And the JSON response should be:
    """
    {
      "type": "limited",
      "maximum": 30
    }
    """

  Scenario: Declare an unlimited max daily capacity
    Given I set the JSON request payload to:
    """
    {
      "type": "unlimited"
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "204"
    When I send a GET request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "200"
    And the JSON response should be:
    """
    {
      "type": "unlimited"
    }
    """

  Scenario: Change a declared max daily capacity
    Given I set the JSON request payload to:
    """
    {
      "type": "limited",
      "maximum": 30
    }
    """
    And I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    And I set the JSON request payload to:
    """
    {
      "type": "unlimited"
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "204"
    When I send a GET request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "200"
    And the JSON response should be:
    """
    {
      "type": "unlimited"
    }
    """

  Scenario: Declaring a capacity leaves the event unchanged
    Given I set the JSON request payload to:
    """
    {
      "type": "limited",
      "maximum": 30
    }
    """
    And I get the event at "%{eventUrl}"
    And I keep the JSON response as "eventBefore"
    When I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "204"
    And I get the event at "%{eventUrl}"
    And the JSON response should be:
    """
    %{eventBefore}
    """

  Scenario: Reject a limited capacity without a maximum
    Given I set the JSON request payload to:
    """
    {
      "type": "limited"
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "400"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/body/invalid-data",
      "title": "Invalid body data",
      "status": 400,
      "schemaErrors": [
        {
          "jsonPointer": "/",
          "error": "The required properties (maximum) are missing"
        }
      ]
    }
    """

  Scenario: Reject an unlimited capacity with a maximum
    Given I set the JSON request payload to:
    """
    {
      "type": "unlimited",
      "maximum": 30
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "400"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/body/invalid-data",
      "title": "Invalid body data",
      "status": 400,
      "schemaErrors": [
        {
          "jsonPointer": "/",
          "error": "Property 'maximum' is not allowed"
        }
      ]
    }
    """

  Scenario: Reject an unknown capacity type
    Given I set the JSON request payload to:
    """
    {
      "type": "unknown"
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "400"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/body/invalid-data",
      "title": "Invalid body data",
      "status": 400,
      "schemaErrors": [
        {
          "jsonPointer": "/type",
          "error": "The data should match one item from enum"
        }
      ]
    }
    """

  Scenario: Reject a maximum below 1
    Given I set the JSON request payload to:
    """
    {
      "type": "limited",
      "maximum": 0
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "400"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/body/invalid-data",
      "title": "Invalid body data",
      "status": 400,
      "schemaErrors": [
        {
          "jsonPointer": "/maximum",
          "error": "Number must be greater than or equal to 1"
        }
      ]
    }
    """

  Scenario: Forbid declaring a capacity without permission on the event
    Given I am authorized as JWT provider user "invoerder_lgm"
    And I send a GET request to "/user"
    And I keep the value of the JSON response at "uuid" as "userId"
    And I set the JSON request payload to:
    """
    {
      "type": "unlimited"
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "403"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/auth/forbidden",
      "title": "Forbidden",
      "status": 403,
      "detail": "User %{userId} has no permission \"Aanbod bewerken\" on resource %{eventId}"
    }
    """

  Scenario: Return not found for an unknown event
    Given I set the JSON request payload to:
    """
    {
      "type": "unlimited"
    }
    """
    When I send a PUT request to "/events/0680f399-7768-4ba0-b33a-d4d15c21282e/boa-capacity/max-daily"
    Then the response status should be "404"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/url/not-found",
      "title": "Not Found",
      "status": 404,
      "detail": "The event with id \"0680f399-7768-4ba0-b33a-d4d15c21282e\" was not found."
    }
    """

  Scenario: Return not found for a deleted event
    Given I send a DELETE request to "%{eventUrl}"
    And I set the JSON request payload to:
    """
    {
      "type": "unlimited"
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "404"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/url/not-found",
      "title": "Not Found",
      "status": 404,
      "detail": "The event with id \"%{eventId}\" was not found."
    }
    """

  Scenario: Return not found when no capacity is declared
    When I send a GET request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "404"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/url/not-found",
      "title": "Not Found",
      "status": 404,
      "detail": "No maximum daily BOA capacity found for the event with id \"%{eventId}\"."
    }
    """

  Scenario: Forbid getting a capacity without permission on the event
    Given I am authorized as JWT provider user "invoerder_lgm"
    And I send a GET request to "/user"
    And I keep the value of the JSON response at "uuid" as "userId"
    When I send a GET request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "403"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/auth/forbidden",
      "title": "Forbidden",
      "status": 403,
      "detail": "User %{userId} has no permission \"Aanbod bewerken\" on resource %{eventId}"
    }
    """

  Scenario: Return not found when getting the capacity of an unknown event
    When I send a GET request to "/events/0680f399-7768-4ba0-b33a-d4d15c21282e/boa-capacity/max-daily"
    Then the response status should be "404"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/url/not-found",
      "title": "Not Found",
      "status": 404,
      "detail": "The event with id \"0680f399-7768-4ba0-b33a-d4d15c21282e\" was not found."
    }
    """

  Scenario: Return not found when getting the capacity of a deleted event
    Given I create a minimal permanent event and save the "id" as "deletedEventId"
    And I send a DELETE request to "/events/%{deletedEventId}"
    When I send a GET request to "/events/%{deletedEventId}/boa-capacity/max-daily"
    Then the response status should be "404"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/url/not-found",
      "title": "Not Found",
      "status": 404,
      "detail": "The event with id \"%{deletedEventId}\" was not found."
    }
    """

  Scenario: Delete a declared capacity
    Given I create a minimal permanent event and save the "id" as "eventId"
    And I set the JSON request payload to:
    """
    {
      "type": "limited",
      "maximum": 30
    }
    """
    And I send a PUT request to "/events/%{eventId}/boa-capacity/max-daily"
    When I send a DELETE request to "/events/%{eventId}/boa-capacity/max-daily"
    Then the response status should be "204"
    And the body should be ""
    When I send a GET request to "/events/%{eventId}/boa-capacity/max-daily"
    Then the response status should be "404"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/url/not-found",
      "title": "Not Found",
      "status": 404,
      "detail": "No maximum daily BOA capacity found for the event with id \"%{eventId}\"."
    }
    """

  Scenario: Delete when no capacity is declared
    Given I create a minimal permanent event and save the "id" as "eventId"
    When I send a DELETE request to "/events/%{eventId}/boa-capacity/max-daily"
    Then the response status should be "204"
    And the body should be ""
    When I send a GET request to "/events/%{eventId}/boa-capacity/max-daily"
    Then the response status should be "404"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/url/not-found",
      "title": "Not Found",
      "status": 404,
      "detail": "No maximum daily BOA capacity found for the event with id \"%{eventId}\"."
    }
    """

  Scenario: Declare a capacity again after a delete
    Given I set the JSON request payload to:
    """
    {
      "type": "limited",
      "maximum": 30
    }
    """
    And I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    And I send a DELETE request to "%{eventUrl}/boa-capacity/max-daily"
    And I set the JSON request payload to:
    """
    {
      "type": "limited",
      "maximum": 30
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "204"
    When I send a GET request to "%{eventUrl}/boa-capacity/max-daily"
    Then the response status should be "200"
    And the JSON response should be:
    """
    {
      "type": "limited",
      "maximum": 30
    }
    """

  Scenario: Forbid deleting a capacity without permission on the event
    Given I create a minimal permanent event and save the "id" as "eventId"
    And I am authorized as JWT provider user "invoerder_lgm"
    When I send a DELETE request to "/events/%{eventId}/boa-capacity/max-daily"
    Then the response status should be "403"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/auth/forbidden",
      "title": "Forbidden",
      "status": 403,
      "detail": "User 269a8217-57a5-46b1-90e3-e9d2f91d45e5 has no permission \"Aanbod bewerken\" on resource %{eventId}"
    }
    """

  Scenario: Return not found when deleting the capacity of an unknown event
    When I send a DELETE request to "/events/0680f399-7768-4ba0-b33a-d4d15c21282e/boa-capacity/max-daily"
    Then the response status should be "404"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/url/not-found",
      "title": "Not Found",
      "status": 404,
      "detail": "The event with id \"0680f399-7768-4ba0-b33a-d4d15c21282e\" was not found."
    }
    """

  Scenario: Return not found when deleting the capacity of a deleted event
    Given I create a minimal permanent event and save the "id" as "deletedEventId"
    And I send a DELETE request to "/events/%{deletedEventId}"
    When I send a DELETE request to "/events/%{deletedEventId}/boa-capacity/max-daily"
    Then the response status should be "404"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/url/not-found",
      "title": "Not Found",
      "status": 404,
      "detail": "The event with id \"%{deletedEventId}\" was not found."
    }
    """
