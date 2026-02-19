window.addEventListener('widget:loaded', function (e) {
  var parameters = e.detail[0].parameters;
  var element = e.detail[0].element[0];
  var titleWrapper = element.querySelector('.enrichedHeadline');

  if (!titleWrapper) {
    return;
  }

  var insightTrigger = document.createElement('div');
  insightTrigger.classList.add('ai-chat-insight-trigger-vue-wrapper');
  insightTrigger.setAttribute('vue-entry', 'OpenAICompatible.InsightTrigger');
  insightTrigger.setAttribute('widget-params', JSON.stringify(parameters));
  insightTrigger.setAttribute('ai-name', 'openai-compatible');
  insightTrigger.setAttribute('ai-label', 'AI');
  insightTrigger.setAttribute('ai-color', '#5e35b1');
  insightTrigger.setAttribute('api-method', 'OpenAICompatible.getInsights');
  titleWrapper.append(insightTrigger);

  piwikHelper.compileVueEntryComponents(insightTrigger);
});
