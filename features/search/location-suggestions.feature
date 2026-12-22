@sapi3
Feature: Test the location suggestions for search on route

  Background:
    Given I am using the Search API v3 base URL
    And I am using an UiTID v1 API key of consumer "uitdatabank"
    And I send and accept "application/json"

  Scenario Outline: The first suggestion for what a user types
    When I send a GET request to "/location-suggestions" with parameters:
      | q | <typed> |
    Then the response status should be "200"
    And the JSON response at "member/0/label" should be "<first suggestion>"

    Scenarios: Every typed word must match, the last one may be the beginning of a word
      | typed                    | first suggestion                         |
      | lentedreef leuven        | Lentedreef, 3010 Kessel-Lo               |
      | lentedreef leuv          | Lentedreef, 3010 Kessel-Lo               |
      | kerkstraat gent          | Kerkstraat, 9050 Gent                    |
      | henegouwenkaai molenbeek | Henegouwenkaai, 1080 Sint-Jans-Molenbeek |

    Scenarios: Capitals, accents and punctuation do not matter
      | typed                    | first suggestion                         |
      | LENTEDREEF KESSEL-LO     | Lentedreef, 3010 Kessel-Lo               |
      | rue des brasseurs liege  | Rue des Brasseurs, 4000 Liège            |
      | o l v ten steenstraat    | O.L.V. ten Steenstraat, 3300 Tienen      |

    Scenarios: Without a number the street is suggested, not its house numbers
      | typed                    | first suggestion                         |
      | martelarenplein          | Martelarenplein, 3000 Leuven             |

    Scenarios: With a number the address is suggested
      | typed                    | first suggestion                         |
      | martelarenplein 12       | Martelarenplein 12, 3000 Leuven          |

    Scenarios: A number at the end matches a whole house number, not the beginning of a number or postal code
      | typed                    | first suggestion                         |
      | kessel-lo lentedreef 2   | Lentedreef 2, 3010 Kessel-Lo             |
      | zelzate kerkstraat 90    | Kerkstraat 90, 9060 Zelzate              |

    Scenarios: A street named exactly what is typed comes before streets that only start with it
      | typed                    | first suggestion                         |
      | bisschoppenhof           | Bisschoppenhof, 3150 Haacht              |

    Scenarios: Of streets with the same name, the one with the most addresses comes first
      | typed                    | first suggestion                         |
      | lentedreef               | Lentedreef, 8930 Menen                   |

    Scenarios: A municipality whose name is typed comes first, in any of its languages
      | typed                    | first suggestion                         |
      | leuven                   | Leuven                                   |
      | gand                     | Gent                                     |

    Scenarios: Of the municipalities and streets that start with what is typed, the one with the most addresses comes first
      | typed                    | first suggestion                         |
      | ant                      | Antwerpen                                |
      | sint                     | Sint-Niklaas                             |

    Scenarios: A sub-municipality whose name or postal code is typed comes first
      | typed                    | first suggestion                         |
      | kessel-lo                | Kessel-Lo (3010)                         |
      | 3010                     | Kessel-Lo (3010)                         |
      | 3000                     | Leuven (3000)                            |

    Scenarios: Only numbers is a postal code being typed, and the sub-municipality with the most addresses comes first
      | typed                    | first suggestion                         |
      | 30                       | Kessel-Lo (3010)                         |
      | 300                      | Leuven (3000)                            |

  Scenario Outline: The first suggestion for what a user types near a location
    When I send a GET request to "/location-suggestions" with parameters:
      | q           | <typed>       |
      | coordinates | <coordinates> |
    Then the response status should be "200"
    And the JSON response at "member/0/label" should be "<first suggestion>"

    Scenarios: Of streets with the same name, the one closest to the user comes first, even when a street further away has more addresses
      | typed          | coordinates    | first suggestion            |
      | lentedreef     | 50.8896,4.7202 | Lentedreef, 3010 Kessel-Lo  |
      | kerkstraat     | 51.2005,3.8097 | Kerkstraat, 9060 Zelzate    |

    Scenarios: A street named exactly what is typed still comes before a closer street that only starts with it
      | typed          | coordinates    | first suggestion            |
      | bisschoppenhof | 51.2194,4.4025 | Bisschoppenhof, 3150 Haacht |

  Scenario Outline: Coordinates that are not a single lat,lon value are refused
    When I send a GET request to "/location-suggestions" with parameters:
      | q           | lentedreef    |
      | coordinates | <coordinates> |
    Then the response status should be "404"

    Scenarios: Only a latitude
      | coordinates |
      | 50.8896     |

    Scenarios: A latitude above 90
      | coordinates |
      | 91,4.7202   |

  Scenario: Without a number no house numbers are suggested
    When I send a GET request to "/location-suggestions" with parameters:
      | q | lentedreef |
    Then the response status should be "200"
    And the JSON response should not include:
    """
    "type":"address"
    """

  Scenario: A suggestion has a type, but no coordinates of its own besides its search filter
    When I send a GET request to "/location-suggestions" with parameters:
      | q | lentedreef leuven |
    Then the response status should be "200"
    And the JSON response at "member/0/type" should be "street"
    And the JSON response should not have "member/0/geo"

  Scenario: A suggestion has a search filter to pass to Search API 3, without the distance
    When I send a GET request to "/location-suggestions" with parameters:
      | q | martelarenplein 12 |
    Then the response status should be "200"
    And the JSON response at "member/0/label" should be "Martelarenplein 12, 3000 Leuven"
    And the JSON response at "member/0/searchFilter" should be:
    """
    { "coordinates": "50.88154,4.71359" }
    """

  Scenario: A municipality has its region as search filter
    When I send a GET request to "/location-suggestions" with parameters:
      | q | leuven |
    Then the response status should be "200"
    And the JSON response at "member/0/type" should be "municipality"
    And the JSON response at "member/0/searchFilter" should be:
    """
    { "regions": ["nis-24062"] }
    """

  Scenario: A sub-municipality is suggested as a municipality with its region as search filter
    When I send a GET request to "/location-suggestions" with parameters:
      | q | 3010 |
    Then the response status should be "200"
    And the JSON response at "member/0/type" should be "municipality"
    And the JSON response at "member/0/searchFilter" should be:
    """
    { "regions": ["nis-24062C"] }
    """

  Scenario: A postal code of several sub-municipalities suggests each of them
    When I send a GET request to "/location-suggestions" with parameters:
      | q | 3271 |
    Then the response status should be "200"
    And the JSON response should include:
    """
    "label":"Averbode (3271)"
    """
    And the JSON response should include:
    """
    "label":"Zichem (3271)"
    """

  Scenario: Only a postal code suggests no streets and no house numbers
    When I send a GET request to "/location-suggestions" with parameters:
      | q | 3010 |
    Then the response status should be "200"
    And the JSON response should not include:
    """
    "type":"street"
    """
    And the JSON response should not include:
    """
    "type":"address"
    """

  Scenario: The limit sets the highest number of suggestions
    When I send a GET request to "/location-suggestions" with parameters:
      | q     | lentedreef |
      | limit | 1          |
    Then the response status should be "200"
    And the JSON response at "member" should have 1 entry
    And the JSON response at "member/0/label" should be "Lentedreef, 8930 Menen"

  Scenario Outline: A limit outside 1 to 50 is refused
    When I send a GET request to "/location-suggestions" with parameters:
      | q     | lentedreef |
      | limit | <limit>    |
    Then the response status should be "404"

    Examples:
      | limit |
      | 0     |
      | 51    |
      | abc   |

  Scenario: With the search filter coordinates no municipalities are suggested
    When I send a GET request to "/location-suggestions" with parameters:
      | q            | leuven      |
      | searchFilter | coordinates |
    Then the response status should be "200"
    And the JSON response should have "member/0/searchFilter/coordinates"
    And the JSON response should not include:
    """
    "type":"municipality"
    """

  Scenario: With the search filter regions only municipalities are suggested
    When I send a GET request to "/location-suggestions" with parameters:
      | q            | leuven  |
      | searchFilter | regions |
    Then the response status should be "200"
    And the JSON response at "member/0/label" should be "Leuven"
    And the JSON response should not include:
    """
    "type":"street"
    """

  Scenario: A postal code with the search filter coordinates suggests nothing
    When I send a GET request to "/location-suggestions" with parameters:
      | q            | 3010        |
      | searchFilter | coordinates |
    Then the response status should be "200"
    And the JSON response at "member" should have 0 entries

  Scenario: A search filter other than coordinates or regions is refused
    When I send a GET request to "/location-suggestions" with parameters:
      | q            | leuven |
      | searchFilter | street |
    Then the response status should be "404"

  Scenario: Typed text is required
    When I send a GET request to "/location-suggestions"
    Then the response status should be "404"

  Scenario: Typed text longer than 120 characters is refused
    When I send a GET request to "/location-suggestions" with parameters:
      | q | Lentedreef Lentedreef Lentedreef Lentedreef Lentedreef Lentedreef Lentedreef Lentedreef Lentedreef Lentedreef Lentedreef Lentedreef |
    Then the response status should be "404"
