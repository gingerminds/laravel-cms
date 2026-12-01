<?php

declare(strict_types=1);

namespace Gingerminds\LaravelCms\Tests\Feature\Http\Request;

use Gingerminds\LaravelCms\Http\Request\PageCategory\PageCategoryRequest;
use Gingerminds\LaravelCms\Tests\TestCase;

class PageCategoryRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSite();
    }

    public function test_default_language_can_be_left_empty_when_another_language_is_filled(): void
    {
        $errors = $this->validationErrors(PageCategoryRequest::class, $this->payload([
            $this->defaultLanguageId => ['name' => '', 'prefix' => ''],
            $this->otherLanguageId => ['name' => 'News', 'prefix' => 'news'],
        ]));

        $this->assertSame([], $errors);
    }

    public function test_at_least_one_language_must_be_filled(): void
    {
        $errors = $this->validationErrors(PageCategoryRequest::class, $this->payload([
            $this->defaultLanguageId => ['name' => '', 'prefix' => ''],
            $this->otherLanguageId => ['name' => '', 'prefix' => ''],
        ]));

        $this->assertSame(['translations'], array_keys($errors));
    }

    public function test_a_partially_filled_language_requires_its_required_fields(): void
    {
        $errors = $this->validationErrors(PageCategoryRequest::class, $this->payload([
            $this->defaultLanguageId => ['name' => 'Actualités', 'prefix' => 'actualites'],
            $this->otherLanguageId => ['name' => '', 'prefix' => 'news'],
        ]));

        $this->assertSame(["translations.{$this->otherLanguageId}.name"], array_keys($errors));
    }

    /**
     * @param array<int, array<string, string>> $translations
     *
     * @return array<string, mixed>
     */
    private function payload(array $translations): array
    {
        return [
            'code' => 'news',
            'translations' => $translations,
        ];
    }
}
