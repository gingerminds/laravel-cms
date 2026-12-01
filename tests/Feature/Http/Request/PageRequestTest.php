<?php

declare(strict_types=1);

namespace Gingerminds\LaravelCms\Tests\Feature\Http\Request;

use Gingerminds\LaravelCms\Http\Request\Page\PageRequest;
use Gingerminds\LaravelCms\Models\Page\Page;
use Gingerminds\LaravelCms\Tests\TestCase;

/**
 * Covers AbstractCmsTranslatableResourceRequest through PageRequest, its
 * concrete subclass.
 */
class PageRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSite();
    }

    public function test_default_language_can_be_left_empty_when_another_language_is_filled(): void
    {
        $errors = $this->validationErrors(PageRequest::class, $this->payload([
            $this->defaultLanguageId => ['title' => '', 'slug' => '', 'hook' => ''],
            $this->otherLanguageId => ['title' => 'About', 'slug' => 'about', 'hook' => ''],
        ]));

        $this->assertSame([], $errors);
    }

    public function test_at_least_one_language_must_be_filled(): void
    {
        $errors = $this->validationErrors(PageRequest::class, $this->payload([
            $this->defaultLanguageId => ['title' => '', 'slug' => '', 'hook' => ''],
            $this->otherLanguageId => ['title' => '', 'slug' => '', 'hook' => ''],
        ]));

        $this->assertSame(['translations'], array_keys($errors));
    }

    public function test_a_partially_filled_language_requires_its_required_fields(): void
    {
        $errors = $this->validationErrors(PageRequest::class, $this->payload([
            $this->defaultLanguageId => ['title' => 'À propos', 'slug' => 'a-propos', 'hook' => ''],
            $this->otherLanguageId => ['title' => '', 'slug' => '', 'hook' => 'Who we are'],
        ]));

        $this->assertSame(["translations.{$this->otherLanguageId}.title"], array_keys($errors));
    }

    public function test_a_persisted_translation_missing_from_the_form_counts_as_filled(): void
    {
        $page = new Page();
        $page->forceFill(['code' => 'about', 'site_id' => $this->site->id])->save();
        $page->translations()->create([
            'language_id' => $this->otherLanguageId,
            'site_id' => $this->site->id,
            'title' => 'About',
            'slug' => 'about',
        ]);

        $errors = $this->validationErrors(
            PageRequest::class,
            $this->payload([
                $this->defaultLanguageId => ['title' => '', 'slug' => '', 'hook' => ''],
            ]),
            ['page' => $page->load('translations')]
        );

        $this->assertSame([], $errors);
    }

    /**
     * @param array<int, array<string, string>> $translations
     *
     * @return array<string, mixed>
     */
    private function payload(array $translations): array
    {
        return [
            'code' => 'about',
            'translations' => $translations,
        ];
    }
}
