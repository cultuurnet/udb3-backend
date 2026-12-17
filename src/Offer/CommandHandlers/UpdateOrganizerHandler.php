<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Offer\CommandHandlers;

use Broadway\CommandHandling\CommandHandler;
use CultuurNet\UDB3\Offer\Commands\UpdateOrganizer;
use CultuurNet\UDB3\Offer\OfferRepository;

final class UpdateOrganizerHandler implements CommandHandler
{
    private OfferRepository $offerRepository;

    public function __construct(OfferRepository $offerRepository)
    {
        $this->offerRepository = $offerRepository;
    }

    public function handle($command): void
    {
        if (!($command instanceof UpdateOrganizer)) {
            return;
        }

        $offer = $this->offerRepository->load($command->getItemId());

        $offer->updateOrganizer($command->getOrganizerId());
        $this->offerRepository->save($offer);
    }
}
