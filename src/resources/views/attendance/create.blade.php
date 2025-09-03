@extends('layouts.app')

@section('title', '勤怠登録')
@section('body-class', 'attendance-page')
@section('css')
  <link rel="stylesheet" href="{{ asset('css/attendance.css') }}">
@endsection

@section('content')
<div class="att-wrapper">
  <div class="att-card">

    {{-- ステータスバッジ --}}
    <div class="att-badge">
      @switch($state)
        @case('before') 勤務外 @break
        @case('working') 出勤中 @break
        @case('break') 休憩中 @break
        @case('after') 退勤済 @break
      @endswitch
    </div>

    {{-- 日付 & 時刻 --}}
    <p class="att-date">{{ $dateLabel }}</p>
    <p class="att-time">{{ $timeLabel }}</p>

    {{-- ボタン群（状態で出し分け） --}}
    <div class="att-actions">
      @if ($state === 'before')
        <form method="POST" action="{{ route('attendance.clock_in') }}">
          @csrf
          <button class="btn-primary" type="submit">出勤</button>
        </form>

      @elseif ($state === 'working')
        <form method="POST" action="{{ route('attendance.clock_out') }}">
          @csrf
          <button class="btn-primary" type="submit">退勤</button>
        </form>
        <form method="POST" action="{{ route('attendance.break_in') }}">
          @csrf
          <button class="btn-outline" type="submit">休憩入</button>
        </form>

      @elseif ($state === 'break')
        <form method="POST" action="{{ route('attendance.break_out') }}">
          @csrf
          <button class="btn-primary" type="submit">休憩戻</button>
        </form>

      @elseif ($state === 'after')
        <p class="att-done">お疲れさまでした。</p>
      @endif
    </div>
  </div>
</div>
@endsection
