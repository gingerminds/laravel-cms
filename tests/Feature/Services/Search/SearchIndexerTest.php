<?php

declare(strict_types=1);

namespace Gingerminds\LaravelCms\Tests\Feature\Services\Search;

use Gingerminds\LaravelCms\Models\Page\Page;
use Gingerminds\LaravelCms\Services\Search\SearchIndexer;
use Gingerminds\LaravelCms\State\Page\Status\Published;
use Gingerminds\LaravelCms\Tests\TestCase;
use Illuminate\Support\Facades\DB;

class SearchIndexerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSite();
    }

    public function test_reindex_drops_a_language_emptied_by_a_translation_sync(): void
    {
        $page = $this->publishedPageInBothLanguages();

        $this->assertEqualsCanonicalizing(
            [$this->defaultLanguageId, $this->otherLanguageId],
            $this->indexedLanguageIds($page)
        );

        $page->syncTranslations([
            $this->defaultLanguageId => ['title' => 'À propos', 'slug' => 'a-propos'],
            $this->otherLanguageId => ['title' => '', 'slug' => ''],
        ]);
        $page->load('translations');

        app(SearchIndexer::class)->reindex($page);

        $this->assertSame([$this->defaultLanguageId], $this->indexedLanguageIds($page));
    }

    public function test_reindex_updates_the_indexed_title_of_a_translation(): void
    {
        $page = $this->publishedPageInBothLanguages();

        $page->syncTranslations([
            $this->otherLanguageId => ['title' => 'About us', 'slug' => 'about'],
        ]);
        $page->load('translations');

        app(SearchIndexer::class)->reindex($page);

        $this->assertSame(
            'About us',
            DB::table('search_index')
                ->where('record_id', $page->id)
                ->where('language_id', $this->otherLanguageId)
                ->value('title')
        );
    }

    private function publishedPageInBothLanguages(): Page
    {
        $page = new Page();
        $page->forceFill(['code' => 'about', 'site_id' => $this->site->id, 'status' => Published::class])->save();

        $page->syncTranslations([
            $this->defaultLanguageId => ['title' => 'À propos', 'slug' => 'a-propos'],
            $this->otherLanguageId => ['title' => 'About', 'slug' => 'about'],
        ]);
        $page->load('translations');

        app(SearchIndexer::class)->reindex($page);

        return $page;
    }

    /**
     * @return list<int>
     */
    private function indexedLanguageIds(Page $page): array
    {
        return array_values(DB::table('search_index')
            ->where('type', 'page')
            ->where('record_id', $page->id)
            ->orderBy('language_id')
            ->pluck('language_id')
            ->map(static fn ($id): int => (int) $id)
            ->all());
    }
}
