<?php
/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\OpenAICompatible;

use Piwik\Piwik;
use Piwik\Settings\Setting;
use Piwik\Settings\FieldConfig;
use Piwik\Validators\NotEmpty;

class SystemSettings extends \Piwik\Settings\Plugin\SystemSettings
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
        $this->provider = $this->makeSetting('provider', Config::PROVIDER_OPENAI, FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureProviderField($field);
            $field->validators[] = new NotEmpty();
        });

        $this->customHost = $this->makeSetting('customHost', '', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureCustomHostField($field);
        });

        $this->apiKey = $this->makeSetting('apiKey', null, FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureApiKeyField($field);
        });

        $this->model = $this->makeSetting('model', Config::DEFAULT_MODEL, FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureModelCustomField($field, false);
        });

        $this->chatBasePrompt = $this->makeSetting('chatBasePrompt', Piwik::translate('OpenAICompatible_ChatBasePromptDefault'), FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureChatBasePromptField($field);
            $field->validators[] = new NotEmpty();
        });

        $this->insightBasePrompt = $this->makeSetting('insightBasePrompt', Piwik::translate('OpenAICompatible_InsightBasePromptDefault'), FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $this->configureInsightBasePromptField($field);
            $field->validators[] = new NotEmpty();
        });
    }
}
