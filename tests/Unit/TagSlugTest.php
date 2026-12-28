<?php

namespace Tests\Unit;

use App\Models\Tag;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class TagSlugTest extends TestCase
{
    #[TestWith(['C', 'c'])]
    #[TestWith(['C++', 'cpp'])]
    #[TestWith(['C#', 'c-sharp'])]
    #[TestWith(['API REST', 'api-rest'])]
    public function test_similar_language_names_stay_distinct(string $name, string $slug): void
    {
        $this->assertSame($slug, Tag::slugFor($name));
    }
}
