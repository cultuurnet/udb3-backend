<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Event;

use Broadway\UuidGenerator\Rfc4122\Version4Generator;
use CultuurNet\UDB3\BoaCapacity\ReadModel\BoaCapacityReadRepository;
use CultuurNet\UDB3\Container\AbstractServiceProvider;
use CultuurNet\UDB3\Event\ReadModel\Relations\EventRelationsRepository;
use CultuurNet\UDB3\Http\Event\CopyEventRequestHandler;
use CultuurNet\UDB3\Http\Event\DeclareBoaMaxDailyCapacityRequestHandler;
use CultuurNet\UDB3\Http\Event\DeleteOnlineUrlRequestHandler;
use CultuurNet\UDB3\Http\Event\DeleteThemeRequestHandler;
use CultuurNet\UDB3\Http\Event\DeparturePlacesLimitLogger;
use CultuurNet\UDB3\Http\Event\DeleteBirthdateRangeRequestHandler;
use CultuurNet\UDB3\Http\Event\UpdateChildrenOnlyRequestHandler;
use CultuurNet\UDB3\Http\Event\BoaCapacityEventGuard;
use CultuurNet\UDB3\Http\Event\GetBoaMaxDailyCapacityRequestHandler;
use CultuurNet\UDB3\Http\Event\DeleteBoaMaxDailyCapacityRequestHandler;
use CultuurNet\UDB3\Http\Event\UpdateDeparturePlacesRequestHandler;
use CultuurNet\UDB3\Http\Event\UpdateFaqsRequestHandler;
use CultuurNet\UDB3\Http\Event\UpdateBirthdateRangeRequestHandler;
use CultuurNet\UDB3\Http\Event\ImportEventRequestHandler;
use CultuurNet\UDB3\Http\Event\LegacyEventRequestBodyParser;
use CultuurNet\UDB3\Http\Event\OnlineLocationPolyfillRequestBodyParser;
use CultuurNet\UDB3\Http\Event\UpdateAttendanceModeRequestHandler;
use CultuurNet\UDB3\Http\Event\UpdateAudienceRequestHandler;
use CultuurNet\UDB3\Http\Event\UpdateLocationRequestHandler;
use CultuurNet\UDB3\Http\Event\UpdateMajorInfoRequestHandler;
use CultuurNet\UDB3\Http\Event\UpdateOnlineUrlRequestHandler;
use CultuurNet\UDB3\Http\Event\UpdateSubEventsRequestHandler;
use CultuurNet\UDB3\Http\Event\UpdateThemeRequestHandler;
use CultuurNet\UDB3\Http\Auth\Jwt\JsonWebToken;
use CultuurNet\UDB3\Http\Ticketing\GetRegistrationsRequestHandler as GetTicketingRegistrationsRequestHandler;
use CultuurNet\UDB3\Http\Ticketing\UpdateBookingAvailabilityRequestHandler as UpdateTicketingBookingAvailabilityRequestHandler;
use CultuurNet\UDB3\Ticketing\Repositories\TicketingRegistrationRepository;
use CultuurNet\UDB3\Http\Import\ImportPriceInfoRequestBodyParser;
use CultuurNet\UDB3\Http\Import\ImportTermRequestBodyParser;
use CultuurNet\UDB3\Http\Import\RemoveEmptyArraysRequestBodyParser;
use CultuurNet\UDB3\Http\Request\Body\CombinedRequestBodyParser;
use CultuurNet\UDB3\Http\Request\Body\ImagesPropertyPolyfillRequestBodyParser;
use CultuurNet\UDB3\Model\Import\Event\EventCategoryResolver;
use CultuurNet\UDB3\Error\LoggerFactory;
use CultuurNet\UDB3\Error\LoggerName;
use CultuurNet\UDB3\Model\Serializer\Event\EventDenormalizer;
use CultuurNet\UDB3\Model\ValueObject\Identity\UuidFactory\GeneratedUuidFactory;
use CultuurNet\UDB3\User\CurrentUser;

