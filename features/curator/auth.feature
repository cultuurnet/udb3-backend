Feature: Test authentication on the curator API

  Background:
    Given I am using the UDB3 base URL
    And I am authorized with an OAuth client access token for "test_client"
    And I send and accept "application/json"
    And I create a news article and save the id as "articleId"
    And I create a random name of 12 characters

  # Transition: writes without a token are still allowed until news_articles_require_token is switched on.
  # When it is, this scenario should expect a 401.
  Scenario: Create a news article without a token
    Given I am not authorized
    And I set the JSON request payload to:
    """
    {
      "headline": "publiq wint API award",
      "inLanguage": "nl",
      "text": "Op 10 januari 2020 wint publiq de API award",
      "about": "17284745-7bcf-461a-aad0-d3ad54880e75",
      "publisher": "BILL",
      "publisherLogo": "https://www.bill.be/img/favicon.png",
      "url": "https://www.publiq.be/blog/%{name}"
    }
    """
    When I send a POST request to "/news-articles"
    Then the response status should be "201"

  Scenario: Create a news article with a client that cannot access Entry API
    Given I am authorized with an OAuth client access token for "test_client_sapi3_only"
    And I set the JSON request payload to:
    """
    {
      "headline": "publiq wint API award",
      "inLanguage": "nl",
      "text": "Op 10 januari 2020 wint publiq de API award",
      "about": "17284745-7bcf-461a-aad0-d3ad54880e75",
      "publisher": "BILL",
      "publisherLogo": "https://www.bill.be/img/favicon.png",
      "url": "https://www.publiq.be/blog/%{name}"
    }
    """
    When I send a POST request to "/news-articles"
    Then the response status should be "403"

  Scenario: Update a news article with a client that cannot access Entry API
    Given I am authorized with an OAuth client access token for "test_client_sapi3_only"
    And I set the JSON request payload to:
    """
    {
      "headline": "publiq wint API award",
      "inLanguage": "nl",
      "text": "Op 10 januari 2020 wint publiq de API award",
      "about": "17284745-7bcf-461a-aad0-d3ad54880e75",
      "publisher": "BILL",
      "publisherLogo": "https://www.bill.be/img/favicon.png",
      "url": "https://www.publiq.be/blog/%{name}"
    }
    """
    When I send a PUT request to "/news-articles/%{articleId}"
    Then the response status should be "403"

  Scenario: Delete a news article with a client that cannot access Entry API
    Given I am authorized with an OAuth client access token for "test_client_sapi3_only"
    When I send a DELETE request to "/news-articles/%{articleId}"
    Then the response status should be "403"
    When I send a GET request to "/news-articles/%{articleId}"
    Then the response status should be "200"
