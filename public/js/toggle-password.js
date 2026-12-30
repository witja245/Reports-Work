// Показать/скрыть значение поля пароля (кнопка с классом .eye рядом с input).
function toggleEye(btn) {
    const input = btn.parentElement.querySelector('input');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.classList.toggle('revealed', show);
}
