<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Offer\CommandHandlers;

use Broadway\CommandHandling\CommandHandler;
use CultuurNet\UDB3\Offer\Commands\DeleteCurrentOrganizer;
use CultuurNet\UDB3\Offer\OfferRepository;

final class DeleteCurrentOrganizerHandler implements CommandHandler
{
    private OfferRepository $offerRepository;

    public function __construct(OfferRepository $offerRepository)
    {
        $this->offerRepository = $offerRepository;
    }

    public function handle($command): void
    {
        if (!$command instanceof DeleteCurrentOrganizer) {
            return;
        }

        $offer = $this->offerRepository->load($command->getItemId());

        $offer->deleteCurrentOrganizer();
        $this->offerRepository->save($offer);
    }
}
