<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity;

use Broadway\EventHandling\EventBus;
use CultuurNet\UDB3\AggregateType;
use CultuurNet\UDB3\BoaCapacity\CommandHandlers\ClearMaxDailyCapacityHandler;
use CultuurNet\UDB3\BoaCapacity\CommandHandlers\DeclareMaxDailyCapacityHandler;
use CultuurNet\UDB3\BoaCapacity\Readmodels\BoaCapacityProjector;
use CultuurNet\UDB3\BoaCapacity\Readmodels\BoaCapacityReadRepository;
use CultuurNet\UDB3\BoaCapacity\Readmodels\DBALBoaCapacityReadRepository;
use CultuurNet\UDB3\Container\AbstractServiceProvider;

final class BoaCapacityServiceProvider extends AbstractServiceProvider
{
    protected function getProvidedServiceNames(): array
    {
        return [
            BoaCapacityRepository::class,
            DeclareMaxDailyCapacityHandler::class,
            ClearMaxDailyCapacityHandler::class,
            BoaCapacityReadRepository::class,
            BoaCapacityProjector::class,
        ];
    }

    public function register(): void
    {
        $container = $this->getContainer();

        $container->addShared(
            BoaCapacityRepository::class,
            fn () => new BoaCapacityRepository(
                $container->get('event_store_factory')(AggregateType::boa_capacity()),
                $container->get(EventBus::class),
                [
                    $container->get('event_stream_metadata_enricher'),
                ]
            )
        );

        $container->addShared(
            DeclareMaxDailyCapacityHandler::class,
            fn () => new DeclareMaxDailyCapacityHandler(
                $container->get(BoaCapacityRepository::class)
            )
        );

        $container->addShared(
            ClearMaxDailyCapacityHandler::class,
            fn () => new ClearMaxDailyCapacityHandler(
                $container->get(BoaCapacityRepository::class)
            )
        );

        $container->addShared(
            BoaCapacityReadRepository::class,
            fn () => new DBALBoaCapacityReadRepository($container->get('dbal_connection'))
        );

        $container->addShared(
            BoaCapacityProjector::class,
            fn () => new BoaCapacityProjector($container->get(BoaCapacityReadRepository::class))
        );
    }
}
