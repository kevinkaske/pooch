const copy = document.querySelector('#copy');
const install = document.querySelector('#install');
const status = document.querySelector('#copy-status');
let resetLabel;

if (navigator.clipboard?.writeText) {
  copy.hidden = false;
  copy.addEventListener('click', async () => {
    clearTimeout(resetLabel);

    try {
      await navigator.clipboard.writeText(install.textContent);
      copy.textContent = 'Copied!';
      status.textContent = 'Install commands copied.';
    } catch {
      const selection = window.getSelection();
      selection.selectAllChildren(install);
      copy.textContent = 'Selected';
      status.textContent = 'Clipboard access failed. The commands are selected for manual copying.';
    }

    resetLabel = setTimeout(() => {
      copy.textContent = 'Copy';
      status.textContent = '';
    }, 2500);
  });
}
