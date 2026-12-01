<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * Host-driven rows (`files`, ds::file-upload-item in the slot) and the
 * Livewire upload progress were added to ds::file-upload in 2.0 (batch 25),
 * and every file upload that does not ask for them must render exactly as it
 * did before: byte for byte, whitespace included.
 *
 * The fixture was written from the view before `files` existed. The cases
 * are the specimens' ways of declaring one, each with an id, since a field
 * without one takes a random id, and with wire:model, which hashes one.
 */
final class FileUploadUnchangedTest extends TestCase
{
    /** @return array<string, string> */
    public static function cases(): array
    {
        return [
            'image, max size' => '<x-ds::file-upload id="fu-a" name="avatar" label="Profile photo" accept="image/*" :maxSize="2097152" />',
            'multiple, help' => '<x-ds::file-upload id="fu-b" name="attachments[]" label="Attachments" :multiple="true" help="Anything the reviewer should see." />',
            'error' => '<x-ds::file-upload id="fu-c" name="bad" label="Contract" error="A contract is required." />',
            'disabled' => '<x-ds::file-upload id="fu-d" name="off" label="Locked" :disabled="true" />',
            'no previews' => '<x-ds::file-upload id="fu-e" name="plain" label="No previews" :preview="false" />',
            'wire:model' => '<x-ds::file-upload name="photo" label="Photo" wire:model="photo" accept=".pdf,.csv" class="mt-4" />',
        ];
    }

    #[Test]
    public function every_file_upload_without_rows_renders_exactly_as_before(): void
    {
        $fixture = __DIR__.'/Fixtures/file-upload-1x.html';
        $rendered = '';

        foreach (self::cases() as $name => $blade) {
            $rendered .= "<!-- {$name} -->\n".Blade::render($blade)."\n";
        }

        $this->assertSame(file_get_contents($fixture), $rendered);
    }
}
