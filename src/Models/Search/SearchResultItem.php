<?php

declare(strict_types=1);

namespace Gingerminds\LaravelCms\Models\Search;

use Illuminate\Support\Carbon;

final readonly class SearchResultItem
{
    /**
     * @param array<string, mixed>|null $resource
     */
    public function __construct(
        public int $id,
        public string $type,
        public string $title,
        public string $url,
        public ?string $excerpt,
        public ?Carbon $publishedAt,
        public ?array $resource,
    ) {
    }
}
