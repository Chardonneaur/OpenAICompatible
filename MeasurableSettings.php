<?php
/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\OpenAICompatible;

use Piwik\Settings\Setting;
use Piwik\Settings\FieldConfig;

class MeasurableSettings extends \Piwik\Settings\Measurable\MeasurableSettings
{
    use SettingsBase;

    /** @var Setting */
    public $provider;
    public $customHost;
    public $apiKey;
    public $model;
    public $chatBasePrompt;
    public $insightBasePrompt;

    protected function init()
    {
        $this->provider = $this->makeSetting('provider', '', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureProviderField($field);
            $field->availableValues = ['' => '(Use system default)'] + Config::getProviders();
        });

        $this->customHost = $this->makeSetting('customHost', '', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureCustomHostField($field);
        });

        $this->apiKey = $this->makeSetting('apiKey', '', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureApiKeyField($field);
        });

        $this->model = $this->makeSetting('model', '', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureModelCustomField($field, true);
        });

        $this->chatBasePrompt = $this->makeSetting('chatBasePrompt', '', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureChatBasePromptField($field);
        });

        $this->insightBasePrompt = $this->makeSetting('insightBasePrompt', '', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureInsightBasePromptField($field);
        });
    }
}
