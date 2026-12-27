@extends('teacher.layouts.teacher')
@section('title','سجل الطباعة — '.$student->name)
@section('content')
<div class="typing-panel"><h1 class="typing-title">سجل {{ $student->name }}</h1><p class="typing-muted mb-5">نتائج الفقرات المكتملة والمحاولات السابقة.</p><div class="typing-card typing-table-wrap"><table class="typing-table"><thead><tr><th>التحدّي</th><th>الفقرة</th><th>الحالة</th><th>الدقة</th><th>وقت الكتابة</th><th>التاريخ</th></tr></thead><tbody>
@forelse($attempts as $attempt)@php($challenge=$attempt->participant->challenge)
<tr><td><a href="{{ route('teacher.typing.show',$challenge) }}">{{ $challenge->title }}</a></td><td>{{ $challenge->passages[$attempt->passage_index]['title'] }}</td><td>{{ ['active'=>'لم تُحفظ بعد','completed'=>'مكتملة','stopped'=>'متوقفة','expired'=>'انتهت المدة'][$attempt->status] ?? $attempt->status }}</td><td>{{ $attempt->keystrokes?round(100*$attempt->position/$attempt->keystrokes,2).'%':'—' }}</td><td>{{ $attempt->elapsed_ms?sprintf('%02d:%02d:%02d', intdiv($attempt->elapsed_ms,3600000), intdiv($attempt->elapsed_ms,60000)%60, intdiv($attempt->elapsed_ms,1000)%60):'—' }}</td><td><time data-local-time="{{ $attempt->starts_at->toISOString() }}"></time></td></tr>
@empty<tr><td colspan="6">لم يبدأ الطالب بعد.</td></tr>@endforelse
</tbody></table></div><div class="mt-5">{{ $attempts->links() }}</div></div>
@endsection