final class EventRequestHandlerServiceProvider extends AbstractServiceProvider
{
    protected function getProvidedServiceNames(): array
    {
        return [
            ImportEventRequestHandler::class,
            UpdateLocationRequestHandler::class,
            UpdateSubEventsRequestHandler::class,
            UpdateTicketingBookingAvailabilityRequestHandler::class,
            GetTicketingRegistrationsRequestHandler::class,
            UpdateThemeRequestHandler::class,
            DeleteThemeRequestHandler::class,
            UpdateAttendanceModeRequestHandler::class,
            UpdateOnlineUrlRequestHandler::class,
            DeleteOnlineUrlRequestHandler::class,
            UpdateAudienceRequestHandler::class,
            UpdateFaqsRequestHandler::class,
            UpdateDeparturePlacesRequestHandler::class,
            UpdateChildrenOnlyRequestHandler::class,
            UpdateBirthdateRangeRequestHandler::class,
            BoaCapacityEventGuard::class,
            DeclareBoaMaxDailyCapacityRequestHandler::class,
            GetBoaMaxDailyCapacityRequestHandler::class,
            DeleteBoaMaxDailyCapacityRequestHandler::class,
            DeleteBirthdateRangeRequestHandler::class,
            CopyEventRequestHandler::class,
            UpdateMajorInfoRequestHandler::class,
        ];
    }

