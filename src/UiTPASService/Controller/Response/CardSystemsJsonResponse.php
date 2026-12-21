<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\UiTPASService\Controller\Response;

use CultuurNet\UDB3\Http\Response\JsonResponse;
use CultuurNet\UDB3\Json;
use CultuurNet\UDB3\UiTPAS\CardSystem\CardSystem;
use Slim\Psr7\Interfaces\HeadersInterface;
use UnexpectedValueException;

final class CardSystemsJsonResponse extends JsonResponse
{
    /**
     * Returns every card system linked to the organizer of the event and says per entry whether it is
     * enabled, so consumers know what they can still turn on.
     *
     * @param CardSystem[] $cardSystems
     */
    public function __construct(array $cardSystems, int $status = 200, ?HeadersInterface $headers = null)
    {
        $data = [];
        foreach ($cardSystems as $cardSystem) {
            $id = self::toIntId($cardSystem->getId()->toNative());

            $distributionKeys = [];
            foreach ($cardSystem->getDistributionKeys() as $distributionKey) {
                $distributionKeyId = self::toIntId($distributionKey->getId()->toNative());
                $distributionKeys[$distributionKeyId] = [
                    'id' => $distributionKeyId,
                    'name' => $distributionKey->getName(),
                    'enabled' => $distributionKey->isEnabled(),
                ];
            }

            $data[$id] = [
                'id' => $id,
                'name' => $cardSystem->getName(),
                'enabled' => $cardSystem->isEnabled(),
                'distributionKeys' => $distributionKeys,
            ];
        }

        parent::__construct(Json::encode($data), $status, $headers);
    }

    /**
     * UiTPAS ids are integers per the API spec, but the Id value object holds them as strings.
     * Casting a non-numeric string with (int) would silently collapse to 0 and make all card
     * systems (or keys) overwrite each other, so fail loudly if the type ever changes instead.
     */
    private static function toIntId(string $id): int
    {
        $intId = filter_var($id, FILTER_VALIDATE_INT);
        if ($intId === false) {
            throw new UnexpectedValueException(sprintf('Expected a numeric UiTPAS id but got "%s".', $id));
        }

        return $intId;
    }
}
