<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use PHPUnit\Framework\Attributes\Test;
use Shipbytes\BladeUi\Support\Tags;

final class TagsTest extends TestCase
{
    #[Test]
    public function the_posted_tags_and_the_typed_text_make_one_list(): void
    {
        $this->assertSame(['ada@example.com', 'bo@example.com', 'cy@example.com'],
            Tags::from(['ada@example.com'], ' bo@example.com, cy@example.com ,, ada@example.com'));
    }

    #[Test]
    public function either_side_may_be_missing_and_other_separators_split_too(): void
    {
        $this->assertSame([], Tags::from(null, null));
        $this->assertSame(['a', 'b'], Tags::from(null, "a; b\n", [';', 'Enter']));
        $this->assertSame(['a', 'b'], Tags::from(['a', '', ' b '], ''));
    }
}
