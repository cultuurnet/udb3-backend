<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Http\Auth;

use CultuurNet\UDB3\ApiGuard\ApiKey\ApiKeyAuthenticator;
use CultuurNet\UDB3\ApiGuard\Consumer\ConsumerReadRepository;
use CultuurNet\UDB3\ApiGuard\Consumer\Specification\ConsumerSpecification;
use CultuurNet\UDB3\Http\ApiProblem\ApiProblem;
use CultuurNet\UDB3\Http\ApiProblem\AssertApiProblemTrait;
use CultuurNet\UDB3\Http\Auth\Jwt\JsonWebTokenFactory;
use CultuurNet\UDB3\Http\Auth\Jwt\JwtValidator;
use CultuurNet\UDB3\Http\Request\Psr7RequestBuilder;
use CultuurNet\UDB3\Role\ReadModel\Permissions\UserPermissionsReadRepositoryInterface;
use CultuurNet\UDB3\User\ClientIdResolver;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

final class RequestAuthenticatorMiddlewareTest extends TestCase
{
    use AssertApiProblemTrait;

    /** @var JwtValidator&MockObject */
    private $jwtValidator;

    /** @var LoggerInterface&MockObject */
    private $logger;

    /** @var RequestHandlerInterface&MockObject */
    private $handler;

    private RequestAuthenticatorMiddleware $middleware;

    protected function setUp(): void
    {
        $this->jwtValidator = $this->createMock(JwtValidator::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->handler = $this->createMock(RequestHandlerInterface::class);
        $this->handler->method('handle')->willReturn(new Response(200));

        $this->middleware = new RequestAuthenticatorMiddleware(
            null,
            $this->jwtValidator,
            $this->createMock(ApiKeyAuthenticator::class),
            $this->createMock(ConsumerReadRepository::class),
            $this->createMock(ConsumerSpecification::class),
            $this->createMock(UserPermissionsReadRepositoryInterface::class),
            $this->createMock(ClientIdResolver::class),
            $this->logger
        );
        $this->middleware->addOptionalAuthenticationRoute('~^/news-articles~', ['POST']);
    }

    /**
     * @test
     */
    public function it_allows_and_logs_a_request_without_token_on_an_optional_authentication_route(): void
    {
        $this->logger->expects($this->once())
            ->method('warning')
            ->with(
                'Request without a valid token on a route that will require one: POST /news-articles',
                [
                    'reason' => 'Authorization header missing.',
                    'user_agent' => 'articlelinker',
                    'remote_addr' => '',
                    'x_forwarded_for' => '203.0.113.7',
                ]
            );
        $this->handler->expects($this->once())->method('handle');

        $request = (new Psr7RequestBuilder())
            ->withUriFromString('/news-articles')
            ->withHeader('user-agent', 'articlelinker')
            ->withHeader('x-forwarded-for', '203.0.113.7')
            ->build('POST');

        $this->middleware->process($request, $this->handler);

        $this->assertNull($this->middleware->getToken());
    }

    /**
     * @test
     */
    public function it_authenticates_a_request_with_token_on_an_optional_authentication_route(): void
    {
        $this->jwtValidator->expects($this->once())->method('verifySignature');
        $this->jwtValidator->expects($this->once())->method('validateClaims');
        $this->logger->expects($this->never())->method('warning');
        $this->handler->expects($this->once())->method('handle');

        $this->middleware->process($this->requestWithClientAccessToken('POST'), $this->handler);

        $this->assertNotNull($this->middleware->getToken());
    }

    /**
     * @test
     */
    public function it_allows_and_logs_a_request_with_an_invalid_token_on_an_optional_authentication_route(): void
    {
        $this->jwtValidator->method('validateClaims')
            ->willThrowException(
                ApiProblem::forbidden('The given token and its related client are not allowed to access EntryAPI.')
            );
        $this->logger->expects($this->once())
            ->method('warning')
            ->with(
                'Request without a valid token on a route that will require one: POST /news-articles',
                $this->callback(
                    fn (array $context) => $context['reason'] === 'The given token and its related client are not allowed to access EntryAPI.'
                )
            );
        $this->handler->expects($this->once())->method('handle');

        $this->middleware->process($this->requestWithClientAccessToken('POST'), $this->handler);

        $this->assertNull($this->middleware->getToken());
        $this->assertNull($this->middleware->getCurrentUser()->getId());
    }

    /**
     * @test
     */
    public function it_requires_a_token_on_a_method_that_is_not_an_optional_authentication_route(): void
    {
        $this->handler->expects($this->never())->method('handle');

        $request = (new Psr7RequestBuilder())
            ->withUriFromString('/news-articles/1c8d8a1b-1a5b-4b4f-8f8c-0e4c4b2d1f2a')
            ->build('DELETE');

        $this->assertCallableThrowsApiProblem(
            ApiProblem::unauthorized('Authorization header missing.'),
            fn () => $this->middleware->process($request, $this->handler)
        );
    }

    private function requestWithClientAccessToken(string $method): ServerRequestInterface
    {
        $token = JsonWebTokenFactory::createWithClaims([
            'iss' => 'mock-issuer',
            'azp' => 'articlelinker',
            'sub' => 'articlelinker@clients',
            'gty' => 'client-credentials',
            'https://publiq.be/publiq-apis' => 'entry',
        ]);

        return (new Psr7RequestBuilder())
            ->withUriFromString('/news-articles')
            ->withHeader('authorization', 'Bearer ' . $token->getCredentials())
            ->build($method);
    }
}
