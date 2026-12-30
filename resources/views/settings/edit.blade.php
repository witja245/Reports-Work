{{-- Страница настроек (ключи/токены/вебхук). Доступна только администратору. --}}
@include('layouts.header', [
    'title' => 'Настройки — Отчёты',
    'css' => ['settings.css'],
    'tag' => 'Настройки · только администратор',
    'backUrl' => route('reports.lk-users'),
])
<h1>Настройки интеграций</h1>
<p>Ключи, токены и вебхук хранятся в базе данных. Значение в БД имеет приоритет над <code>.env</code>. Оставьте поле пустым, чтобы вернуться к значению из <code>.env</code>.</p>

@if (session('status'))
    <div class="flash">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('settings.update') }}">
    @csrf

    @php $lastGroup = null; @endphp
    @foreach ($fields as $key => $meta)
        @if ($lastGroup !== $meta['group'])
            @if ($lastGroup !== null) </div> @endif
            <div class="card"><h2>{{ $meta['group'] }}</h2>
            @php $lastGroup = $meta['group']; @endphp
        @endif

        <label>{{ $meta['label'] }}
            @if ($meta['type'] === 'password')
                <span class="field">
                    <input type="password" name="{{ str_replace('.', '_', $key) }}" value="{{ $values[$key] }}" autocomplete="off">
                    <button type="button" class="eye" onclick="toggleEye(this)" aria-label="Показать/скрыть значение">
                        <svg class="eye-on" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-off" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12A3 3 0 1 1 9.88 9.88"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </span>
            @else
                <input type="text" name="{{ str_replace('.', '_', $key) }}" value="{{ $values[$key] }}" autocomplete="off">
            @endif
            @if ($env[$key] !== '' && $values[$key] === '')
                <span class="hint">Сейчас действует значение из .env.</span>
            @endif
        </label>
    @endforeach
    </div>

    <button type="submit">Сохранить</button>
</form>
@include('layouts.footer', ['scripts' => ['toggle-password.js']])
