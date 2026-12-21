<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Http\Request\Body;

use CultuurNet\UDB3\Http\ApiProblem\ApiProblem;
use CultuurNet\UDB3\Http\ApiProblem\SchemaError;
use JsonPath\JsonObject;
use Psr\Http\Message\ServerRequestInterface;

final class MainLanguageValidatingRequestBodyParser implements RequestBodyParser
{
    private const ORGANIZER_TRANSLATABLE_FIELDS = [
        '$.name',
        '$.address',
        '$.description',
        '$.educationalDescription',
    ];

    private const PLACE_TRANSLATABLE_FIELDS = [
        '$.name',
        '$.description',
        '$.address',
        '$.bookingInfo.urlLabel',
        '$.priceInfo[*].name',
        '$.status.reason',
    ];

    private const EVENT_TRANSLATABLE_FIELDS = [
        '$.name',
        '$.description',
        '$.bookingInfo.urlLabel',
        '$.subEvent[*].bookingInfo.urlLabel',
        '$.priceInfo[*].name',
        '$.status.reason',
    ];

    private array $translatableFields;

    /**
     * Translatable fields, as JSON paths so we can use nesting if/when necessary.
     */
    private function __construct(array $translatableFields)
    {
        $this->translatableFields = $translatableFields;
    }

    public function parse(ServerRequestInterface $request): ServerRequestInterface
    {
        $data = $request->getParsedBody();
        if (!is_object($data) ||
            !isset($data->mainLanguage) ||
            !is_string($data->mainLanguage) ||
            $data->mainLanguage === ''
        ) {
            // Will be caught by JSON schema validation.
            return $request;
        }

        $mainLanguage = $data->mainLanguage;
        $errors = [];

        foreach ($this->translatableFields as $translatableField) {
            $jsonObject = new JsonObject($data, true);

            if (!str_contains($translatableField, '[*]')) {
                if (!$this->hasMainLanguageValue($jsonObject->get($translatableField), $mainLanguage)) {
                    $errors[] = new SchemaError(
                        $this->jsonPathToJsonPointer($translatableField),
                        'A value in the mainLanguage (' . $mainLanguage . ') is required.'
                    );
                }

                continue;
            }

            // Look up the field per item of the list, so the index in the error stays right when the field is
            // optional and only some items have it.
            [$listPath, $itemPath] = explode('[*]', $translatableField, 2);
            $items = $jsonObject->get($listPath);
            if (!is_array($items)) {
                continue;
            }

            foreach ($items as $index => $item) {
                if (!is_array($item)) {
                    continue;
                }

                $fieldData = (new JsonObject($item, true))->get('$' . $itemPath);
                if (!$this->hasMainLanguageValue($fieldData, $mainLanguage)) {
                    $errors[] = new SchemaError(
                        $this->jsonPathToJsonPointer($translatableField, $index),
                        'A value in the mainLanguage (' . $mainLanguage . ') is required.'
                    );
                }
            }
        }

        if (count($errors) > 0) {
            throw ApiProblem::bodyInvalidData(...$errors);
        }

        return $request;
    }

    /**
     * A field that is missing or has an unexpected type passes here: the JSON schema validation handles those.
     */
    private function hasMainLanguageValue(mixed $fieldData, string $mainLanguage): bool
    {
        if (!$fieldData || !is_array($fieldData)) {
            return true;
        }

        return isset($fieldData[$mainLanguage]);
    }

    private function jsonPathToJsonPointer(string $jsonPath, int $index = null): string
    {
        $jsonPointer = $jsonPath;

        if ($index !== null) {
            $jsonPointer = str_replace('[*]', '/' . $index, $jsonPointer);
        }

        return str_replace(['$', '.'], ['', '/'], $jsonPointer);
    }

    public static function createForOrganizer(): self
    {
        return new self(self::ORGANIZER_TRANSLATABLE_FIELDS);
    }

    public static function createForPlace(): self
    {
        return new self(self::PLACE_TRANSLATABLE_FIELDS);
    }

    public static function createForEvent(): self
    {
        return new self(self::EVENT_TRANSLATABLE_FIELDS);
    }
}
