@sapi3
Feature: Test the events grouped by place with their departure places

  Background:
    Given I am using the UDB3 base URL
    And I am using an UiTID v1 API key of consumer "uitdatabank"
    And I am authorized as JWT provider user "centraal_beheerder"
    And I send and accept "application/json"
    And I create a place from "places/place-het-depot.json" and save the "url" as "departurePlaceUrl"
    And I wait for the place with url "%{departurePlaceUrl}" to be indexed
    And I create a minimal place and save the "url" as "placeUrl"
    And I keep the value of the JSON response at "url" as "firstLocationUrl"
    And I create an event from "events/departure-places/event-with-departure-place.json" and save the "url" as "eventUrl1"
    And I create an event from "events/departure-places/event-with-departure-place.json" and save the "url" as "eventUrl2"
    And I create a minimal place and save the "url" as "placeUrl"
    And I keep the value of the JSON response at "url" as "secondLocationUrl"
    And I create an event from "events/departure-places/event-with-departure-place.json" and save the "url" as "eventUrl3"
    And I wait for the event with url "%{eventUrl1}" to be indexed
    And I wait for the event with url "%{eventUrl2}" to be indexed
    And I wait for the event with url "%{eventUrl3}" to be indexed
    And I am using the Search API v3 base URL

  @testIsolation
  Scenario: An event also counts for its departure place, and the places are sorted on their number of events
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | disableDefaultFilters | true |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 3
    And the JSON response at "member" should have 3 entries
    And the JSON response at "member/0/@id" should be "%{departurePlaceUrl}"
    And the JSON response at "member/0/name/nl" should include "Het Depot"
    And the JSON response should have "member/0/geo/latitude"
    And the JSON response should have "member/0/geo/longitude"
    And the JSON response at "member/0/eventCount" should be 3
    And the JSON response at "member/0/locationEventCount" should be 0
    And the JSON response at "member/0/departureEventCount" should be 3
    And the JSON response at "member/1/@id" should be "%{firstLocationUrl}"
    And the JSON response at "member/1/eventCount" should be 2
    And the JSON response at "member/1/locationEventCount" should be 2
    And the JSON response at "member/1/departureEventCount" should be 0
    And the JSON response at "member/2/@id" should be "%{secondLocationUrl}"
    And the JSON response at "member/2/eventCount" should be 1
    And the JSON response at "member/2/locationEventCount" should be 1
    And the JSON response at "member/2/departureEventCount" should be 0

  @testIsolation
  Scenario: The region filter matches the departure place and only returns the places in the region
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | regions               | nis-24062 |
      | disableDefaultFilters | true      |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 1
    And the JSON response at "member" should have 1 entry
    And the JSON response at "member/0/@id" should be "%{departurePlaceUrl}"
    And the JSON response at "member/0/eventCount" should be 3
    And the JSON response at "member/0/locationEventCount" should be 0
    And the JSON response at "member/0/departureEventCount" should be 3

  @testIsolation
  Scenario: The region filter leaves out the departure places outside the region
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | regions               | nis-24134 |
      | disableDefaultFilters | true      |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 2
    And the JSON response at "member" should have 2 entries
    And the JSON response at "member/0/@id" should be "%{firstLocationUrl}"
    And the JSON response at "member/0/eventCount" should be 2
    And the JSON response at "member/1/@id" should be "%{secondLocationUrl}"
    And the JSON response at "member/1/eventCount" should be 1

  @testIsolation
  Scenario: The bounds filter leaves out the departure places outside the bounds
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | bounds                | 50.95,4.85\|51.05,5.1 |
      | disableDefaultFilters | true                   |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 2
    And the JSON response at "member" should have 2 entries
    And the JSON response at "member/0/@id" should be "%{firstLocationUrl}"
    And the JSON response at "member/0/eventCount" should be 2
    And the JSON response at "member/1/@id" should be "%{secondLocationUrl}"
    And the JSON response at "member/1/eventCount" should be 1

  @testIsolation
  Scenario: The distance filter leaves out the places outside the distance
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | coordinates           | 50.88,4.70 |
      | distance              | 5km        |
      | disableDefaultFilters | true       |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 1
    And the JSON response at "member" should have 1 entry
    And the JSON response at "member/0/@id" should be "%{departurePlaceUrl}"
    And the JSON response at "member/0/departureEventCount" should be 3

  @testIsolation
  Scenario: Several geo filters have to match the same place
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | regions               | nis-24062              |
      | bounds                | 50.95,4.85\|51.05,5.1 |
      | disableDefaultFilters | true                   |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 0
    And the JSON response at "member" should have 0 entries

  @testIsolation
  Scenario: The postal code keeps filtering on the location, so the departure places outside it still count
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | postalCode            | 3271 |
      | disableDefaultFilters | true |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 3
    And the JSON response at "member/0/@id" should be "%{departurePlaceUrl}"
    And the JSON response at "member/0/locationEventCount" should be 0
    And the JSON response at "member/0/departureEventCount" should be 3
    And the JSON response at "member/1/@id" should be "%{firstLocationUrl}"
    And the JSON response at "member/2/@id" should be "%{secondLocationUrl}"

  @testIsolation
  Scenario: The postal code of a departure place doesn't match its events
    When I send a GET request to "/events/grouped-by-place" with parameters:
      | postalCode            | 3000 |
      | disableDefaultFilters | true |
    Then the response status should be "200"
    And the JSON response at "totalItems" should be 0
    And the JSON response at "member" should have 0 entries
