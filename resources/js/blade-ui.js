/*
 * The package's Alpine plugin: every reusable behaviour, registered at once.
 *
 *   import bladeUi from '../../vendor/shipbytes/blade-ui/dist/blade-ui.js';
 *   Alpine.plugin(bladeUi);
 *
 * A host with no build step never sees this file: ds::scripts inlines the
 * classic build (global.js), which calls the same function.
 *
 * Adding a behaviour: one file in behaviours/, one import and one entry in
 * BEHAVIOURS below; it is then in the core of the classic build, unless
 * parts.json puts it in a part fetched only by the pages that use it. A
 * helper two behaviours share goes in shared/, which registers nothing. The
 * conventions are in CLAUDE.md under "The shared script".
 */
import { register } from './shared/register.js';
import { listen } from './press.js';
import { anchorDirective } from './behaviours/anchor.js';
import { audio } from './behaviours/audio.js';
import { avatarUpload } from './behaviours/avatar-upload.js';
import { calendar } from './behaviours/calendar.js';
import { chart } from './behaviours/chart.js';
import { checkAll } from './behaviours/check-all.js';
import { clamp } from './behaviours/clamp.js';
import { clear } from './behaviours/clear.js';
import { clipboard } from './behaviours/clipboard.js';
import { colour } from './behaviours/colour.js';
import { commandPalette } from './behaviours/command-palette.js';
import { contextMenu } from './behaviours/context-menu.js';
import { confirmDialog } from './behaviours/confirm-dialog.js';
import { dictation } from './behaviours/dictation.js';
import { dismiss } from './behaviours/dismiss.js';
import { emit } from './behaviours/emit.js';
import { feedback } from './behaviours/feedback.js';
import { hold } from './behaviours/hold.js';
import { inlineConfirm } from './behaviours/confirm.js';
import { inlineEdit } from './behaviours/inline-edit.js';
import { jsonView } from './behaviours/json-view.js';
import { keepToggle } from './behaviours/keep-toggle.js';
import { kbdShortcut } from './behaviours/kbd-shortcut.js';
import { lightbox } from './behaviours/lightbox.js';
import { glide } from './behaviours/glide.js';
import { hoverCard } from './behaviours/hover-card.js';
import { mention } from './behaviours/mention.js';
import { moneyInput } from './behaviours/money-input.js';
import { numberField } from './behaviours/number-field.js';
import { otp } from './behaviours/otp.js';
import { password } from './behaviours/password.js';
import { phoneInput } from './behaviours/phone-input.js';
import { popover } from './behaviours/popover.js';
import { presence } from './behaviours/presence.js';
import { prompt } from './behaviours/prompt.js';
import { pullRefresh } from './behaviours/pull-refresh.js';
import { roll } from './behaviours/roll.js';
import { saveBar } from './behaviours/save-bar.js';
import { scrollShadows } from './behaviours/scroll-shadows.js';
import { scrollRegion } from './behaviours/scroll-region.js';
import { search } from './behaviours/search.js';
import { selection } from './behaviours/selection.js';
import { sheet } from './behaviours/sheet.js';
import { sidebar } from './behaviours/sidebar.js';
import { shortcutInput } from './behaviours/shortcut-input.js';
import { slider } from './behaviours/slider.js';
import { sortable } from './behaviours/sortable.js';
import { split } from './behaviours/split.js';
import { swap } from './behaviours/swap.js';
import { swipe } from './behaviours/swipe.js';
import { tagInput } from './behaviours/tag-input.js';
import { teamSwitcher } from './behaviours/team-switcher.js';
import { theme } from './behaviours/theme.js';
import { timePicker } from './behaviours/time-picker.js';
import { toggleGroup } from './behaviours/toggle-group.js';
import { toolbar } from './behaviours/toolbar.js';
import { tree } from './behaviours/tree.js';
import { treegrid } from './behaviours/treegrid.js';

const BEHAVIOURS = { clipboard, otp, tagInput, numberField, password, glide, toolbar, toggleGroup, anchorDirective, popover, hoverCard, contextMenu, theme, dismiss, inlineConfirm, hold, confirmDialog, roll, chart, clamp, clear, tree, slider, timePicker, inlineEdit, scrollShadows, scrollRegion, commandPalette, sortable, split, swap, teamSwitcher, moneyInput, phoneInput, search, kbdShortcut, shortcutInput, colour, mention, calendar, avatarUpload, sheet, swipe, pullRefresh, treegrid, jsonView, presence, lightbox, audio, dictation, keepToggle, prompt, feedback, emit, saveBar, selection, checkAll, sidebar };

// Each behaviour is marked on the Alpine it registered with, under its own
// Symbol.for key (shared/register.js). Symbol.for, not a module-level flag:
// two copies of this script, say the inlined one AND a Vite import, or the
// core and a part of the split classic build, are separate modules with
// separate flags, and the global symbol registry is the one thing they share,
// so whichever gets to a behaviour first registers it and the rest stand down.
export default function bladeUi(Alpine) {
    if (!Alpine) return;
    listen();
    register(Alpine, BEHAVIOURS);
}
