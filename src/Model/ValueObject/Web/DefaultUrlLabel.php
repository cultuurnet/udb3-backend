<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Model\ValueObject\Web;

use CultuurNet\UDB3\Model\ValueObject\Translation\Language;

/**
 * The label of a booking url when none is given: the "reserve" option of the dropdown in the entry form of udb3-frontend.
 */
final class DefaultUrlLabel
{
    public static function create(): TranslatedWebsiteLabel
    {
        return (new TranslatedWebsiteLabel(new Language('nl'), new WebsiteLabel('Reserveer plaatsen')))
            ->withTranslation(new Language('fr'), new WebsiteLabel('Réservez des places'))
            ->withTranslation(new Language('de'), new WebsiteLabel('Plätze reservieren'))
            ->withTranslation(new Language('en'), new WebsiteLabel('Reserve places'));
    }
}
