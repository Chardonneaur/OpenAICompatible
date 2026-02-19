<template>
  <div class="markdown-wrapper" v-html="sanitizedHtml"></div>
</template>

<script lang="ts">
import { defineComponent } from 'vue';
// eslint-disable-next-line @typescript-eslint/no-var-requires
const { Converter } = require('showdown');

const converter = new Converter({
  headerLevelStart: 3,
  simplifiedAutoLink: true,
  excludeTrailingPunctuationFromURLs: true,
  strikethrough: true,
  tables: true,
  tasklists: true,
  disableForced4SpacesIndentedSublists: true,
});

function sanitizeHtml(html: string): string {
  if (!html) return '';

  const allowedTags = [
    'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
    'p', 'br', 'hr',
    'ul', 'ol', 'li',
    'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins',
    'a', 'code', 'pre', 'blockquote',
    'table', 'thead', 'tbody', 'tr', 'th', 'td',
    'input',
  ];

  const allowedAttributes: Record<string, string[]> = {
    a: ['href', 'title', 'target', 'rel'],
    input: ['type', 'checked', 'disabled'],
    th: ['align'],
    td: ['align'],
  };

  const tempDiv = document.createElement('div');
  tempDiv.innerHTML = html;

  function sanitizeNode(node: Node): void {
    if (node.nodeType === Node.ELEMENT_NODE) {
      const element = node as Element;
      const tagName = element.tagName.toLowerCase();

      if (!allowedTags.includes(tagName)) {
        const text = document.createTextNode(element.textContent || '');
        if (element.parentNode) element.parentNode.replaceChild(text, element);
        return;
      }

      const attrs = Array.from(element.attributes);
      attrs.forEach((attr) => {
        const allowedAttrs = allowedAttributes[tagName] || [];
        if (!allowedAttrs.includes(attr.name)) element.removeAttribute(attr.name);
      });

      if (tagName === 'a') {
        const href = element.getAttribute('href');
        const hrefLower = href?.toLowerCase() || '';
        // eslint-disable-next-line no-script-url
        if (hrefLower.startsWith('javascript:') || hrefLower.startsWith('data:')) {
          element.setAttribute('href', '#');
        }
        element.setAttribute('rel', 'noopener noreferrer');
      }

      if (tagName === 'input') {
        const type = element.getAttribute('type');
        if (type !== 'checkbox') {
          if (element.parentNode) element.parentNode.removeChild(element);
          return;
        }
        element.setAttribute('disabled', 'disabled');
      }

      Array.from(element.childNodes).forEach(sanitizeNode);
    }
  }

  Array.from(tempDiv.childNodes).forEach(sanitizeNode);
  return tempDiv.innerHTML;
}

export default defineComponent({
  props: {
    markdown: { type: String, default: '' },
  },
  computed: {
    sanitizedHtml(): string {
      return sanitizeHtml(converter.makeHtml(this.markdown));
    },
  },
});
</script>

<style lang="less">
.markdown-wrapper {
  font-size: 1rem !important;
  line-height: normal !important;
  max-width: 100%;
  overflow-x: auto;

  & > :first-child { margin-top: 0 !important; }
  & > :last-child  { margin-bottom: 0 !important; }

  h1, h2, h3, h4, h5, h6 {
    margin-top: 0;
    margin-bottom: 1rem;
    padding: 0;
    color: inherit;
    font-weight: 600;
  }

  p {
    font-size: 1rem !important;
    margin-top: 0 !important;
    margin-bottom: 1rem !important;
    padding-bottom: 0 !important;
  }

  code {
    font-family: monospace;
    color: #e261a1;
    padding: 0;
    font-size: .875em !important;
    background-color: unset;
    border-radius: unset;
  }

  pre {
    overflow: auto;
    margin-top: 0;
    margin-bottom: 1rem;
    max-width: 100%;

    code { color: #fff !important; }
  }

  ul, ol {
    margin-top: 0.5rem;
    margin-bottom: 1rem;
    padding-left: 19px;

    li {
      list-style-type: unset !important;
      &:not(:last-child) { margin-bottom: .5rem; }
    }
  }

  ul { list-style: disc; }
  ol { list-style: number; }

  table {
    margin-bottom: 1rem;
    border-collapse: collapse;

    tr {
      td, th {
        padding: 4px;
        border: 1px solid #dee2e6;
      }
      th { font-weight: 700; }
    }
  }
}
</style>
