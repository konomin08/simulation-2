@extends('layouts.app')

@section('title','勤怠一覧')
@section('body-class','attendance-list-page')
@section('css')
<link rel="stylesheet" href="{{ asset('css/attendance-list.css') }}">
@endsection

@section('content')
<div class="attlist-wrap">
  <div class="attlist-card">
    <h2 class="attlist-title">勤怠一覧</h2>

    <div class="attlist-monthnav">
      <a href="{{ route('attendance.list', ['ym' => $prevYm]) }}" class="nav-link">← 前月</a>
      <div class="month-label">{{ str_replace('-', '/', $currYm) }}</div>
      <a href="{{ route('attendance.list', ['ym' => $nextYm]) }}" class="nav-link">翌月 →</a>
    </div>

    <table class="attlist-table">
      <thead>
        <tr>
          <th>日付</th>
          <th>出勤</th>
          <th>退勤</th>
          <th>休憩</th>
          <th>合計</th>
          <th>詳細</th>
        </tr>
      </thead>
      <tbody>
        @foreach($rows as $r)
        <tr>
          <td>{{ $r['date'] }}</td>
          <td>{{ $r['in'] }}</td>
          <td>{{ $r['out'] }}</td>
          <td>{{ $r['break'] }}</td>
          <td>{{ $r['total'] }}</td>
          <td>
            @if($r['id'])
              <a href="{{ route('attendance.detail', ['id' => $r['id']]) }}">詳細</a>
            @else

            @endif
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
