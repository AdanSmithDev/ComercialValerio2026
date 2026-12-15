@props(['label' => 'Contraseña'])

<div class="col-12 col-md-6">
    <label class="form-label" for="password">{{ $label }}</label>
    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password"
        required pattern=".{10}" autocomplete="new-password"
        aria-describedby="password-help{{ $errors->has('password') ? ' password-error' : '' }}"
        @if (($errors->keys()[0] ?? null) === 'password') autofocus @endif
        @error('password') aria-invalid="true" @enderror>
    <div class="form-text" id="password-help">10 caracteres. Evita nombres, fechas y contraseñas repetidas.</div>
    @error('password')
        <div class="invalid-feedback" id="password-error">{{ $message }}</div>
    @enderror
</div>
<div class="col-12 col-md-6">
    <label class="form-label" for="password_confirmation">Confirmar contraseña</label>
    <input class="form-control @error('password_confirmation') is-invalid @enderror" id="password_confirmation" name="password_confirmation"
        type="password" required pattern=".{10}" autocomplete="new-password"
        @if (($errors->keys()[0] ?? null) === 'password_confirmation') autofocus @endif
        @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror>
    @error('password_confirmation')
        <div class="invalid-feedback" id="password-confirmation-error">{{ $message }}</div>
    @enderror
</div>
