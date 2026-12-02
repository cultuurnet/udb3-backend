Feature: Test the Ticketmatic integration

  # Every event with the Ticketmatic test link shares one identifier, so a push also reaches the events of other
  # scenarios. Each scenario only checks its own events and deletes them at the end, which removes their registration.

  Background:
    Given I am using the UDB3 base URL
    And I am using an UiTID v1 API key of consumer "uitdatabank"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I send and accept "application/json"
    And I create a place from "places/place.json" and save the "url" as "placeUrl"
    And I set the variable "reservationLink" to "https://leuven-school-met-cultuur.test.ticketmatic.com/30cc_testticketmaticcom/register/15960"

  Scenario: A date with a Ticketmatic reservation link gets its availability from Ticketmatic
    Given I create an event from "events/ticketmatic/event-with-ticketmatic-link.json" and save the "url" as "eventUrl"
    When I get the event at "%{eventUrl}"
    Then the JSON response at "subEvent/0/bookingAvailability/type" should be "Available"
    And the JSON response at "subEvent/1/bookingAvailability/type" should be "Unavailable"
    And I delete the event at "%{eventUrl}"

  Scenario: A Ticketmatic reservation link with capitals is registered too
    Given I set the variable "reservationLink" to "https://Leuven-School-Met-Cultuur.test.ticketmatic.com/30CC_testticketmaticcom/register/15960"
    And I create an event from "events/ticketmatic/event-with-ticketmatic-link.json" and save the "url" as "eventUrl"
    When I get the event at "%{eventUrl}"
    Then the JSON response at "subEvent/0/bookingAvailability/type" should be "Available"
    And I delete the event at "%{eventUrl}"

  Scenario: A Ticketmatic reservation link added with a calendar update is registered
    Given I create an event from "events/event-with-single-calendar.json" and save the "url" as "eventUrl"
    And I set the JSON request payload from "events/ticketmatic/calendar-with-ticketmatic-link.json"
    When I send a PUT request to "%{eventUrl}/calendar"
    Then the response status should be "204"
    And I get the event at "%{eventUrl}"
    And the JSON response at "subEvent/0/bookingAvailability/type" should be "Available"
    And the JSON response at "subEvent/1/bookingAvailability/type" should be "Unavailable"
    And I delete the event at "%{eventUrl}"

  Scenario: Ticketmatic updates the availability of the dates with its reservation link
    Given I create an event from "events/ticketmatic/event-with-ticketmatic-link.json" and save the "url" as "eventUrl"
    And I am authorized with an OAuth client access token for "ticketmatic"
    And I set the variable "bookingAvailabilityType" to "Unavailable"
    And I set the JSON request payload from "ticketing/booking-availability.json"
    When I send a POST request to "/ticketing/booking-availability/"
    Then the response status should be "204"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I get the event at "%{eventUrl}"
    And the JSON response at "subEvent/0/bookingAvailability/type" should be "Unavailable"
    And the JSON response at "subEvent/1/bookingAvailability/type" should be "Unavailable"

    Given I am authorized with an OAuth client access token for "ticketmatic"
    And I set the variable "bookingAvailabilityType" to "Available"
    And I set the JSON request payload from "ticketing/booking-availability.json"
    When I send a POST request to "/ticketing/booking-availability/"
    Then the response status should be "204"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I get the event at "%{eventUrl}"
    And the JSON response at "subEvent/0/bookingAvailability/type" should be "Available"
    And the JSON response at "subEvent/1/bookingAvailability/type" should be "Unavailable"
    And I delete the event at "%{eventUrl}"

  Scenario: Ticketmatic updates every date with the same reservation link
    Given I create an event from "events/ticketmatic/event-with-ticketmatic-link-on-two-dates.json" and save the "url" as "eventUrl"
    And I am authorized with an OAuth client access token for "ticketmatic"
    And I set the variable "bookingAvailabilityType" to "Unavailable"
    And I set the JSON request payload from "ticketing/booking-availability.json"
    When I send a POST request to "/ticketing/booking-availability/"
    Then the response status should be "204"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I get the event at "%{eventUrl}"
    And the JSON response at "subEvent/0/bookingAvailability/type" should be "Unavailable"
    And the JSON response at "subEvent/1/bookingAvailability/type" should be "Unavailable"
    And I delete the event at "%{eventUrl}"

  Scenario: Ticketmatic updates a copied event too
    Given I create an event from "events/ticketmatic/event-with-ticketmatic-link.json" and save the "id" as "eventId"
    And I set the JSON request payload from "events/ticketmatic/calendar-with-ticketmatic-link.json"
    And I send a POST request to "/events/%{eventId}/copies"
    And the response status should be "201"
    And I keep the value of the JSON response at "eventId" as "copyId"
    And I get the event at "/events/%{copyId}"
    And the JSON response at "subEvent/0/bookingAvailability/type" should be "Available"
    And I am authorized with an OAuth client access token for "ticketmatic"
    And I set the variable "bookingAvailabilityType" to "Unavailable"
    And I set the JSON request payload from "ticketing/booking-availability.json"
    When I send a POST request to "/ticketing/booking-availability/"
    Then the response status should be "204"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I get the event at "/events/%{eventId}"
    And the JSON response at "subEvent/0/bookingAvailability/type" should be "Unavailable"
    And I get the event at "/events/%{copyId}"
    And the JSON response at "subEvent/0/bookingAvailability/type" should be "Unavailable"
    And I delete the event at "/events/%{eventId}"
    And I delete the event at "/events/%{copyId}"

  Scenario: Ticketmatic sets its waiting list on the date when the link is registered
    Given I set the variable "reservationLink" to "https://leuven-school-met-cultuur.test.ticketmatic.com/30cc_testticketmaticcom/register/15546"
    And I create an event from "events/ticketmatic/event-with-ticketmatic-link.json" and save the "url" as "eventUrl"
    When I get the event at "%{eventUrl}"
    Then the JSON response at "subEvent/0/bookingAvailability/type" should be "Available"
    And the JSON response at "subEvent/0/bookingAvailability/waitingListUrl" should be "https://leuven-school-met-cultuur.test.ticketmatic.com/30cc_testticketmaticcom/waitinglist/15546"
    And I delete the event at "%{eventUrl}"

  Scenario: A waiting list entered by the user is kept when Ticketmatic has none
    Given I set the variable "waitingListUrl" to "https://www.publiq.be/wachtlijst"
    And I create an event from "events/ticketmatic/event-with-ticketmatic-link-and-waiting-list.json" and save the "url" as "eventUrl"
    And I get the event at "%{eventUrl}"
    And the JSON response at "subEvent/0/bookingAvailability/type" should be "Available"
    And the JSON response at "subEvent/0/bookingAvailability/waitingListUrl" should be "https://www.publiq.be/wachtlijst"
    And I am authorized with an OAuth client access token for "ticketmatic"
    And I set the variable "bookingAvailabilityType" to "Unavailable"
    And I set the JSON request payload from "ticketing/booking-availability.json"
    When I send a POST request to "/ticketing/booking-availability/"
    Then the response status should be "204"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I get the event at "%{eventUrl}"
    And the JSON response at "subEvent/0/bookingAvailability/type" should be "Unavailable"
    And the JSON response at "subEvent/0/bookingAvailability/waitingListUrl" should be "https://www.publiq.be/wachtlijst"
    And I delete the event at "%{eventUrl}"

  Scenario: Ticketmatic sets its waiting list with a push and clears it again
    Given I create an event from "events/ticketmatic/event-with-ticketmatic-link.json" and save the "url" as "eventUrl"
    And I am authorized with an OAuth client access token for "ticketmatic"
    And I set the variable "bookingAvailabilityType" to "Unavailable"
    And I set the variable "waitingListUrl" to "https://leuven-school-met-cultuur.test.ticketmatic.com/30cc_testticketmaticcom/waitinglist/15960"
    And I set the JSON request payload from "ticketing/booking-availability-with-waiting-list.json"
    When I send a POST request to "/ticketing/booking-availability/"
    Then the response status should be "204"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I get the event at "%{eventUrl}"
    And the JSON response at "subEvent/0/bookingAvailability/waitingListUrl" should be "https://leuven-school-met-cultuur.test.ticketmatic.com/30cc_testticketmaticcom/waitinglist/15960"

    Given I am authorized with an OAuth client access token for "ticketmatic"
    And I set the variable "bookingAvailabilityType" to "Available"
    And I set the JSON request payload from "ticketing/booking-availability.json"
    When I send a POST request to "/ticketing/booking-availability/"
    Then the response status should be "204"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I get the event at "%{eventUrl}"
    And the JSON response at "subEvent/0/bookingAvailability/type" should be "Available"
    And the JSON response should not have "subEvent/0/bookingAvailability/waitingListUrl"
    And I delete the event at "%{eventUrl}"

  Scenario: Ticketmatic no longer updates a date after its reservation link was removed
    Given I create an event from "events/ticketmatic/event-with-ticketmatic-link.json" and save the "url" as "eventUrl"
    And I set the JSON request payload from "events/ticketmatic/calendar-without-ticketmatic-link.json"
    And I send a PUT request to "%{eventUrl}/calendar"
    And the response status should be "204"
    And I am authorized with an OAuth client access token for "ticketmatic"
    And I set the variable "bookingAvailabilityType" to "Available"
    And I set the JSON request payload from "ticketing/booking-availability.json"
    When I send a POST request to "/ticketing/booking-availability/"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I get the event at "%{eventUrl}"
    Then the JSON response at "subEvent/0/bookingAvailability/type" should be "Unavailable"
    And the JSON response at "subEvent/1/bookingAvailability/type" should be "Unavailable"
    And I delete the event at "%{eventUrl}"

  Scenario: Other clients can not update the availability of reservation links
    Given I am authorized with an OAuth client access token for "test_client"
    And I set the variable "bookingAvailabilityType" to "Unavailable"
    And I set the JSON request payload from "ticketing/booking-availability.json"
    When I send a POST request to "/ticketing/booking-availability/"
    Then the response status should be "403"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/auth/forbidden",
      "title": "Forbidden",
      "status": 403,
      "detail": "Only ticket sales providers can update the availability of reservation links."
    }
    """

  Scenario: An unknown identifier is not found
    Given I am authorized with an OAuth client access token for "ticketmatic"
    And I set the JSON request payload to:
    """
    {
      "identifier": "ticketmatic:30cc_testticketmaticcom:0",
      "type": "Unavailable"
    }
    """
    When I send a POST request to "/ticketing/booking-availability/"
    Then the response status should be "404"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/url/not-found",
      "title": "Not Found",
      "status": 404,
      "detail": "No reservation link is registered with identifier \"ticketmatic:30cc_testticketmaticcom:0\"."
    }
    """

  Scenario: An update without availability type is rejected
    Given I am authorized with an OAuth client access token for "ticketmatic"
    And I set the JSON request payload to:
    """
    {
      "identifier": "ticketmatic:30cc_testticketmaticcom:15960"
    }
    """
    When I send a POST request to "/ticketing/booking-availability/"
    Then the response status should be "400"
    And the JSON response should be:
    """
    {
      "schemaErrors": [
        {
          "error": "The required properties (type) are missing",
          "jsonPointer": "/"
        }
      ],
      "status": 400,
      "title": "Invalid body data",
      "type": "https://api.publiq.be/probs/body/invalid-data"
    }
    """

  Scenario: Cultuurkuur looks up the events of a Ticketmatic identifier
    Given I create an event from "events/ticketmatic/event-with-ticketmatic-link.json" and save the "url" as "eventUrl"
    And I create an event from "events/ticketmatic/event-with-ticketmatic-link.json" and save the "url" as "otherEventUrl"
    And I am authorized with an OAuth client access token for "cultuurkuur"
    When I send a GET request to "/ticketing/registrations/?identifiers=ticketmatic:30cc_testticketmaticcom:15960"
    Then the response status should be "200"
    And the JSON response at "registrations/0/identifier" should be "ticketmatic:30cc_testticketmaticcom:15960"
    And the JSON response at "registrations/0/events" should include "%{eventUrl}"
    And the JSON response at "registrations/0/events" should include "%{otherEventUrl}"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I delete the event at "%{eventUrl}"
    And I delete the event at "%{otherEventUrl}"

  Scenario: Cultuurkuur no longer gets an event after its Ticketmatic link was removed or the event was deleted
    Given I create an event from "events/ticketmatic/event-with-ticketmatic-link.json" and save the "url" as "deletedEventUrl"
    And I delete the event at "%{deletedEventUrl}"
    And I create an event from "events/ticketmatic/event-with-ticketmatic-link.json" and save the "url" as "eventWithoutLinkUrl"
    And I set the JSON request payload from "events/ticketmatic/calendar-without-ticketmatic-link.json"
    And I send a PUT request to "%{eventWithoutLinkUrl}/calendar"
    And the response status should be "204"
    And I am authorized with an OAuth client access token for "cultuurkuur"
    When I send a GET request to "/ticketing/registrations/?identifiers=ticketmatic:30cc_testticketmaticcom:15960"
    Then the response status should be "200"
    And the JSON response at "registrations/0/events" should not include "%{eventWithoutLinkUrl}"
    And the JSON response at "registrations/0/events" should not include "%{deletedEventUrl}"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I delete the event at "%{eventWithoutLinkUrl}"

  Scenario: An unknown Ticketmatic identifier gets no events
    Given I am authorized with an OAuth client access token for "cultuurkuur"
    When I send a GET request to "/ticketing/registrations/?identifiers=ticketmatic:30cc_testticketmaticcom:0"
    Then the response status should be "200"
    And the JSON response should be:
    """
    {
      "registrations": [
        {
          "identifier": "ticketmatic:30cc_testticketmaticcom:0",
          "events": []
        }
      ]
    }
    """

  Scenario: A lookup without identifiers is not found
    Given I am authorized with an OAuth client access token for "cultuurkuur"
    When I send a GET request to "/ticketing/registrations/"
    Then the response status should be "404"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/url/not-found",
      "title": "Not Found",
      "status": 404,
      "detail": "Query parameter identifiers is missing."
    }
    """

  Scenario: Other clients can not look up the events of Ticketmatic identifiers
    Given I am authorized with an OAuth client access token for "ticketmatic"
    When I send a GET request to "/ticketing/registrations/?identifiers=ticketmatic:30cc_testticketmaticcom:15960"
    Then the response status should be "403"
    And the JSON response should be:
    """
    {
      "type": "https://api.publiq.be/probs/auth/forbidden",
      "title": "Forbidden",
      "status": 403,
      "detail": "This client is not allowed to look up the events of registrations."
    }
    """
