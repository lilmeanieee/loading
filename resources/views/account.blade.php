@extends('layouts.app')
@section('content')
{!! $pfPre ?? '' !!}

<style>
/* Scoped styles: do not change the system-wide layout */
.account-password-page {
    width: 100%;
    max-width: 760px;
    margin: 0 auto;
    padding: 8px 0 30px;
    box-sizing: border-box;
}

.account-password-page *,
.account-password-page *::before,
.account-password-page *::after {
    box-sizing: border-box;
}

.account-password-heading {
    margin: 0 0 20px;
}

.account-password-heading h2 {
    margin: 0 0 6px;
    font-size: 24px;
    font-weight: 700;
}

.account-password-heading p {
    margin: 0;
    font-size: 13px;
    line-height: 1.6;
    color: #778197;
}

.account-password-card {
    width: 100%;
    max-width: 540px;
    padding: 24px;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    background: #fff;
}

.account-password-card-header {
    display: flex;
    align-items: center;
    gap: 13px;
    margin-bottom: 23px;
    padding-bottom: 18px;
    border-bottom: 1px solid #edf0f4;
}

.account-password-icon {
    width: 44px;
    height: 44px;
    flex: 0 0 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    color: #4f46e5;
    background: #eef2ff;
}

.account-password-icon svg {
    width: 23px;
    height: 23px;
}

.account-password-card-header h3 {
    margin: 0 0 5px;
    font-size: 16px;
    font-weight: 700;
}

.account-password-card-header p {
    margin: 0;
    font-size: 12px;
    color: #7b8496;
    line-height: 1.5;
}

.account-password-form {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 17px;
}

.account-password-field {
    min-width: 0;
}

.account-password-field label {
    display: block;
    margin-bottom: 7px;
    font-size: 13px;
    font-weight: 600;
}

.account-password-input {
    position: relative;
    width: 100%;
}

.account-password-input input {
    display: block;
    width: 100%;
    min-width: 0;
    height: 43px;
    padding: 10px 44px 10px 12px;
    border: 1px solid #d7dce5;
    border-radius: 7px;
    background: #fff;
    color: #263247;
    font: inherit;
    font-size: 13px;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
}

.account-password-input input:focus {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, .12);
}

.account-password-input input::placeholder {
    color: #9aa2b1;
}

.account-password-toggle {
    position: absolute;
    top: 50%;
    right: 7px;
    width: 30px;
    height: 30px;
    padding: 0;
    transform: translateY(-50%);
    display: flex;
    align-items: center;
    justify-content: center;
    border: 0;
    border-radius: 5px;
    background: transparent;
    color: #7b8496;
    cursor: pointer;
}

.account-password-toggle:hover {
    background: #f0f2f8;
    color: #4f46e5;
}

.account-password-toggle svg {
    width: 18px;
    height: 18px;
}

.account-password-hint {
    margin: 6px 0 0;
    font-size: 11px;
    color: #818a9b;
    line-height: 1.5;
}

.account-password-actions {
    display: flex;
    justify-content: flex-end;
    padding-top: 4px;
}

.account-password-actions .btn {
    min-height: 40px;
    padding: 10px 19px;
    border-radius: 7px;
    cursor: pointer;
}

.account-password-note {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-top: 17px;
    padding: 12px 14px;
    border: 1px solid #e7eaf1;
    border-radius: 8px;
    background: #f8f9fc;
    color: #697386;
    font-size: 12px;
    line-height: 1.6;
}

.account-password-note svg {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
    margin-top: 1px;
    color: #6366f1;
}

@media (max-width: 600px) {
    .account-password-page {
        padding: 5px 0 20px;
    }

    .account-password-heading h2 {
        font-size: 21px;
    }

    .account-password-card {
        padding: 17px;
        border-radius: 9px;
    }

    .account-password-card-header {
        gap: 10px;
    }

    .account-password-actions {
        justify-content: stretch;
    }

    .account-password-actions .btn {
        width: 100%;
    }
}
</style>

<div class="account-password-page">

    <div class="account-password-heading">
        <h2>Change Password</h2>
        <p>Update your account password and keep your account secure.</p>
    </div>

    <section class="card account-password-card">

        <div class="account-password-card-header">
            <div class="account-password-icon">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true">
                    <rect x="4" y="10" width="16" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                    <path d="M12 14v3"/>
                </svg>
            </div>

            <div>
                <h3>Account Security</h3>
                <p>Enter your current password before setting a new one.</p>
            </div>
        </div>

        <form method="post" class="account-password-form"
              id="accountPasswordForm">

            <input type="hidden" name="csrf"
                   value="{{ app_csrf() }}">

            <div class="account-password-field">
                <label for="accountCurrentPassword">
                    Current Password
                </label>

                <div class="account-password-input">
                    <input type="password"
                           id="accountCurrentPassword"
                           name="current"
                           placeholder="Enter current password"
                           autocomplete="current-password"
                           required>

                    <button type="button"
                            class="account-password-toggle"
                            data-target="accountCurrentPassword"
                            aria-label="Show current password">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="account-password-field">
                <label for="accountNewPassword">New Password</label>

                <div class="account-password-input">
                    <input type="password"
                           id="accountNewPassword"
                           name="new"
                           placeholder="Enter new password"
                           autocomplete="new-password"
                           minlength="6"
                           required>

                    <button type="button"
                            class="account-password-toggle"
                            data-target="accountNewPassword"
                            aria-label="Show new password">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>

                <p class="account-password-hint">
                    Minimum of 6 characters.
                </p>
            </div>

            <div class="account-password-field">
                <label for="accountConfirmPassword">
                    Confirm New Password
                </label>

                <div class="account-password-input">
                    <input type="password"
                           id="accountConfirmPassword"
                           name="confirm"
                           placeholder="Confirm new password"
                           autocomplete="new-password"
                           minlength="6"
                           required>

                    <button type="button"
                            class="account-password-toggle"
                            data-target="accountConfirmPassword"
                            aria-label="Show confirmation password">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="account-password-actions">
                <button type="submit" class="btn">
                    SAVE PASSWORD
                </button>
            </div>

        </form>

        <div class="account-password-note">
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round"
                 aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <path d="M12 11v5"/>
                <path d="M12 7h.01"/>
            </svg>

            <span>
                For your security, use a unique password and do not
                share it with other people.
            </span>
        </div>

    </section>
</div>

<script>
(function () {
    'use strict';

    document.querySelectorAll(
        '.account-password-toggle'
    ).forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.dataset.target);

            if (!input) return;

            var showing = input.type === 'password';
            input.type = showing ? 'text' : 'password';

            button.setAttribute(
                'aria-label',
                (showing ? 'Hide ' : 'Show ') +
                (input.id === 'accountCurrentPassword'
                    ? 'current password'
                    : input.id === 'accountNewPassword'
                        ? 'new password'
                        : 'confirmation password')
            );
        });
    });

    var form = document.getElementById('accountPasswordForm');
    var newPassword = document.getElementById('accountNewPassword');
    var confirmPassword = document.getElementById('accountConfirmPassword');

    function validateConfirmation() {
        if (confirmPassword.value !== '' &&
            newPassword.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity(
                'New passwords do not match.'
            );
        } else {
            confirmPassword.setCustomValidity('');
        }
    }

    newPassword.addEventListener('input', validateConfirmation);
    confirmPassword.addEventListener('input', validateConfirmation);

    form.addEventListener('submit', function (event) {
        validateConfirmation();

        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
        }
    });
})();
</script>
@endsection
