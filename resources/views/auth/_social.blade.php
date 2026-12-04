{{-- Google / Apple sign-in need external OAuth credentials, so they are shown as unavailable. Icons: Figma nodes 6:1141 (Google) and 6:1149 (Apple). --}}
<div class="auth__social">
    <button type="button" disabled title="Not available yet" aria-label="Sign in with Google (not available yet)"><img src="{{ asset('images/icons/google.svg') }}" alt=""> Sign in with Google</button>
    <button type="button" disabled title="Not available yet" aria-label="Sign in with Apple (not available yet)"><img src="{{ asset('images/icons/apple.svg') }}" alt=""> Sign in with Apple</button>
</div>
<p class="auth__social-note">Google and Apple sign-in are not available yet.</p>
