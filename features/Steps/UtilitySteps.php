<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Steps;

use CultuurNet\UDB3\Model\ValueObject\Identity\Uuid;
use CultuurNet\UDB3\State\VariableState;

use function PHPUnit\Framework\assertEquals;

trait UtilitySteps
{
    /**
     * @Given /^I create a name that includes special characters of elastic search and keep it as "([^"]*)"$/
     */
    public function iCreateANameThatIncludesSpecialCharactersOfElasticSearchAndKeepItAs(string $variableName): void
    {
        $this->variableState->setVariable($variableName, '(a)![a]' . uniqid('', true));
    }

    /**
     * @Given I create a random name of :nrOfCharacters characters
     */
    public function iCreateARandomNameOfCharacters(int $nrOfCharacters): void
    {
        $this->variableState->setRandomVariable('name', $nrOfCharacters);
    }

    /**
     * @Given I create a random labelname of :nrOfCharacters characters
     */
    public function iCreateARandomLabelnameOfCharacters(int $nrOfCharacters): void
    {
        $this->variableState->setRandomVariable('labelname', $nrOfCharacters);
    }

    /**
     * @Given I set the variable :variableName to :value
     */
    public function iSetTheVariableTo(string $variableName, string $value): void
    {
        $this->variableState->setVariable($variableName, $value);
    }

    /**
     * @Given I set the value of name to :value
     */
    public function iSetTheValueOfNameTo(string $value): void
    {
        $this->variableState->setVariable('name', $value);
    }

    /**
     * @Given I set the value of labelname to :value
     */
    public function iSetTheValueOfLabelnameTo(string $value): void
    {
        $this->variableState->setVariable('labelname', $value);
    }

    /**
     * @Given I create a random string of :nrOfCharacters characters and keep it as :variableName
     */
    public function iCreateARandomStringOfCharactersAndKeepItAs(int $nrOfCharacters, string $variableName): void
    {
        $this->variableState->setRandomVariable($variableName, $nrOfCharacters);
    }

    /**
     * A fixed first character makes the order of two ids known, while the rest stays random so runs don't collide.
     *
     * @Given I create a random uuid starting with :prefix and keep it as :variableName
     */
    public function iCreateARandomUuidStartingWithAndKeepItAs(string $prefix, string $variableName): void
    {
        if (preg_match('/^[0-9a-f]$/', $prefix) !== 1) {
            throw new \InvalidArgumentException('The prefix must be one hexadecimal character, got "' . $prefix . '".');
        }

        $this->variableState->setVariable($variableName, $prefix . substr(Uuid::uuid4()->toString(), 1));
    }

    /**
     * @Given I create a random email and keep it as :variableName
     */
    public function iCreateARandomEmailAndKeepItAs(string $variableName): void
    {
        $this->variableState->setRandomEmail($variableName);
    }


    /**
     * @Given I store the count of the :type files in the :folderName folder
     */
    public function iStoreTheCountOfTheFilesInTheFolder(string $type, string $folderName): void
    {
        $result = $this->countFilesByType($type, $folderName);
        $this->variableState->setVariable('count', (string) $result);
    }

    /**
     * @Given I check if one :type file has been created in the :folderName folder
     */
    public function iCheckIfOneFileHasBeenCreatedInTheFolder(string $type, string $folderName): void
    {
        $original = (int) $this->variableState->getVariable('count');
        $result = $this->countFilesByType($type, $folderName);
        assertEquals($result, $original + 1);
    }

    private function countFilesByType(string $type, string $folder): int
    {
        $downloadsFolder = $this->config['folders'][$folder];
        return count(glob($downloadsFolder . '/*.' . $type));
    }

    private function addScenarioLabelToResource(string $resourceType): void
    {
        $scenarioLabel = VariableState::getScenarioLabel();
        if ($scenarioLabel === null) {
            return;
        }

        $resourceId = $this->responseState->getValueOnPath($resourceType . 'Id');
        $this->getHttpClient()->putJSON('/' . $resourceType . 's/' . $resourceId . '/labels/' . $scenarioLabel, '');
    }
}
