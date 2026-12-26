<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Competition;
use App\Models\SavedWheel;
use App\Models\User;
use App\Services\Teacher\ClassroomRosterService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompetitionService
{
    public function __construct(
        private SavedWheelService $savedWheels,
        private MetricService $metrics,
        private ClassroomRosterService $roster,
    ) {}

    /**
     * @param  array{title:string,saved_wheel_id?:int|null,new_list_title?:string|null,classroom_id?:int|null,names?:list<string>}  $data
     */
    public function create(User $user, array $data): Competition
    {
        return DB::transaction(function () use ($user, $data): Competition {
            $lockedUser = User::query()->whereKey($user)->lockForUpdate()->firstOrFail();

            if ($lockedUser->competitions()->count() >= 100) {
                throw ValidationException::withMessages([
                    'title' => 'وصلت إلى الحد الأقصى وهو 100 مسابقة.',
                ]);
            }

            if (filled($data['classroom_id'] ?? null) || array_key_exists('names', $data)) {
                $names = filled($data['classroom_id'] ?? null)
                    ? $this->roster->namesFor(
                        $lockedUser,
                        Classroom::query()->whereKey($data['classroom_id'])->firstOrFail(),
                    )
                    : $data['names'];
                $names = WheelNameNormalizer::normalize($names);

                if ($names === [] || count($names) > 2000) {
                    throw ValidationException::withMessages([
                        'names' => 'اختر من 1 إلى 2000 مشارك قبل إنشاء المسابقة.',
                    ]);
                }

                $competition = $lockedUser->competitions()->create([
                    'title' => $data['title'],
                    'names_count' => count($names),
                    'results_count' => 0,
                    'last_opened_at' => now(),
                ]);
                $competition->replaceParticipants($names);
                $this->metrics->increment('competitions');

                return $competition->load(['activeParticipants', 'resultEntries']);
            }

            $createsNewList = filled($data['new_list_title'] ?? null);
            $savedWheel = $createsNewList
                ? $this->savedWheels->create($lockedUser, [
                    'title' => $data['new_list_title'],
                    'names' => [],
                ])
                : SavedWheel::query()
                    ->whereBelongsTo($lockedUser)
                    ->whereKey($data['saved_wheel_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

            $names = WheelNameNormalizer::normalize($savedWheel->names);
            $competition = $lockedUser->competitions()->create([
                'saved_wheel_id' => $savedWheel->id,
                'title' => $data['title'],
                'names_count' => count($names),
                'results_count' => 0,
                'sync_source_list' => $createsNewList,
                'last_opened_at' => now(),
            ]);
            $competition->replaceParticipants($names);

            $this->metrics->increment('competitions');

            return $competition->load(['activeParticipants', 'resultEntries']);
        });
    }

    /**
     * @param  array{title?:string,names?:array<int,string>,results?:array<int,array{round:int,name:string,date:string,position?:int|null}>,version:int}  $data
     */
    public function update(Competition $competition, array $data): ?Competition
    {
        if (array_key_exists('names', $data)) {
            $data['names'] = WheelNameNormalizer::normalize($data['names']);
        }

        return DB::transaction(function () use ($competition, $data): ?Competition {
            $lockedCompetition = Competition::query()
                ->whereKey($competition)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedCompetition->version !== $data['version']) {
                return null;
            }

            $currentResults = array_key_exists('results', $data) ? $data['results'] : $lockedCompetition->results;
            $isNowActive = $lockedCompetition->status === 'active' || $currentResults !== [];
            $shouldSyncSourceList = $lockedCompetition->sync_source_list
                && ! $isNowActive
                && array_key_exists('names', $data);

            $attributes = [
                'version' => $lockedCompetition->version + 1,
                'status' => $isNowActive ? 'active' : 'draft',
                'sync_source_list' => $lockedCompetition->sync_source_list && ! $isNowActive,
                'last_opened_at' => now(),
            ];

            if (array_key_exists('title', $data)) {
                $attributes['title'] = $data['title'];
            }

            if (array_key_exists('names', $data)) {
                $attributes['names_count'] = count($data['names']);
            }

            if (array_key_exists('results', $data)) {
                $attributes['results_count'] = count($data['results']);
            }

            $lockedCompetition->forceFill($attributes)->save();

            if (array_key_exists('names', $data)) {
                $lockedCompetition->replaceParticipants($data['names']);
            }

            if (array_key_exists('results', $data)) {
                $lockedCompetition->replaceResults($data['results']);
            }

            $lockedCompetition->pruneInactiveParticipants();

            if ($shouldSyncSourceList && $lockedCompetition->saved_wheel_id) {
                $sourceList = SavedWheel::query()
                    ->whereKey($lockedCompetition->saved_wheel_id)
                    ->where('user_id', $lockedCompetition->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->savedWheels->update($sourceList, [
                    'names' => $data['names'],
                    'version' => $sourceList->version,
                ]);
            }

            return $lockedCompetition->load(['activeParticipants', 'resultEntries']);
        });
    }

    public function addName(Competition $competition, string $name, int $version): ?Competition
    {
        $names = $competition->names;

        if (WheelNameNormalizer::contains($names, $name)) {
            throw ValidationException::withMessages(['name' => 'الاسم موجود بالفعل في المسابقة.']);
        }

        if (count($names) >= 2000) {
            throw ValidationException::withMessages([
                'name' => 'وصلت المسابقة إلى الحد الأقصى وهو 2000 اسم.',
            ]);
        }

        $names[] = $name;

        return $this->update($competition, [
            'names' => $names,
            'version' => $version,
        ]);
    }

    public function removeName(Competition $competition, int $nameIndex, int $version): ?Competition
    {
        $names = $competition->names;

        if (! array_key_exists($nameIndex, $names)) {
            throw ValidationException::withMessages([
                'name' => 'الاسم المطلوب غير موجود أو حُذف مسبقًا.',
            ]);
        }

        array_splice($names, $nameIndex, 1);

        return $this->update($competition, [
            'names' => $names,
            'version' => $version,
        ]);
    }
}
