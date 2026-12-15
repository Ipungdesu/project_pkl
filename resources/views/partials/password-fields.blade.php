<div class="pw" data-n="password">
    <label class="f">
        <b>Password <em>*</em></b>
        <input name="password" data-pw type="password" autocomplete="new-password"
            placeholder="Buat password minimal 8 karakter">
        <button class="eye" type="button" aria-label="Tampilkan password"></button>
        <span class="err"></span>
    </label>

    <div class="meter"><i></i><i></i><i></i><i></i></div>
    <div class="meterl"><span></span></div>

    <ul class="rules">
        <li data-r="len">Minimal 8 karakter</li>
        <li data-r="up">Huruf kapital (A–Z)</li>
        <li data-r="num">Angka (0–9)</li>
        <li data-r="sym">Simbol (! @ # $ …)</li>
    </ul>

    <label class="f">
        <b>Konfirmasi Password <em>*</em></b>
        <input name="password_confirmation" data-cf type="password" autocomplete="new-password"
            placeholder="Ulangi password Anda">
        <button class="eye" type="button" aria-label="Tampilkan password"></button>
        <span class="err"></span>
    </label>
</div>
