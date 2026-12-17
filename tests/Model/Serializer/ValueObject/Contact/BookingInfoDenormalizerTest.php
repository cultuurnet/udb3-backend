<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Model\Serializer\ValueObject\Contact;

use CultuurNet\UDB3\Model\ValueObject\Contact\BookingInfo;
use CultuurNet\UDB3\Model\ValueObject\Translation\Language;
use CultuurNet\UDB3\Model\ValueObject\Web\DefaultUrlLabel;
use CultuurNet\UDB3\Model\ValueObject\Web\InvalidEmailAddress;
use CultuurNet\UDB3\Model\ValueObject\Web\InvalidUrl;
use CultuurNet\UDB3\Model\ValueObject\Web\TranslatedWebsiteLabel;
use CultuurNet\UDB3\Model\ValueObject\Web\Url;
use CultuurNet\UDB3\Model\ValueObject\Web\WebsiteLabel;
use CultuurNet\UDB3\Model\ValueObject\Web\WebsiteLink;
use PHPUnit\Framework\TestCase;

class BookingInfoDenormalizerTest extends TestCase
{
    private BookingInfoDenormalizer $denormalizer;

    protected function setUp(): void
    {
        $this->denormalizer = new BookingInfoDenormalizer();
    }

    /**
     * @test
     */
    public function it_rejects_an_invalid_email(): void
    {
        $this->expectException(InvalidEmailAddress::class);

        $this->denormalizer->denormalize(['email' => 'not an email address'], BookingInfo::class);
    }

    /**
     * @test
     */
    public function it_rejects_a_url_that_the_json_schema_accepts_but_url_does_not(): void
    {
        $this->expectException(InvalidUrl::class);

        $this->denormalizer->denormalize(
            ['url' => 'https://www.arboretumkalmthout.be%20', 'urlLabel' => ['nl' => 'Koop tickets']],
            BookingInfo::class
        );
    }

    /**
     * @test
     */
    public function it_keeps_the_given_url_label(): void
    {
        $bookingInfo = $this->denormalizer->denormalize(
            ['url' => 'https://www.example.com/reserve', 'urlLabel' => ['nl' => 'Koop tickets']],
            BookingInfo::class
        );

        $this->assertEquals(
            new WebsiteLink(
                new Url('https://www.example.com/reserve'),
                new TranslatedWebsiteLabel(new Language('nl'), new WebsiteLabel('Koop tickets'))
            ),
            $bookingInfo->getWebsite()
        );
    }

    /**
     * @test
     */
    public function it_uses_the_default_url_label_when_a_url_has_none(): void
    {
        $bookingInfo = $this->denormalizer->denormalize(['url' => 'https://www.example.com/reserve'], BookingInfo::class);

        $this->assertEquals(
            new WebsiteLink(new Url('https://www.example.com/reserve'), DefaultUrlLabel::create()),
            $bookingInfo->getWebsite()
        );
    }
}
