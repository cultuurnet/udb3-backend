Feature: Test declaring the BOA capacity of an event

  Background:
    Given I am using the UDB3 base URL
    And I am using an UiTID v1 API key of consumer "uitdatabank"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I send and accept "application/json"
    And I create a minimal place and save the "url" as "placeUrl"
    And I create a minimal permanent event and save the "url" as "eventUrl"

  Scenario: Declare a limited max daily capacity
    Given I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "limited",
        "maximum": 30
      }
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity"
    Then the response status should be "204"
    When I send a GET request to "%{eventUrl}/boa-capacity"
    Then the response status should be "200"
    And the JSON response should be:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "limited",
        "maximum": 30
      }
    }
    """

  Scenario: Declare an unlimited max daily capacity
    Given I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "unlimited"
      }
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity"
    Then the response status should be "204"
    When I send a GET request to "%{eventUrl}/boa-capacity"
    Then the response status should be "200"
    And the JSON response should be:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "unlimited"
      }
    }
    """

  Scenario: Change a declared max daily capacity
    Given I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "limited",
        "maximum": 30
      }
    }
    """
    And I send a PUT request to "%{eventUrl}/boa-capacity"
    And I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "unlimited"
      }
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity"
    Then the response status should be "204"
    When I send a GET request to "%{eventUrl}/boa-capacity"
    Then the response status should be "200"
    And the JSON response should be:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "unlimited"
      }
    }
    """

  Scenario: Declaring a capacity leaves the event unchanged
    Given I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "limited",
        "maximum": 30
      }
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity"
    And I get the event at "%{eventUrl}"
    Then the JSON response should not have "capacity"
    And the JSON response should not have "boaCapacity"
    And the JSON response should not have "measure"

  Scenario: Reject a limited capacity without a maximum
    Given I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "limited"
      }
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity"
    Then the response status should be "400"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/body/invalid-data",
      "title": "Invalid body data",
      "status": 400,
      "schemaErrors": [
        {
          "jsonPointer": "/capacity",
          "error": "The required properties (maximum) are missing"
        }
      ]
    }
    """

  Scenario: Reject an unlimited capacity with a maximum
    Given I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "unlimited",
        "maximum": 30
      }
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity"
    Then the response status should be "400"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/body/invalid-data",
      "title": "Invalid body data",
      "status": 400,
      "schemaErrors": [
        {
          "jsonPointer": "/capacity",
          "error": "Property 'maximum' is not allowed"
        }
      ]
    }
    """

  Scenario: Reject an unknown measure
    Given I set the JSON request payload to:
    """
    {
      "measure": "totalCapacity",
      "capacity": {
        "type": "unlimited"
      }
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity"
    Then the response status should be "400"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/body/invalid-data",
      "title": "Invalid body data",
      "status": 400,
      "schemaErrors": [
        {
          "jsonPointer": "/measure",
          "error": "The data should match one item from enum"
        }
      ]
    }
    """

  Scenario: Reject a maximum below 1
    Given I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "limited",
        "maximum": 0
      }
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity"
    Then the response status should be "400"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/body/invalid-data",
      "title": "Invalid body data",
      "status": 400,
      "schemaErrors": [
        {
          "jsonPointer": "/capacity/maximum",
          "error": "Number must be greater than or equal to 1"
        }
      ]
    }
    """

  Scenario: Forbid declaring a capacity without permission on the event
    Given I am authorized as JWT provider user "invoerder_lgm"
    And I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "unlimited"
      }
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity"
    Then the response status should be "403"
    And the JSON response at "detail" should include 'has no permission "Aanbod bewerken" on resource'

  Scenario: Return not found for an unknown event
    Given I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "unlimited"
      }
    }
    """
    When I send a PUT request to "/events/0680f399-7768-4ba0-b33a-d4d15c21282e/boa-capacity"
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
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "unlimited"
      }
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity"
    Then the response status should be "404"
    And the JSON response at "type" should be "https://api.publiq.be/probs/url/not-found"

  Scenario: Get no content when no capacity is declared
    When I send a GET request to "%{eventUrl}/boa-capacity"
    Then the response status should be "204"
    And the body should be ""

  Scenario: Forbid getting a capacity without permission on the event
    Given I am authorized as JWT provider user "invoerder_lgm"
    When I send a GET request to "%{eventUrl}/boa-capacity"
    Then the response status should be "403"
    And the JSON response at "type" should be "https://api.publiq.be/probs/auth/forbidden"
    And the JSON response at "detail" should include 'has no permission "Aanbod bewerken" on resource'

  Scenario: Return not found when getting the capacity of an unknown event
    When I send a GET request to "/events/0680f399-7768-4ba0-b33a-d4d15c21282e/boa-capacity"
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
    When I send a GET request to "/events/%{deletedEventId}/boa-capacity"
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
    Given I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "limited",
        "maximum": 30
      }
    }
    """
    And I send a PUT request to "%{eventUrl}/boa-capacity"
    When I send a DELETE request to "%{eventUrl}/boa-capacity"
    Then the response status should be "204"
    And the body should be ""
    When I send a GET request to "%{eventUrl}/boa-capacity"
    Then the response status should be "204"
    And the body should be ""

  Scenario: Delete when no capacity is declared
    When I send a DELETE request to "%{eventUrl}/boa-capacity"
    Then the response status should be "204"
    And the body should be ""
    When I send a GET request to "%{eventUrl}/boa-capacity"
    Then the response status should be "204"
    And the body should be ""

  Scenario: Declare a capacity again after a delete
    Given I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "limited",
        "maximum": 30
      }
    }
    """
    And I send a PUT request to "%{eventUrl}/boa-capacity"
    And I send a DELETE request to "%{eventUrl}/boa-capacity"
    And I set the JSON request payload to:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "limited",
        "maximum": 30
      }
    }
    """
    When I send a PUT request to "%{eventUrl}/boa-capacity"
    Then the response status should be "204"
    When I send a GET request to "%{eventUrl}/boa-capacity"
    Then the response status should be "200"
    And the JSON response should be:
    """
    {
      "measure": "maxDailyCapacity",
      "capacity": {
        "type": "limited",
        "maximum": 30
      }
    }
    """

  Scenario: Forbid deleting a capacity without permission on the event
    Given I create a minimal permanent event and save the "id" as "eventId"
    And I am authorized as JWT provider user "invoerder_lgm"
    When I send a DELETE request to "/events/%{eventId}/boa-capacity"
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
    When I send a DELETE request to "/events/0680f399-7768-4ba0-b33a-d4d15c21282e/boa-capacity"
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
    When I send a DELETE request to "/events/%{deletedEventId}/boa-capacity"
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
