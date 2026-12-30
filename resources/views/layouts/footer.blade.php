{{-- Шаблон подвала: закрывает <main> и подключает скрипты страницы. --}}
</main>
@foreach($scripts ?? [] as $file)
    <script src="{{ asset('js/' . $file) }}?v={{ filemtime(public_path('js/' . $file)) }}"></script>
@endforeach
</body>
</html>
