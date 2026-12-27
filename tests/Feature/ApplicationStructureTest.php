<?php

use App\Http\Controllers\General\Controller;
use App\Models\Certificate;
use App\Models\Classroom;
use App\Models\Competition;
use App\Models\QrCode;
use App\Models\ShortLink;
use App\Models\SmartBoard;
use App\Models\Student;
use App\Models\TypingChallenge;
use Illuminate\Support\Facades\Gate;

arch('HTTP controllers share the application controller')
    ->expect('App\Http\Controllers')
    ->classes()
    ->toExtend(Controller::class)
    ->ignoring(Controller::class);

arch('business services do not depend on controllers')
    ->expect('App\Services')
    ->not->toUse('App\Http\Controllers');

arch('shared services remain independent of audience services')
    ->expect('App\Services\General')
    ->not->toUse(['App\Services\Admin', 'App\Services\Teacher', 'App\Services\Site']);

test('resource policies remain discoverable after reorganization', function (string $model) {
    expect(Gate::getPolicyFor($model))->not->toBeNull();
})->with([
    Certificate::class, Classroom::class, Competition::class, QrCode::class,
    ShortLink::class, SmartBoard::class, Student::class, TypingChallenge::class,
]);
