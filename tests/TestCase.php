<?php

declare(strict_types=1);

namespace Gingerminds\LaravelCms\Tests;

use Gingerminds\LaravelCms\Providers\LaravelCmsServiceProvider;
use Gingerminds\LaravelCore\Providers\LaravelCoreServiceProvider;
use Gingerminds\LaravelMediaManager\Providers\LaravelMediaManagerServiceProvider;
use Gingerminds\LaravelMultisite\Models\Site\Site;
use Gingerminds\LaravelMultisite\Providers\LaravelMultisiteServiceProvider;
use Gingerminds\LaravelMultisite\Services\Context\SiteContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    use RefreshDatabase;

    protected Site $site;

    /** Id of the site's default language (fr). */
    protected int $defaultLanguageId;

    /** Id of the site's secondary language (en). */
    protected int $otherLanguageId;

    /**
     * Registers the CMS package and the packages it builds on.
     *
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            PermissionServiceProvider::class,
            LaravelCoreServiceProvider::class,
            LaravelMultisiteServiceProvider::class,
            LaravelMediaManagerServiceProvider::class,
            LaravelCmsServiceProvider::class,
        ];
    }

    /**
     * Creates a site with a default (fr) and a secondary (en) language, and
     * makes it the current site context.
     */
    protected function setUpSite(): void
    {
        $siteId = DB::table('sites')->insertGetId(['code' => 'main', 'url' => 'https://example.test']);

        $this->defaultLanguageId = DB::table('languages')->insertGetId(['iso' => 'fr', 'label' => 'Français']);
        $this->otherLanguageId   = DB::table('languages')->insertGetId(['iso' => 'en', 'label' => 'English']);

        DB::table('site_language')->insert([
            ['site_id' => $siteId, 'language_id' => $this->defaultLanguageId, 'is_default' => true],
            ['site_id' => $siteId, 'language_id' => $this->otherLanguageId, 'is_default' => false],
        ]);

        /** @var Site $site */
        $site       = Site::query()->findOrFail($siteId);
        $this->site = $site;

        $this->mock(SiteContext::class, function (MockInterface $mock) use ($site): void {
            $mock->shouldReceive('site')->andReturn($site);
            $mock->shouldReceive('has')->andReturn(true);
        });
    }

    /**
     * Validates `$data` through the given form request, as the framework
     * does on a controller call, and returns the validation errors.
     *
     * @param class-string<FormRequest> $requestClass
     * @param array<string, mixed>      $data
     * @param array<string, Model>      $routeParameters route-bound models (e.g. ['page' => $page])
     *
     * @return array<string, list<string>>
     */
    protected function validationErrors(string $requestClass, array $data, array $routeParameters = []): array
    {
        $request = $requestClass::create('/', 'POST', $data);
        $request->setContainer(app())->setRedirector(app('redirect'));

        $route = new Route('POST', '/', []);
        $route->bind($request);

        foreach ($routeParameters as $name => $model) {
            $route->setParameter($name, $model);
        }

        $request->setRouteResolver(fn () => $route);

        try {
            $request->validateResolved();
        } catch (ValidationException $exception) {
            /** @var array<string, list<string>> $errors */
            $errors = $exception->errors();

            return $errors;
        }

        return [];
    }
}
