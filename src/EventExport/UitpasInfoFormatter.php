<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\EventExport;

use CultuurNet\UDB3\EventExport\Format\HTML\Uitpas\Event\EventAdvantage;
use CultuurNet\UDB3\EventExport\Format\HTML\Uitpas\EventInfo\EventInfo;
use stdClass;

class UitpasInfoFormatter
{
    protected PriceFormatter $priceFormatter;

    public function __construct(PriceFormatter $priceFormatter)
    {
        $this->priceFormatter = $priceFormatter;
    }

    public function format(EventInfo $uitpasInfo): array
    {
        // Format prices.
        $prices = $uitpasInfo->getPrices();
        foreach ($prices as &$price) {
            $price['price'] = $this->priceFormatter->format((float) $price['price']);
        }

        // Format advantage labels. Start from a list of all known
        // advantage labels, and filter out the ones that don't apply.
        // Otherwise the order could get mixed up.
        $advantages = $uitpasInfo->getAdvantages();
        $advantageLabels = [
            EventAdvantage::pointCollecting()->toString() => 'Spaar punten',
            EventAdvantage::kansenTarief()->toString() => 'Korting voor kansentarief',
        ];
        foreach ($advantageLabels as $advantage => $advantageLabel) {
            if (!in_array(new EventAdvantage($advantage), $advantages)) {
                unset($advantageLabels[$advantage]);
            }
        }
        $advantages = array_values($advantageLabels);

        // Add all uitpas info to the event.
        return [
            'prices' => $prices,
            'advantages' => $advantages,
            'promotions' => $uitpasInfo->getPromotions(),
        ];
    }

    /**
     * The kansentarief of an event, as UiTPAS pushes it into the priceInfo of the event.
     *
     * @return array<int, array{name: string, price: string}>
     */
    public function formatKansentarief(stdClass $event): array
    {
        if (!isset($event->priceInfo) || !is_array($event->priceInfo)) {
            return [];
        }

        $mainLanguage = $event->mainLanguage ?? 'nl';

        $tariffs = [];
        foreach ($event->priceInfo as $tariff) {
            if (($tariff->category ?? null) !== 'uitpas') {
                continue;
            }

            $names = (array) $tariff->name;

            $tariffs[] = [
                'name' => (string) ($names[$mainLanguage] ?? $names['nl'] ?? reset($names)),
                'price' => $this->priceFormatter->format((float) $tariff->price),
            ];
        }

        return $tariffs;
    }
}
