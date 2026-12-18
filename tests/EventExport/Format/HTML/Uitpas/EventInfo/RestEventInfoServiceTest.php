<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\EventExport\Format\HTML\Uitpas\EventInfo;

use CultuurNet\UDB3\EventExport\Format\HTML\Uitpas\Event\EventAdvantage;
use CultuurNet\UDB3\UiTPAS\Client\UiTPASClient;
use CultuurNet\UDB3\UiTPAS\Reward\Reward;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;
use stdClass;

final class RestEventInfoServiceTest extends TestCase
{
    /**
     * @var UiTPASClient&MockObject
     */
    private $uitpasClient;

    private RestEventInfoService $eventInfoService;

    protected function setUp(): void
    {
        $this->uitpasClient = $this->createMock(UiTPASClient::class);
        $this->eventInfoService = new RestEventInfoService($this->uitpasClient, new NullLogger());
    }

    /**
     * @test
     */
    public function it_adds_point_collecting_and_the_promotions_of_the_organizer(): void
    {
        $this->uitpasClient->expects($this->once())
            ->method('getEventCheckinPoints')
            ->with('8e0fa7ea-1886-4cad-a99d-f728a355dccf')
            ->willReturn(1);

        $this->uitpasClient->expects($this->once())
            ->method('getOrganizerRewards')
            ->with('31413BDF-DFC7-7A9F-10403618C2816E44')
            ->willReturn([
                new Reward('Gratis koffie', 1),
                new Reward('Korting op een ticket', 10),
            ]);

        $eventInfo = $this->eventInfoService->getEventInfo(
            $this->event('8e0fa7ea-1886-4cad-a99d-f728a355dccf', '31413BDF-DFC7-7A9F-10403618C2816E44')
        );

        $this->assertEquals(
            new EventInfo(
                [EventAdvantage::pointCollecting()],
                ['Gratis koffie (1 pt)', 'Korting op een ticket (10 ptn)']
            ),
            $eventInfo
        );
    }

    /**
     * @test
     */
    public function it_leaves_the_points_out_of_a_reward_without_points(): void
    {
        $this->uitpasClient->method('getEventCheckinPoints')->willReturn(1);
        $this->uitpasClient->method('getOrganizerRewards')->willReturn([
            new Reward('Korting met UiTPAS bij het Stedelijk Zwembad', 0),
        ]);

        $eventInfo = $this->eventInfoService->getEventInfo($this->event('event-id', 'organizer-id'));

        $this->assertEquals(['Korting met UiTPAS bij het Stedelijk Zwembad'], $eventInfo->getPromotions());
    }

    /**
     * @test
     * @dataProvider eventsWithoutPoints
     */
    public function it_adds_nothing_for_an_event_without_points(?int $checkinPoints): void
    {
        $this->uitpasClient->method('getEventCheckinPoints')->willReturn($checkinPoints);
        $this->uitpasClient->expects($this->never())->method('getOrganizerRewards');

        $eventInfo = $this->eventInfoService->getEventInfo($this->event('event-id', 'organizer-id'));

        $this->assertEquals(new EventInfo([], []), $eventInfo);
    }

    public static function eventsWithoutPoints(): array
    {
        return [
            'unknown in UiTPAS' => [null],
            'no points' => [0],
        ];
    }

    /**
     * @test
     */
    public function it_asks_the_promotions_of_an_organizer_only_once(): void
    {
        $this->uitpasClient->method('getEventCheckinPoints')->willReturn(1);
        $this->uitpasClient->expects($this->once())
            ->method('getOrganizerRewards')
            ->with('organizer-id')
            ->willReturn([new Reward('Gratis koffie', 1)]);

        $first = $this->eventInfoService->getEventInfo($this->event('event-id-1', 'organizer-id'));
        $second = $this->eventInfoService->getEventInfo($this->event('event-id-2', 'organizer-id'));

        $this->assertEquals(['Gratis koffie (1 pt)'], $first->getPromotions());
        $this->assertEquals(['Gratis koffie (1 pt)'], $second->getPromotions());
    }

    /**
     * @test
     */
    public function it_adds_no_promotions_for_an_event_without_organizer(): void
    {
        $this->uitpasClient->method('getEventCheckinPoints')->willReturn(1);
        $this->uitpasClient->expects($this->never())->method('getOrganizerRewards');

        $eventInfo = $this->eventInfoService->getEventInfo($this->event('event-id', null));

        $this->assertEquals(new EventInfo([EventAdvantage::pointCollecting()], []), $eventInfo);
    }

    /**
     * @test
     */
    public function it_logs_and_adds_nothing_when_the_points_cannot_be_read(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('warning');

        $this->uitpasClient->method('getEventCheckinPoints')->willThrowException(new RuntimeException('boom'));
        $this->uitpasClient->expects($this->never())->method('getOrganizerRewards');

        $eventInfo = (new RestEventInfoService($this->uitpasClient, $logger))
            ->getEventInfo($this->event('event-id', 'organizer-id'));

        $this->assertEquals(new EventInfo([], []), $eventInfo);
    }

    /**
     * @test
     */
    public function it_logs_and_keeps_point_collecting_when_the_promotions_cannot_be_read(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('warning');

        $this->uitpasClient->method('getEventCheckinPoints')->willReturn(1);
        $this->uitpasClient->expects($this->once())
            ->method('getOrganizerRewards')
            ->willThrowException(new RuntimeException('boom'));

        $eventInfoService = new RestEventInfoService($this->uitpasClient, $logger);
        $first = $eventInfoService->getEventInfo($this->event('event-id-1', 'organizer-id'));
        $second = $eventInfoService->getEventInfo($this->event('event-id-2', 'organizer-id'));

        $this->assertEquals(new EventInfo([EventAdvantage::pointCollecting()], []), $first);
        $this->assertEquals(new EventInfo([EventAdvantage::pointCollecting()], []), $second);
    }

    private function event(string $eventId, ?string $organizerId): stdClass
    {
        $event = new stdClass();
        $event->{'@id'} = 'https://io.uitdatabank.be/events/' . $eventId;

        if ($organizerId !== null) {
            $event->organizer = new stdClass();
            $event->organizer->{'@id'} = 'https://io.uitdatabank.be/organizers/' . $organizerId;
        }

        return $event;
    }
}