    public function register(): void
    {
        $container = $this->getContainer();

        $container->addShared(
            ImportEventRequestHandler::class,
            function () use ($container): ImportEventRequestHandler {
                return new ImportEventRequestHandler(
                    $container->get('event_repository'),
                    new Version4Generator(),
                    $container->get('event_iri_generator'),
                    new EventDenormalizer(),
                    new CombinedRequestBodyParser(
                        new LegacyEventRequestBodyParser($container->get('place_iri_generator')),
                        RemoveEmptyArraysRequestBodyParser::createForEvents(),
                        new ImportTermRequestBodyParser($container->get(EventCategoryResolver::class)),
                        new ImportPriceInfoRequestBodyParser($container->get('config')['base_price_translations']),
                        ImagesPropertyPolyfillRequestBodyParser::createForEvents(
                            $container->get('media_object_iri_generator'),
                            $container->get('media_object_repository')
                        ),
                        new OnlineLocationPolyfillRequestBodyParser($container->get('place_iri_generator'))
                    ),
                    $container->get('event_command_bus'),
                    $container->get('import_image_collection_factory'),
                    $container->get('place_jsonld_repository'),
                    $container->get('organizer_jsonld_repository'),
                    new DeparturePlacesLimitLogger(LoggerFactory::create($container, LoggerName::forWeb()))
                );
            }
        );

        $container->addShared(
            UpdateLocationRequestHandler::class,
            function () use ($container): UpdateLocationRequestHandler {
                return new UpdateLocationRequestHandler(
                    $container->get('event_command_bus'),
                    $container->get('place_jsonld_repository'),
                );
            }
        );

        $container->addShared(
            UpdateSubEventsRequestHandler::class,
            function () use ($container): UpdateSubEventsRequestHandler {
                return new UpdateSubEventsRequestHandler($container->get('event_command_bus'));
            }
        );

        $container->addShared(
            UpdateTicketingBookingAvailabilityRequestHandler::class,
            fn () => new UpdateTicketingBookingAvailabilityRequestHandler(
                $container->get('event_command_bus'),
                $container->get(TicketingRegistrationRepository::class),
                $container->get(JsonWebToken::class),
                $container->get('config')['ticketing']['ticketmatic']['client_ids'] ?? []
            )
        );

        $container->addShared(
            GetTicketingRegistrationsRequestHandler::class,
            fn () => new GetTicketingRegistrationsRequestHandler(
                $container->get(TicketingRegistrationRepository::class),
                $container->get('event_iri_generator'),
                $container->get(JsonWebToken::class),
                $container->get('config')['ticketing']['ticketmatic']['lookup_client_ids'] ?? []
            )
        );

        $container->addShared(
            UpdateThemeRequestHandler::class,
            function () use ($container): UpdateThemeRequestHandler {
                return new UpdateThemeRequestHandler($container->get('event_command_bus'));
            }
        );

        $container->addShared(
            DeleteThemeRequestHandler::class,
            function () use ($container): DeleteThemeRequestHandler {
                return new DeleteThemeRequestHandler($container->get('event_command_bus'));
            }
        );

        $container->addShared(
            UpdateAttendanceModeRequestHandler::class,
            function () use ($container): UpdateAttendanceModeRequestHandler {
                return new UpdateAttendanceModeRequestHandler(
                    $container->get('event_command_bus'),
                    $container->get(EventRelationsRepository::class),
                );
            }
        );

        $container->addShared(
            UpdateOnlineUrlRequestHandler::class,
            function () use ($container): UpdateOnlineUrlRequestHandler {
                return new UpdateOnlineUrlRequestHandler($container->get('event_command_bus'));
            }
        );

        $container->addShared(
            DeleteOnlineUrlRequestHandler::class,
            function () use ($container): DeleteOnlineUrlRequestHandler {
                return new DeleteOnlineUrlRequestHandler($container->get('event_command_bus'));
            }
        );

        $container->addShared(
            UpdateAudienceRequestHandler::class,
            function () use ($container): UpdateAudienceRequestHandler {
                return new UpdateAudienceRequestHandler($container->get('event_command_bus'));
            }
        );

        $container->addShared(
            UpdateFaqsRequestHandler::class,
            fn () => new UpdateFaqsRequestHandler(
                $container->get('event_command_bus')
            )
        );

        $container->addShared(
            UpdateDeparturePlacesRequestHandler::class,
            fn () => new UpdateDeparturePlacesRequestHandler(
                $container->get('event_command_bus'),
                $container->get('place_jsonld_repository'),
                $container->get('iri_offer_identifier_factory'),
                new DeparturePlacesLimitLogger(LoggerFactory::create($container, LoggerName::forWeb())),
            )
        );

        $container->addShared(
            UpdateChildrenOnlyRequestHandler::class,
            fn () => new UpdateChildrenOnlyRequestHandler(
                $container->get('event_command_bus')
            )
        );

        $container->addShared(
            BoaCapacityEventGuard::class,
            fn () => new BoaCapacityEventGuard($container->get('event_jsonld_repository'))
        );

        $container->addShared(
            DeclareBoaMaxDailyCapacityRequestHandler::class,
            fn () => new DeclareBoaMaxDailyCapacityRequestHandler(
                $container->get('event_command_bus'),
                $container->get(BoaCapacityEventGuard::class)
            )
        );

        $container->addShared(
            GetBoaMaxDailyCapacityRequestHandler::class,
            fn () => new GetBoaMaxDailyCapacityRequestHandler(
                $container->get(BoaCapacityEventGuard::class),
                $container->get(BoaCapacityReadRepository::class),
                $container->get('offer_permission_voter'),
                $container->get(CurrentUser::class)->getId()
            )
        );

        $container->addShared(
            DeleteBoaMaxDailyCapacityRequestHandler::class,
            fn () => new DeleteBoaMaxDailyCapacityRequestHandler(
                $container->get('event_command_bus'),
                $container->get(BoaCapacityEventGuard::class)
            )
        );

        $container->addShared(
            UpdateBirthdateRangeRequestHandler::class,
            fn () => new UpdateBirthdateRangeRequestHandler(
                $container->get('event_command_bus')
            )
        );

        $container->addShared(
            DeleteBirthdateRangeRequestHandler::class,
            fn () => new DeleteBirthdateRangeRequestHandler(
                $container->get('event_command_bus')
            )
        );

        $container->addShared(
            CopyEventRequestHandler::class,
            function () use ($container): CopyEventRequestHandler {
                return new CopyEventRequestHandler(
                    $container->get('event_command_bus'),
                    new GeneratedUuidFactory(),
                    $container->get('event_iri_generator'),
                );
            }
        );

        $container->addShared(
            UpdateMajorInfoRequestHandler::class,
            function () use ($container): UpdateMajorInfoRequestHandler {
                return new UpdateMajorInfoRequestHandler($container->get('event_command_bus'));
            }
        );
    }
}
