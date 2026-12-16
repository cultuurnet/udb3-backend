<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Model\ValueObject\Calendar;

use CultuurNet\UDB3\Model\ValueObject\Web\DefaultUrlLabel;
use CultuurNet\UDB3\Model\ValueObject\Web\TranslatedWebsiteLabel;
use CultuurNet\UDB3\Model\ValueObject\Web\Url;

final class SubEventBookingInfo
{
    private Url $url;

    private TranslatedWebsiteLabel $urlLabel;

    public function __construct(Url $url, ?TranslatedWebsiteLabel $urlLabel = null)
    {
        $this->url = $url;
        $this->urlLabel = $urlLabel ?? DefaultUrlLabel::create();
    }

    public function getUrl(): Url
    {
        return $this->url;
    }

    public function getUrlLabel(): TranslatedWebsiteLabel
    {
        return $this->urlLabel;
    }
}
