/*
 * dsEmit: the scope of a row whose buttons are marked data-ds-emit: ds::
 * file-upload-item's Remove, Retry and Cancel, ds::notification-item's Mark
 * as read and Dismiss.
 *
 *   x-data="dsEmit"   on the row's root
 *
 * A press on a data-ds-emit button dispatches the event it names, from that
 * button, bubbling, with data-ds-emit-detail (JSON) as the detail. Until
 * batch 30D this scope listened for the press itself; the core's one
 * document listener (press.js) does that now, with or without Alpine, for
 * these rows and for every other data-ds-emit button (filter chips, the
 * filter bar's reset). The scope stays, so the rows still go through
 * Behaviour::data() and a missing include names itself rather than leaving
 * dead buttons. It exposes nothing.
 *
 * The host decides what the press means (a Livewire call, a fetch, a form
 * of its own) and re-renders the row; this draws nothing.
 */
export function emit(Alpine) {
    Alpine.data('dsEmit', () => ({}));
}
