<?php

use App\Enums\General\UserRole;
use App\Models\TypingChallenge;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;

test('password forms render independent accessible visibility controls', function (string $routeName, int $count, ?UserRole $role = null) {
    URL::forceRootUrl('http://localhost');
    Vite::useHotFile(storage_path('framework/testing/password-visibility.hot'));

    if ($role !== null) {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    $parameters = match ($routeName) {
        'admin.users.edit' => [User::factory()->create()],
        'teacher-invitations.edit' => (function (): array {
            $teacher = User::factory()->create();

            return ['token' => Password::broker()->createToken($teacher), 'email' => $teacher->email];
        })(),
        'typing.play.show' => [TypingChallenge::factory()->password()->create()->public_code],
        default => [],
    };

    $response = $this->get(route($routeName, $parameters))->assertSuccessful();
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
    $xpath = new DOMXPath($document);
    $inputs = $xpath->query('//input[@type="password"]');

    expect($inputs)->toHaveCount($count);
    expect($xpath->query('//button[@data-password-toggle]'))->toHaveCount($count);

    foreach ($inputs as $input) {
        $id = $input->getAttribute('id');
        $field = $xpath->query('ancestor::div[@data-password-field]', $input)->item(0);
        expect($field)->not->toBeNull();
        $button = $xpath->query('.//button[@data-password-toggle]', $field)->item(0);

        expect($id)->not->toBeEmpty()
            ->and($xpath->query('//*[@id="'.$id.'"]'))->toHaveCount(1)
            ->and($xpath->query('.//label[@for="'.$id.'"]', $field))->toHaveCount(1)
            ->and($input->getAttribute('value'))->toBe('')
            ->and($button->getAttribute('type'))->toBe('button')
            ->and($button->getAttribute('aria-controls'))->toBe($id)
            ->and($button->getAttribute('aria-label'))->toStartWith('إظهار كلمة المرور')
            ->and($button->hasAttribute('hidden'))->toBeTrue();
    }

    if (getenv('PASSWORD_VISIBILITY_BROWSER_FIXTURES')) {
        $directory = storage_path('framework/testing/password-visibility');
        File::ensureDirectoryExists($directory);
        File::put($directory.'/'.$routeName.($role ? '-'.$role->value : '').'.html', $response->getContent());
    }
})->with([
    'login' => ['login', 1],
    'registration' => ['register', 2],
    'password confirmation' => ['password.confirm', 1, UserRole::Teacher],
    'teacher profile' => ['profile.edit', 3, UserRole::Teacher],
    'admin profile' => ['profile.edit', 3, UserRole::Admin],
    'teacher creation' => ['admin.teachers.create', 2, UserRole::Admin],
    'admin creation' => ['admin.users.create', 2, UserRole::Admin],
    'account editing' => ['admin.users.edit', 2, UserRole::Admin],
    'teacher invitation' => ['teacher-invitations.edit', 2],
    'student entry' => ['typing.play.show', 1],
    'wifi password' => ['tools.qr', 1],
]);
