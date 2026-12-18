{{-- $i: urutan, $seat: label kursi ('' = tanpa kursi, untuk fallback tanpa JS), $values: isian lama --}}
<fieldset class="passenger-card" @if ($seat !== '') data-seat="{{ $seat }}" @endif>
    <legend>
        <span data-passenger-title>{{ $seat !== '' ? 'Kursi '.$seat : 'Penumpang '.($i + 1) }}</span>
    </legend>
    @if ($seat !== '')
        <input type="hidden" name="passenger[{{ $i }}][seat]" value="{{ $seat }}" data-field="seat">
    @endif
    <div class="form-grid">
        <label class="field">
            Nama lengkap
            <input type="text" name="passenger[{{ $i }}][name]" data-field="name"
                   value="{{ $values['name'] ?? '' }}" maxlength="120" required autocomplete="off">
        </label>
        <label class="field">
            Umur <span class="muted">(opsional)</span>
            <input type="number" name="passenger[{{ $i }}][age]" data-field="age"
                   value="{{ $values['age'] ?? '' }}" min="1" max="120">
        </label>
        <label class="field">
            Jenis kelamin <span class="muted">(opsional)</span>
            <select name="passenger[{{ $i }}][gender]" data-field="gender">
                <option value="">Pilih</option>
                <option value="male" @selected(($values['gender'] ?? '') === 'male')>Laki-laki</option>
                <option value="female" @selected(($values['gender'] ?? '') === 'female')>Perempuan</option>
            </select>
        </label>
    </div>
</fieldset>
