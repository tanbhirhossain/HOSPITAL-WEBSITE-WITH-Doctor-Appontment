<?php

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

/**
 * Guards against a request class accidentally shadowing a method that
 * Illuminate\Http\Request already declares.
 *
 * A FormRequest extends Request, so declaring something like
 * `date(): string` over Request's `date($key, $format, $tz)` is an
 * incompatible signature. PHP raises that at *class declaration*, not at
 * call time, so the whole application 500s on every route - including `/` -
 * because the class is loaded while routes resolve.
 *
 * This has already bitten twice: `IndexSlotRequest::date()` and then
 * `IndexSlotRequest::interval()`. Both came from
 * Illuminate\Support\Traits\InteractsWithData, reached through
 * Illuminate\Http\Concerns\InteractsWithInput. Any hand-maintained list of
 * framework methods would keep missing traits like that one, so the list is
 * built with reflection from the installed framework instead.
 *
 * Files are tokenised rather than loaded on purpose: loading a class with a
 * bad signature would fatal the test run instead of failing it.
 */

/**
 * Methods a request class is allowed to re-declare.
 *
 * These are the documented FormRequest/ValidatesWhenResolved extension points
 * plus the three this project deliberately overrides for normalisation
 * (`messages`, `attributes`, `validated`). Everything else must use a name
 * the framework does not already own - that is the whole point of this test.
 */
function intentionalRequestOverrides(): array
{
    return [
        // Validation lifecycle hooks.
        'authorize',
        'rules',
        'messages',
        'attributes',
        'prepareForValidation',
        'withValidator',
        'after',
        'passedValidation',
        'failedValidation',
        'failedAuthorization',
        'passesAuthorization',
        'getValidatorInstance',
        'validateResolved',
        'validationData',
        'validationRules',
        'getRedirectUrl',

        // Overridden on purpose by this project to normalise input.
        'validated',
    ];
}

/** @return array<string, true> every non-static, non-private method the framework owns */
function frameworkRequestMethods(): array
{
    $names = [];

    foreach ([new ReflectionClass(Request::class), new ReflectionClass(FormRequest::class)] as $reflection) {
        foreach ($reflection->getMethods() as $method) {
            if ($method->isStatic() || $method->isPrivate()) {
                continue;
            }

            $names[$method->getName()] = true;
        }
    }

    foreach (intentionalRequestOverrides() as $allowed) {
        unset($names[$allowed]);
    }

    return $names;
}

/**
 * Names of every function declared in a file, including closures (which
 * tokenise as T_FUNCTION followed by `(` and are therefore ignored).
 *
 * @return array<int, string>
 */
function declaredMethods(string $file): array
{
    $tokens = token_get_all(file_get_contents($file));
    $methods = [];

    for ($i = 0, $n = count($tokens); $i < $n; $i++) {
        $token = $tokens[$i];

        if (! is_array($token) || $token[0] !== T_FUNCTION) {
            continue;
        }

        // Walk forward past whitespace, comments and a by-reference `&`.
        for ($j = $i + 1; $j < $n; $j++) {
            $next = $tokens[$j];

            if (is_array($next) && in_array($next[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            if ($next === '&') {
                continue;
            }

            if (is_array($next) && $next[0] === T_STRING) {
                $methods[] = $next[1];
            }

            break;
        }
    }

    return $methods;
}

/**
 * @return array<int, string> "ClassName::method()" entries that shadow the framework
 */
function requestSignatureProblemsIn(string $path): array
{
    $owned = frameworkRequestMethods();
    $problems = [];

    $files = is_dir($path)
        ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path))
        : [new SplFileInfo($path)];

    foreach ($files as $file) {
        if ($file->isDir() || $file->getExtension() !== 'php') {
            continue;
        }

        $source = file_get_contents($file->getPathname());

        if (! preg_match('/class\s+(\w+)[^{]*extends\s+(FormRequest|DataTableRequest|\w*Request)\b/', $source, $m)) {
            continue;
        }

        foreach (declaredMethods($file->getPathname()) as $method) {
            if (isset($owned[$method])) {
                $problems[] = "{$m[1]}::{$method}()";
            }
        }
    }

    return $problems;
}

/** Unit tests do not boot the application, so paths come from this file. */
function projectRoot(): string
{
    return dirname(__DIR__, 2);
}

it('sees the framework methods that caused the two outages', function () {
    if (! class_exists(Request::class)) {
        $this->markTestSkipped('Framework classes unavailable.');
    }

    $owned = frameworkRequestMethods();

    // InteractsWithData is reached through InteractsWithInput, which is easy
    // to miss when hand-listing. If a framework upgrade renames or drops
    // these, this assertion says so instead of the guard silently weakening.
    foreach (['date', 'interval', 'enum', 'string', 'integer', 'input', 'query', 'user', 'route'] as $method) {
        $this->assertArrayHasKey(
            $method,
            $owned,
            "Illuminate\\Http\\Request::{$method}() is no longer framework-owned; the guard's coverage changed.",
        );
    }
});

it('no request class shadows a method Illuminate already declares', function () {
    if (! class_exists(Request::class) || ! class_exists(FormRequest::class)) {
        $this->markTestSkipped('Framework classes unavailable.');
    }

    $problems = [];

    foreach (['modules', 'app'] as $directory) {
        $path = projectRoot().'/'.$directory;

        if (is_dir($path)) {
            $problems = [...$problems, ...requestSignatureProblemsIn($path)];
        }
    }

    $this->assertSame(
        [],
        $problems,
        'These collide with Illuminate\Http\Request and fatal at class load, taking down every route: '
        .implode(', ', $problems)
        .'. Rename them to something the framework does not own, e.g. date() -> slotDate().',
    );
});

it('actually reports a shadowed method', function () {
    if (! class_exists(Request::class)) {
        $this->markTestSkipped('Framework classes unavailable.');
    }

    // Positive control: proves the guard fires rather than quietly passing.
    // The fixture is written to a temp file and never loaded, so a bad
    // signature here cannot fatal the suite.
    $fixture = tempnam(sys_get_temp_dir(), 'sig').'.php';

    file_put_contents($fixture, <<<'PHP'
<?php

use Illuminate\Foundation\Http\FormRequest;

class FixtureShadowingRequest extends FormRequest
{
    public function rules(): array
    {
        return [];
    }

    public function date(): string
    {
        return '';
    }

    public function interval(): ?int
    {
        return null;
    }

    public function doctorId(): int
    {
        return 0;
    }
}
PHP);

    try {
        $problems = requestSignatureProblemsIn($fixture);

        $this->assertContains('FixtureShadowingRequest::date()', $problems);
        $this->assertContains('FixtureShadowingRequest::interval()', $problems);

        // A uniquely named accessor must not be reported.
        $this->assertNotContains('FixtureShadowingRequest::doctorId()', $problems);
        $this->assertNotContains('FixtureShadowingRequest::rules()', $problems);
    } finally {
        @unlink($fixture);
    }
});
