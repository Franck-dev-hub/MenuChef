<?php

declare(strict_types=1);

namespace App\Mail\Text;

final class English
{
    public const array COMMON = [
        'footer' => 'You receive this email because you have an account on {name}.',
        'fallback' => 'Button not working? Copy this link:',
        'preprod' => 'Preprod: test email',
        'zone' => '{city} time',
        'colon' => ': ',
    ];

    public const array MAILS = [
        'verify_email' => [
            'subject' => 'Confirm your email',
            'title' => 'Confirm your email address',
            'text' => 'Your account is created. Confirm that this address is yours.',
            'facts' => ['Account' => '{account}', 'Link valid for' => '24 hours'],
            'button' => 'Confirm my address',
            'note' => 'You did not create this account? Confirm nothing.',
        ],
        'code' => [
            'subject' => 'Your code',
            'title' => 'Here is your code',
            'text' => 'Enter this code in the app to continue.',
            'facts' => ['Valid for' => '10 minutes'],
            'button' => '',
            'note' => 'Not you? Give this code to no one.',
        ],
        'reset_password' => [
            'subject' => 'Choose a new password',
            'title' => 'Choose a new password',
            'text' => 'You asked to change your password.',
            'facts' => ['Link valid for' => '1 hour'],
            'button' => 'Choose a password',
            'note' => 'You asked for nothing? Ignore this email, your password stays the same.',
        ],
        'email_change' => [
            'subject' => 'Confirm your new email',
            'title' => 'Confirm your new address',
            'text' => 'Your account will use this address as soon as you confirm it.',
            'facts' => ['New address' => '{email}', 'Link valid for' => '1 hour'],
            'button' => 'Confirm this address',
            'note' => 'You asked for nothing? Ignore this email, the account stays the same.',
        ],
        'email_change_notice' => [
            'subject' => 'Email change asked',
            'title' => 'Your address is about to change',
            'text' => 'Someone asked to replace the address of your account. Nothing changes until the new one is confirmed.',
            'facts' => ['Current address' => '{account}', 'New address' => '{email}'],
            'button' => 'Change my password',
            'note' => 'Was it you? There is nothing to do here. Otherwise, change your password right away.',
        ],
        'external_link' => [
            'subject' => 'Link {provider} to your account',
            'title' => 'Link {provider} to your account',
            'text' => 'You will then be able to sign in with {provider}.',
            'facts' => ['Account' => '{account}', 'Link valid for' => '1 hour'],
            'button' => 'Link {provider}',
            'note' => 'Not you? Ignore this email.',
        ],
        'external_login_added' => [
            'subject' => 'Sign-in added',
            'title' => '{provider} now opens your account',
            'text' => 'You can sign in with {provider}.',
            'facts' => ['Added' => '{provider}', 'Date' => '{date}'],
            'button' => 'Change my password',
            'note' => 'Not you? Remove {provider} from your account and change your password.',
        ],
        'external_login_removed' => [
            'subject' => 'Sign-in removed',
            'title' => '{provider} no longer opens your account',
            'text' => 'Sign in with your password from now on.',
            'facts' => ['Removed' => '{provider}', 'Date' => '{date}'],
            'button' => 'Change my password',
            'note' => 'Not you? Change your password.',
        ],
        'new_device' => [
            'subject' => 'New sign-in',
            'title' => 'New sign-in to your account',
            'text' => 'Your account was just opened on a device we do not know.',
            'facts' => ['Device' => '{device}', 'Date' => '{date}'],
            'button' => 'Change my password',
            'note' => 'Was it you? There is nothing to do. Otherwise, change your password.',
        ],
        'password_changed' => [
            'subject' => 'Password changed',
            'title' => 'Your password has changed',
            'text' => 'Use the new one next time you sign in.',
            'facts' => ['Account' => '{account}', 'Date' => '{date}'],
            'button' => 'Reset my password',
            'note' => 'Was it you? There is nothing to do. Otherwise, reset it right away.',
        ],
        'two_factor_on' => [
            'subject' => 'Two-factor on',
            'title' => 'Two-factor authentication is on',
            'text' => 'A code will be asked on top of your password.',
            'facts' => ['Account' => '{account}', 'Date' => '{date}'],
            'button' => 'Contact us',
            'note' => 'Was it you? There is nothing to do. Otherwise, contact us.',
        ],
        'two_factor_off' => [
            'subject' => 'Two-factor off',
            'title' => 'Two-factor authentication is off',
            'text' => 'Your password alone now opens your account.',
            'facts' => ['Account' => '{account}', 'Date' => '{date}'],
            'button' => 'Change my password',
            'note' => 'Not you? Change your password right away.',
        ],
        'deletion_scheduled' => [
            'subject' => 'Deletion scheduled',
            'title' => 'Your account will be deleted',
            'text' => 'You asked for its deletion. Your data will go with it.',
            'facts' => ['Account' => '{account}', 'Deleted on' => '{deleted_on}'],
            'button' => 'Keep my account',
            'note' => 'To cancel, sign in before that date. Otherwise, there is nothing to do.',
        ],
        'paused' => [
            'subject' => 'Account paused',
            'title' => 'Your account is paused',
            'text' => 'You have not used it for a long time. Nothing is deleted for now.',
            'facts' => ['Account' => '{account}'],
            'button' => 'Sign in',
            'note' => 'Signing in once wakes it up.',
        ],
        'inactive' => [
            'subject' => 'Unused account',
            'title' => 'Your account is about to be deleted',
            'text' => 'You have not used it for a long time. Sign in before that date to keep it.',
            'facts' => ['Account' => '{account}', 'Deleted on' => '{deleted_on}'],
            'button' => 'Keep my account',
            'note' => 'Without a sign-in from you, the account and its data will be deleted.',
        ],
    ];
}
