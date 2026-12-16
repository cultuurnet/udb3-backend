@sapi3
Feature: Test the events grouped by place

  Background:
    Given I am using the UDB3 base URL
    And I am using an UiTID v1 API key of consumer "uitdatabank"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I send and accept "application/json"

  @testIsolation
  Scenario: The place with the most events comes first, with its number of events
    Given I create a minimal place and save the "url" as "placeUrl"
    And I keep the value of the JSON response at "url" as "placeWithOneEventUrl"
    And I create an event from "events/event-minimal-permanent.json" and save the "url" as "eventUrl1"
    And I create a minimal place and save the "url" as "placeUrl"
    And I keep the value of the JSON response at "url" as "placeWithTwoEventsUrl"
    And I create an event from "events/event-minimal-permanent.json" and save the "url" as "eventUrl2"
    And I create an event from "events/event-minimal-permanent.json" and save the "url" as "eventUrl3"
    And I wait for the event with url "%{eventUrl1}" to be indexed
    And I wait for the event with url "%{eventUrl2}" to be indexed
    And I wait for the event with url "%{eventUrl3}" to be indexed
    And I am using the Search API v3 base URL
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | disableDefaultFilters | true |
    Then the response status should be "200"
    And the JSON response at "@type" should be "PagedCollection"
    And the JSON response at "totalItems" should be 2
    And the JSON response at "member" should have 2 entries
    And the JSON response at "member/0/@id" should be "%{placeWithTwoEventsUrl}"
    And the JSON response at "member/0/eventCount" should be 2
    And the JSON response at "member/1/@id" should be "%{placeWithOneEventUrl}"
    And the JSON response at "member/1/eventCount" should be 1
    And the JSON response should have "member/0/geo/latitude"

  @testIsolation
  Scenario: start skips the places with the most events and limit caps the number of places
    Given I create a minimal place and save the "url" as "placeUrl"
    And I create an event from "events/event-minimal-permanent.json" and save the "url" as "eventUrl1"
    And I create a minimal place and save the "url" as "placeUrl"
    And I create an event from "events/event-minimal-permanent.json" and save the "url" as "eventUrl2"
    And I create an event from "events/event-minimal-permanent.json" and save the "url" as "eventUrl3"
    And I wait for the event with url "%{eventUrl1}" to be indexed
    And I wait for the event with url "%{eventUrl2}" to be indexed
    And I wait for the event with url "%{eventUrl3}" to be indexed
    And I am using the Search API v3 base URL
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | disableDefaultFilters | true |
      | start                 | 1    |
      | limit                 | 1    |
    Then the response status should be "200"
    And the JSON response at "itemsPerPage" should be 1
    And the JSON response at "totalItems" should be 2
    And the JSON response at "member" should have 1 entry
    And the JSON response at "member/0/eventCount" should be 1

  @testIsolation
  Scenario: Places with the same number of events are sorted on their id
    Given I create a random uuid starting with "f" and keep it as "placeIdHigh"
    And I create a random uuid starting with "0" and keep it as "placeIdLow"
    And I import a new place from "places/place-with-required-fields.json" with id "%{placeIdHigh}" and save the "url" as "placeUrl"
    And I create an event from "events/event-minimal-permanent.json" and save the "url" as "eventUrl1"
    And I import a new place from "places/place-with-required-fields.json" with id "%{placeIdLow}" and save the "url" as "placeUrl"
    And I create an event from "events/event-minimal-permanent.json" and save the "url" as "eventUrl2"
    And I wait for the event with url "%{eventUrl1}" to be indexed
    And I wait for the event with url "%{eventUrl2}" to be indexed
    And I am using the Search API v3 base URL
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | disableDefaultFilters | true |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 2
    And the JSON response at "member/0/@id" should include "%{placeIdLow}"
    And the JSON response at "member/0/eventCount" should be 1
    And the JSON response at "member/1/@id" should include "%{placeIdHigh}"
    And the JSON response at "member/1/eventCount" should be 1

  @testIsolation
  Scenario: The search filters decide which events are counted
    Given I create a minimal place and save the "url" as "placeUrl"
    And I create an event from "events/event-children-only.json" and save the "url" as "childrenEventUrl"
    And I create an event from "events/event-minimal-permanent.json" and save the "url" as "otherEventUrl"
    And I wait for the event with url "%{childrenEventUrl}" to be indexed
    And I wait for the event with url "%{otherEventUrl}" to be indexed
    And I am using the Search API v3 base URL
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | childrenOnly          | true |
      | disableDefaultFilters | true |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 1
    And the JSON response at "member/0/eventCount" should be 1

  @testIsolation
  Scenario: An online event is not counted for any place
    Given I create a minimal place and save the "url" as "placeUrl"
    And I create an event from "events/event-minimal-permanent.json" and save the "url" as "eventUrl"
    And I create an event from "events/attendance-mode/event-with-attendance-mode-online-and-online-url.json" and save the "url" as "onlineEventUrl"
    And I wait for the event with url "%{eventUrl}" to be indexed
    And I wait for the event with url "%{onlineEventUrl}" to be indexed
    And I am using the Search API v3 base URL
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | disableDefaultFilters | true |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 1
    And the JSON response at "member" should have 1 entry
    And the JSON response at "member/0/eventCount" should be 1

  @testIsolation
  Scenario: An event whose location is also its departure place counts once, and in both role counts
    Given I create a minimal place and save the "url" as "placeUrl"
    And I keep the value of the JSON response at "url" as "departurePlaceUrl"
    And I wait for the place with url "%{placeUrl}" to be indexed
    And I create an event from "events/departure-places/event-with-departure-place.json" and save the "url" as "eventUrl"
    And I wait for the event with url "%{eventUrl}" to be indexed
    And I am using the Search API v3 base URL
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | disableDefaultFilters | true |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 1
    And the JSON response at "member/0/@id" should be "%{placeUrl}"
    And the JSON response at "member/0/eventCount" should be 1
    And the JSON response at "member/0/locationEventCount" should be 1
    And the JSON response at "member/0/departureEventCount" should be 1

  @testIsolation
  Scenario: Without matching events there are no places
    Given I am using the Search API v3 base URL
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | disableDefaultFilters | true |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 0
    And the JSON response at "member" should have 0 entries

  Scenario: The limit can't go above the maximum
    Given I am using the Search API v3 base URL
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | limit | 2001 |
    Then the response status should be "404"

  Scenario Outline: A parameter that only shapes a list of events is refused
    Given I am using the Search API v3 base URL
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | <parameter> | <value> |
    Then the response status should be "404"
    And the JSON response at "detail" should include "<name>"
    And the JSON response at "detail" should include "is not supported when grouping events by place"

    Scenarios: Grouping, sorting and facets
      | parameter     | value        | name    |
      | groupBy       | productionId | groupBy |
      | sort[created] | asc          | sort    |
      | facets[]      | regions      | facets  |

    Scenarios: Embedding
      | parameter                | value   | name                   |
      | embed                    | true    | embed                  |
      | embedUitpasPrices        | true    | embedUitpasPrices      |
      | embedCalendarSummaries[] | md-text | embedCalendarSummaries |
