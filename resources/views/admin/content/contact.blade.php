@extends('layouts.admin')

@section('title', 'Contact information')
@section('subtitle', 'Shown on the Contact page and in the store footer')

@section('actions')
    <a href="{{ route('contact') }}" target="_blank" rel="noopener" class="a-btn"><x-icon name="external" size="15" /> View page</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.contact.update') }}" class="max-w-3xl">
        @csrf @method('PUT')
        <div class="a-card">
            <div class="a-card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-admin.field name="contact_email" type="email" label="E-mail" :value="setting('contact_email')" required maxlength="190" />
                <x-admin.field name="contact_phone" label="Phone" :value="setting('contact_phone')" maxlength="40" />
                <div class="sm:col-span-2"><x-admin.field name="contact_address" type="textarea" rows="2" label="Address" :value="setting('contact_address')" maxlength="300" /></div>
                <div class="sm:col-span-2"><x-admin.field name="contact_hours" label="Opening hours" :value="setting('contact_hours')" maxlength="200" /></div>
                <x-admin.field name="social_instagram" type="url" label="Instagram URL" :value="setting('social_instagram')" maxlength="255" placeholder="https://instagram.com/…" />
                <x-admin.field name="social_facebook" type="url" label="Facebook URL" :value="setting('social_facebook')" maxlength="255" placeholder="https://facebook.com/…" />
            </div>
            <div class="border-t border-line px-5 py-4">
                <button type="submit" class="a-btn a-btn-primary">Save changes</button>
            </div>
        </div>
    </form>
@endsection
