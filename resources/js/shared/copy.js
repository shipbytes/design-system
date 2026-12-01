/*
 * Put text on the clipboard: the async API where the page may use it, else
 * the old selection and execCommand route. Resolves to whether it worked.
 * dsClipboard and the JSON viewer's node actions copy through it. Registers
 * nothing.
 */

export async function copyText(text) {
    // The async API exists only in a secure context, so a plain-http intranet
    // page has no navigator.clipboard at all. It also rejects when the document
    // is not focused. Both fall through to the old path rather than reporting a
    // failure the browser could have avoided.
    if (window.isSecureContext && navigator.clipboard?.writeText) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // fall through
        }
    }

    return legacyCopy(text);
}

function legacyCopy(text) {
    const area = document.createElement('textarea');
    const focused = document.activeElement;

    area.value = text;
    // Off screen rather than display:none, which cannot hold a selection.
    // readonly keeps a phone from raising its keyboard for one frame.
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.top = '-1000px';
    area.style.opacity = '0';

    document.body.appendChild(area);
    area.select();

    let ok = false;
    try {
        ok = document.execCommand('copy');
    } catch {
        ok = false;
    }

    area.remove();
    // Selecting the textarea moved focus into it. Give it back, or the button
    // that was pressed loses its focus ring and a keyboard user loses their
    // place.
    focused?.focus?.();

    return ok;
}
