{{--
    The host's base layout, as the harness stands it in for every block.

    The real one (docs/README.md, Blocks) writes the document: the head with
    the CSS, ds::theme-script, ds::scripts and Alpine, and a body on the
    app's ground. The render test, the screenshots and the behaviour suite
    each write their own document around a block, so here it is the slot
    alone. Not shown on any docs page.
--}}
@props(['title' => null])
{{ $slot }}
