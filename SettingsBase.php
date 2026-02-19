<?php
/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\OpenAICompatible;

use Piwik\Piwik;
use Piwik\Settings\FieldConfig;

trait SettingsBase
{
    protected function configureProviderField(FieldConfig $field): void
    {
        $field->title = Piwik::translate('OpenAICompatible_Provider');
        $field->uiControl = FieldConfig::UI_CONTROL_SINGLE_SELECT;
        $field->description = Piwik::translate('OpenAICompatible_ProviderDescription');
        $field->availableValues = Config::getProviders();
    }

    protected function configureCustomHostField(FieldConfig $field): void
    {
        $field->title = Piwik::translate('OpenAICompatible_CustomHost');
        $field->uiControl = FieldConfig::UI_CONTROL_URL;
        $field->description = Piwik::translate('OpenAICompatible_CustomHostDescription');
    }

    protected function configureApiKeyField(FieldConfig $field): void
    {
        $field->title = Piwik::translate('OpenAICompatible_ApiKey');
        $field->uiControl = FieldConfig::UI_CONTROL_PASSWORD;
        $field->description = Piwik::translate('OpenAICompatible_ApiKeyDescription');
    }

    protected function configureModelCustomField(FieldConfig $field, bool $isMeasurable = false): void
    {
        $field->title = Piwik::translate('OpenAICompatible_Model');
        $field->uiControl = FieldConfig::UI_CONTROL_TEXT;
        $field->description = Piwik::translate(
            $isMeasurable
                ? 'OpenAICompatible_ModelDescriptionMeasurable'
                : 'OpenAICompatible_ModelDescription'
        );
    }

    protected function configureChatBasePromptField(FieldConfig $field): void
    {
        $field->title = Piwik::translate('OpenAICompatible_ChatBasePrompt');
        $field->uiControl = FieldConfig::UI_CONTROL_TEXTAREA;
        $field->description = Piwik::translate('OpenAICompatible_ChatBasePromptDescription');
    }

    protected function configureInsightBasePromptField(FieldConfig $field): void
    {
        $field->title = Piwik::translate('OpenAICompatible_InsightBasePrompt');
        $field->uiControl = FieldConfig::UI_CONTROL_TEXTAREA;
        $field->description = Piwik::translate('OpenAICompatible_InsightBasePromptDescription');
    }
}
