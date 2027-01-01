//
// Add a language label, a Copy button and an Open button to code blocks in AI replies.
// Long code and HTML open in the side panel. The observer also handles new replies,
// streaming and Livewire navigation.
(() => {
    const LONG_LINES = 12;
    const LONG_CHARS = 800;

    const openInPanel = (detail) => {
        window.dispatchEvent(new CustomEvent('ddyuswaa-open-panel', { detail }));
    };

    const enhanceCodeBlock = (pre) => {
        if (pre.parentElement?.classList.contains('code-block')) {
            return;
        }

        const code = pre.querySelector('code');
        const languageMatch = (code?.className || '').match(/language-([\w+#.-]+)/);
        const label = languageMatch ? languageMatch[1] : 'Plain text';
        const isHtml = ['html', 'htm'].includes(label.toLowerCase());
        const codeText = code?.innerText ?? pre.innerText;
        const isLong = codeText.split('\n').length >= LONG_LINES || codeText.length >= LONG_CHARS;

        const wrapper = document.createElement('div');
        wrapper.className = 'code-block';

        const header = document.createElement('div');
        header.className = 'code-block-header';

        const labelElement = document.createElement('span');
        labelElement.textContent = label;

        const actions = document.createElement('div');
        actions.className = 'code-block-actions';

        if (isHtml || isLong) {
            const openButton = document.createElement('button');
            openButton.type = 'button';
            openButton.textContent = isHtml ? 'Open' : 'Open';
            openButton.setAttribute('aria-label', `Open ${label} code in the side panel`);
            openButton.addEventListener('click', () => {
                openInPanel({
                    kind: isHtml ? 'html' : 'code',
                    language: label,
                    title: isHtml ? 'HTML' : (label === 'Plain text' ? 'Code' : `${label} code`),
                    code: codeText,
                    previewHtml: isHtml ? codeText : '',
                });
            });
            actions.append(openButton);
        }

        const copyButton = document.createElement('button');
        copyButton.type = 'button';
        copyButton.textContent = 'Copy';
        copyButton.setAttribute('aria-label', `Copy ${label} code`);
        copyButton.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(codeText);
                copyButton.textContent = 'Copied';
            } catch (_) {
                copyButton.textContent = 'Copy failed';
            }

            setTimeout(() => {
                copyButton.textContent = 'Copy';
            }, 1500);
        });

        actions.append(copyButton);
        header.append(labelElement, actions);
        pre.replaceWith(wrapper);
        wrapper.append(header, pre);
    };

    const enhanceCodeBlocks = () => {
        document.querySelectorAll('.md pre').forEach(enhanceCodeBlock);
    };

    let scheduled = false;
    const scheduleEnhance = () => {
        if (scheduled) {
            return;
        }

        scheduled = true;
        requestAnimationFrame(() => {
            scheduled = false;
            enhanceCodeBlocks();
        });
    };

    const start = () => {
        enhanceCodeBlocks();
        new MutationObserver(scheduleEnhance).observe(document.body, {
            childList: true,
            subtree: true,
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }

    document.addEventListener('livewire:navigated', scheduleEnhance);
})();
