<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Support;

use InvalidArgumentException;

/**
 * The x-data expression for a behaviour from the package's script.
 *
 *     x-data="{{ \Shipbytes\BladeUi\Support\Behaviour::data('dsClipboard', ['text' => $value]) }}"
 *
 * Written through here rather than as `x-data="dsClipboard(…)"` because of what
 * happens in a host that never loaded the script. Alpine's own report is
 * "dsClipboard is not defined", which names the behaviour and not the cause,
 * and reads like a bug in the package, and then every binding inside the
 * element echoes the state it never got ("dsOpen is not defined"). This
 * checks first, and when the name is missing it sets the element aside (its
 * children are left as the server rendered them, no echo), collects the name,
 * and once per page throws ONE error, from a timer after Alpine has started,
 * naming every missing behaviour and the include that fixes it. The browser
 * reports it as an uncaught error, so an error tracker sees it too.
 *
 * `typeof` is the one test that does not itself throw on a name that was never
 * registered.
 *
 * It also records the behaviour for this request (Support\ScriptParts), so
 * that ds::scripts, rendered after the page in a layout, writes the part of
 * the script it is in. A view that uses a part's directive and no behaviour
 * from that part says so with Behaviour::needs('ds-chart').
 */
final class Behaviour
{
    /**
     * @param  array<string, mixed>|string|null  $arguments  An array is passed as a JSON object; a
     *                                                       string is a JavaScript expression,
     *                                                       inserted as written.
     */
    public static function data(string $name, array|string|null $arguments = null): string
    {
        if (! preg_match('/^ds[A-Z][A-Za-z0-9]*$/', $name)) {
            throw new InvalidArgumentException(
                "[{$name}] is not a behaviour name. The script registers its Alpine.data under a `ds` "
                .'prefix and a capital, e.g. dsClipboard.'
            );
        }

        ScriptParts::need($name);

        $call = match (true) {
            $arguments === null => "{$name}()",
            is_array($arguments) => $name.'('.json_encode((object) $arguments, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).')',
            default => "{$name}({$arguments})",
        };

        // Without the script: the element is set aside as x-ignore would
        // (Alpine reads _x_ignore after the element's own directives and
        // skips its children), so its inner bindings do not echo "dsOpen is
        // not defined" one by one, and the page says so ONCE, after Alpine
        // has started, as one uncaught error naming every missing behaviour
        // and the fix, which an error tracker sees too (batch 30D). The
        // element is marked data-ds-missing, for CSS that must undo what
        // only the script would manage (a tree table's closed rows show).
        $tail = json_encode(
            ' not registered: add <x-ds::scripts /> above the Alpine script, '
            .'or call Alpine.plugin(bladeUi) where Alpine is bundled. Their components stay as the server rendered them.',
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );

        // Alpine walks the whole tree before it runs a single directive, so
        // the bindings inside are already queued when this runs; marking the
        // element cannot stop them. What stops their echo is Alpine's own
        // error hook (3.13 and later), set once, which drops an expression
        // error from inside a set-aside element and reports any other as
        // Alpine always does.
        $quiet = "window.Alpine?.setErrorHandler?.((e, el, x) => { for (let n = el; n; n = n.parentNode) if (n.hasAttribute?.('data-ds-missing')) return; console.warn('Alpine Expression Error: ' + e?.message + (x ? '\\n\\nExpression: \"' + x + '\"' : ''), el); setTimeout(() => { throw e }) })";

        return "typeof {$name} === 'function' ? {$call} : ((m) => (m.size || (setTimeout(() => { throw new Error([...m].join(', ') + (m.size > 1 ? ' are' : ' is') + {$tail}) }), {$quiet}), m.add('{$name}'), \$el._x_ignore = true, \$el.setAttribute('data-ds-missing', ''), {}))(window.dsMissing ??= new Set())";
    }

    /**
     * Record that this page uses these directives (`ds-chart`) or behaviours
     * (`dsCalendar`), for a view that uses a part's directive without asking
     * for a behaviour from it through data(). Writes nothing.
     */
    public static function needs(string ...$names): void
    {
        ScriptParts::need(...$names);
    }
}
