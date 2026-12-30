{{-- Шаблон подвала: закрывает <main> и подключает скрипты страницы. --}}
</main>
@foreach($scripts ?? [] as $file)
    <script src="{{ \App\Support\Assets::url('js/' . $file) }}"></script>
@endforeach
</body>
</html>
