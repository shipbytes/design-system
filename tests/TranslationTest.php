<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * The language files at work: a second locale, an app's override of a few
 * lines, and a prop beating both. The English is held byte for byte by the
 * "unchanged" fixtures; this is the other half.
 *
 * The French is tests/Fixtures/lang/vendor/ds/fr, read the way an app's
 * published lang/vendor/ds/fr is: through the app's lang path.
 */
final class TranslationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->useLangPath(__DIR__.'/Fixtures/lang');
        // The lang path is read when the translator is made: make it again.
        $this->app->forgetInstance('translator');
        $this->app->forgetInstance('translation.loader');
        \Illuminate\Support\Facades\Facade::clearResolvedInstance('translator');
        // The package registers its namespace on the translator it made at boot.
        $this->app['translator']->addNamespace('ds', __DIR__.'/../lang');
    }

    #[Test]
    public function the_package_s_english_comes_through_the_translator(): void
    {
        $this->assertSame('Clear', __('ds::forms.clear'));
        $this->assertSame('Clear Search', __('ds::forms.clear_named', ['name' => 'Search']));
        $this->assertSame('Previous month', __('ds::forms.calendar.previous'));
        $this->assertSame('Show more', __('ds::script.clamp.more'));
    }

    #[Test]
    public function a_second_locale_renders_the_form_controls_in_it(): void
    {
        app()->setLocale('fr');

        $input = Blade::render('<x-ds::input name="q" label="Recherche" :clearable="true" value="x" />');
        $this->assertStringContainsString('aria-label="Effacer Recherche"', $input);

        $select = Blade::render('<x-ds::select name="s" label="Statut" :options="[\'a\' => \'A\']" />');
        $this->assertStringContainsString('Choisir…', $select);

        $calendar = Blade::render('<x-ds::calendar label="Jour" value="2026-12-01" />');
        $this->assertStringContainsString('Mois précédent', $calendar);

        $copy = Blade::render('<x-ds::copy-button value="x" />');
        $this->assertStringContainsString('Copier', $copy);
        $this->assertStringNotContainsString('>Copy<', $copy);
    }

    #[Test]
    public function the_words_the_script_speaks_reach_it_in_the_locale(): void
    {
        app()->setLocale('fr');

        $tags = Blade::render('<x-ds::tag-input name="t" label="Étiquettes" />');
        $this->assertStringContainsString('Retirer :tag', html_entity_decode($tags));

        $text = Blade::render('<x-ds::expandable-text>Un texte.</x-ds::expandable-text>');
        $this->assertStringContainsString('Lire la suite', html_entity_decode($text));

        $edit = Blade::render('<x-ds::inline-edit name="title" label="Titre" value="Feuille de route" />');
        $this->assertStringContainsString('aria-label="Modifier Titre : Feuille de route"', $edit);
        $this->assertStringContainsString('"edit":"Modifier :label"', html_entity_decode($edit));
    }

    #[Test]
    public function a_line_the_locale_leaves_out_falls_back_to_english(): void
    {
        app()->setLocale('fr');

        // forms.php in fr has no hold-button lines, and no date-picker "Done".
        $this->assertSame('Hold to confirm', __('ds::forms.hold-button.label'));
        $this->assertSame('Choisir une date', __('ds::forms.date-picker.choose_date'));
        $this->assertSame('Done', __('ds::forms.date-picker.done'));
    }

    #[Test]
    public function a_prop_still_wins_over_the_language_file(): void
    {
        app()->setLocale('fr');

        $copy = Blade::render('<x-ds::copy-button value="x" label="Dupliquer" />');
        $this->assertStringContainsString('Dupliquer', $copy);
        $this->assertStringNotContainsString('Copier', $copy);
    }
}
