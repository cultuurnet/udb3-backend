<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Http\Event;

use CultuurNet\UDB3\BoaCapacity\Readmodels\BoaCapacityReadRepository;
use CultuurNet\UDB3\Http\ApiProblem\ApiProblem;
use CultuurNet\UDB3\Http\ApiProblem\AssertApiProblemTrait;
use CultuurNet\UDB3\Http\Request\Psr7RequestBuilder;
use CultuurNet\UDB3\Http\Response\AssertJsonResponseTrait;
use CultuurNet\UDB3\Http\Response\JsonResponse;
use CultuurNet\UDB3\Json;
use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;
use CultuurNet\UDB3\Model\ValueObject\Identity\Uuid;
use CultuurNet\UDB3\ReadModel\InMemoryDocumentRepository;
use CultuurNet\UDB3\ReadModel\JsonDocument;
use CultuurNet\UDB3\Role\ValueObjects\Permission;
use CultuurNet\UDB3\Security\Permission\PermissionVoter;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

final class GetBoaCapacityRequestHandlerTest extends TestCase
{
    use AssertApiProblemTrait;
    use AssertJsonResponseTrait;

    private const EVENT_ID = '609a8214-51c9-48c0-903f-840a4f38852f';
    private const CURRENT_USER_ID = '0b7ca1e2-e2e5-467f-9e7d-0cd481d66ee5';

    private InMemoryDocumentRepository $eventDocumentRepository;

    private BoaCapacityReadRepository&MockObject $boaCapacityReadRepository;

    private PermissionVoter&MockObject $permissionVoter;

    private GetBoaCapacityRequestHandler $handler;

    private Psr7RequestBuilder $psr7RequestBuilder;

    protected function setUp(): void
    {
        $this->eventDocumentRepository = new InMemoryDocumentRepository();
        $this->eventDocumentRepository->save(
            new JsonDocument(self::EVENT_ID, Json::encode(['@id' => self::EVENT_ID, 'workflowStatus' => 'DRAFT']))
        );
        $this->boaCapacityReadRepository = $this->createMock(BoaCapacityReadRepository::class);
        $this->permissionVoter = $this->createMock(PermissionVoter::class);

        $this->handler = new GetBoaCapacityRequestHandler(
            new BoaCapacityEventGuard($this->eventDocumentRepository),
            $this->boaCapacityReadRepository,
            $this->permissionVoter,
            self::CURRENT_USER_ID
        );

        $this->psr7RequestBuilder = new Psr7RequestBuilder();
    }

    /**
     * @test
     * @dataProvider declaredCapacityProvider
     */
    public function it_returns_the_declared_capacity(Capacity $declaredCapacity, array $expectedBody): void
    {
        $this->givenPermission(true);
        $this->boaCapacityReadRepository->expects($this->once())
            ->method('find')
            ->with(new Uuid(self::EVENT_ID))
            ->willReturn($declaredCapacity);

        $response = $this->handler->handle($this->request(self::EVENT_ID));

        $this->assertJsonResponse(new JsonResponse($expectedBody), $response);
    }

    public function declaredCapacityProvider(): array
    {
        return [
            'limited' => [
                Capacity::limited(30),
                ['measure' => 'maxDailyCapacity', 'capacity' => ['type' => 'limited', 'maximum' => 30]],
            ],
            'unlimited' => [
                Capacity::unlimited(),
                ['measure' => 'maxDailyCapacity', 'capacity' => ['type' => 'unlimited']],
            ],
        ];
    }

    /**
     * @test
     */
    public function it_returns_no_content_when_nothing_is_declared(): void
    {
        $this->givenPermission(true);
        $this->boaCapacityReadRepository->method('find')->willReturn(null);

        $response = $this->handler->handle($this->request(self::EVENT_ID));

        $this->assertEquals(204, $response->getStatusCode());
        $this->assertEquals('', $response->getBody()->getContents());
    }

    /**
     * @test
     */
    public function it_throws_forbidden_without_permission_on_the_event(): void
    {
        $this->givenPermission(false);
        $this->boaCapacityReadRepository->expects($this->never())->method('find');

        $this->assertCallableThrowsApiProblem(
            ApiProblem::forbidden(
                sprintf(
                    'User %s has no permission "Aanbod bewerken" on resource %s',
                    self::CURRENT_USER_ID,
                    self::EVENT_ID
                )
            ),
            fn () => $this->handler->handle($this->request(self::EVENT_ID))
        );
    }

    /**
     * @test
     */
    public function it_throws_not_found_for_an_unknown_event(): void
    {
        $unknownEventId = 'c3a1a4d6-8a5e-4c8c-9b1a-1d2e3f4a5b6c';
        $this->permissionVoter->expects($this->never())->method('isAllowed');
        $this->boaCapacityReadRepository->expects($this->never())->method('find');

        $this->assertCallableThrowsApiProblem(
            ApiProblem::eventNotFound($unknownEventId),
            fn () => $this->handler->handle($this->request($unknownEventId))
        );
    }

    /**
     * @test
     */
    public function it_throws_not_found_for_a_deleted_event(): void
    {
        $this->eventDocumentRepository->save(
            new JsonDocument(self::EVENT_ID, Json::encode(['@id' => self::EVENT_ID, 'workflowStatus' => 'DELETED']))
        );
        $this->permissionVoter->expects($this->never())->method('isAllowed');
        $this->boaCapacityReadRepository->expects($this->never())->method('find');

        $this->assertCallableThrowsApiProblem(
            ApiProblem::eventNotFound(self::EVENT_ID),
            fn () => $this->handler->handle($this->request(self::EVENT_ID))
        );
    }

    private function givenPermission(bool $allowed): void
    {
        $this->permissionVoter->expects($this->once())
            ->method('isAllowed')
            ->with(Permission::aanbodBewerken(), self::EVENT_ID, self::CURRENT_USER_ID)
            ->willReturn($allowed);
    }

    private function request(string $eventId): ServerRequestInterface
    {
        return $this->psr7RequestBuilder
            ->withRouteParameter('eventId', $eventId)
            ->build('GET');
    }
}
