<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Offer\CommandHandlers;

use Broadway\CommandHandling\CommandHandler;
use CultuurNet\UDB3\Offer\Commands\DeleteOrganizer;
use CultuurNet\UDB3\Offer\OfferRepository;

final class DeleteOrganizerHandler implements CommandHandler
{
    private OfferRepository $offerRepository;

    public function __construct(OfferRepository $offerRepository)
    {
        $this->offerRepository = $offerRepository;
    }

    public function handle($command): void
    {
        if (!($command instanceof DeleteOrganizer)) {
            return;
        }

        $offer = $this->offerRepository->load($command->getItemId());

        $offer->deleteOrganizer($command->getOrganizerId());
        $this->offerRepository->save($offer);
    }
}
