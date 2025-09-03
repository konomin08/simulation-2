@extends('layouts.app')
@section('title','勤怠詳細')
@section('css')
<link rel="stylesheet" href="{{ asset('css/attendance-detail.css') }}">
@endsection

@section('content')
@php
  $tz = 'Asia/Tokyo';
  $workDate = $att->work_date? $att->work_date->timezone($tz)->toDateString() : substr((string)$att->work_date,0,10);
  $breaks = $att->breaks->sortBy('start_at')->values();
  $rowsCount = $pending ? $breaks->count() : $breaks->count() + 1;
@endphp

<div class="detail-wrap">
  <div class="detail-card">
    <h2 class="detail-title">勤怠詳細</h2>

    @if (session('success'))
      <div class="alert success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
      <div class="alert error">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ $pending ? '' : route('stamp_correction_request.submit') }}">
      @csrf
      <input type="hidden" name="attendance_id" value="{{ $att->id }}">
      <input type="hidden" name="work_date" value="{{ $workDate }}">

      <table class="detail-table">
        <tbody>
          <tr>
            <th>名前</th>
            <td>{{ $userName }}</td>
          </tr>

          <tr>
            <th>日付</th>
            <td>
              <span class="date-y">{{ $dateY }}年</span>
              <span class="date-md">{{ $dateMD }}</span>
            </td>
          </tr>

          {{-- 出勤・退勤 --}}
          <tr>
            <th>出勤・退勤</th>
            <td class="time-range">
              @if ($pending)
                <span>
                  {{ $att->clock_in_at  ? \Carbon\Carbon::parse($att->clock_in_at,$tz)->format('H:i') : '' }}
                </span>
                <span class="sep">〜</span>
                <span>
                  {{ $att->clock_out_at ? \Carbon\Carbon::parse($att->clock_out_at,$tz)->format('H:i') : '' }}
                </span>
              @else
                <input type="time" name="in_time"
                  value="{{ old('in_time', $att->clock_in_at ? \Carbon\Carbon::parse($att->clock_in_at,$tz)->format('H:i') : '') }}">
                <span class="sep">〜</span>
                <input type="time" name="out_time"
                  value="{{ old('out_time', $att->clock_out_at ? \Carbon\Carbon::parse($att->clock_out_at,$tz)->format('H:i') : '') }}">
              @endif
            </td>
          </tr>
          @error('in_time')  <tr><td></td><td class="error-text">{{ $message }}</td></tr>@enderror
          @error('out_time') <tr><td></td><td class="error-text">{{ $message }}</td></tr>@enderror

          @for ($i = 0; $i < $rowsCount; $i++)
            @php
              $b = $breaks[$i] ?? null;
              $sv = $b && $b->start_at ? $b->start_at->timezone($tz)->format('H:i') : '';
              $ev = $b && $b->end_at   ? $b->end_at->timezone($tz)->format('H:i')   : '';
              $label = $i === 0 ? '休憩' : '休憩 '.($i+1);
            @endphp
            <tr>
              <th>{{ $label }}</th>
              <td class="time-range">
                @if ($pending)
                  <span>{{ $sv }}</span>
                  <span class="sep">〜</span>
                  <span>{{ $ev }}</span>
                @else
                  <input type="time" name="breaks[{{ $i }}][start]"
                         value="{{ old("breaks.$i.start", $sv) }}">
                  <span class="sep">〜</span>
                  <input type="time" name="breaks[{{ $i }}][end]"
                         value="{{ old("breaks.$i.end", $ev) }}">
                @endif
              </td>
            </tr>
            @error("breaks.$i.start")<tr><td></td><td class="error-text">{{ $message }}</td></tr>@enderror
            @error("breaks.$i.end")  <tr><td></td><td class="error-text">{{ $message }}</td></tr>@enderror
          @endfor

          {{-- 備考 --}}
          <tr>
            <th>備考</th>
            <td>
              @if ($pending)

                {{ optional($pendingCorrection)->note }}
              @else
                <input type="text" name="note" value="{{ old('note') }}" placeholder="修正理由を記載してください">
              @endif
            </td>
          </tr>
          @error('note')<tr><td></td><td class="error-text">{{ $message }}</td></tr>@enderror
        </tbody>
      </table>

      <div class="form-actions">
        @if ($pending)
          <div class="pending-note">※ 承認待ちのため修正はできません。</div>
        @else
          <button type="submit" class="submit-btn">修正</button>
        @endif
      </div>
    </form>
  </div>
</div>
@endsection
