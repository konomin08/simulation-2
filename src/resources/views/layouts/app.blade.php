<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>COACHTECH</title>
  <link rel="stylesheet" href="{{ asset('css/sanitize.css') }}">
  <link rel="stylesheet" href="{{ asset('css/common.css') }}">
  @yield('css')
</head>

<body class="@yield('body-class')">
  @php
    $isAuthPage = request()->is('login') || request()->is('register');
  @endphp

  <header class="header">
    <div class="header__inner">

      <div class="header-logo">
        <a href="{{ url('/') }}">
          <img src="{{ asset('images/logo.png') }}" alt="サイトロゴ">
        </a>
      </div>

    @unless($isAuthPage)

      {{-- ナビゲーション（ログイン時のみ表示） --}}
      @auth
        <nav class="header-nav">
          <a href="{{ url('/attendance') }}">勤怠</a>
          <a href="{{ url('/attendance/list') }}">勤怠一覧</a>
          <a href="{{ url('/stamp_correction_request/list') }}">申請</a>

          <form action="{{ route('logout') }}" method="POST" style="display:inline;">
            @csrf
            <button type="submit" class="header-nav__button">ログアウト</button>
          </form>
        </nav>
      @endauth
    @endunless


    </div>
  </header>

  <main>
    @yield('content')
  </main>
</body>
</html>
