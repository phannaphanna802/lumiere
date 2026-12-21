@extends('layouts.admin')

@php $editing = $faq->exists; @endphp

@section('title', $editing ? 'Edit question' : 'New question')
@section('back')
    <a href="{{ route('admin.faqs.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> FAQ</a>
@endsection

@section('content')
    <form method="POST" action="{{ $editing ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" class="max-w-3xl">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="a-card">
            <div class="a-card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-admin.field name="category" label="Category" :value="$faq->category" required maxlength="60" hint="Questions with the same category are grouped together." />
                <x-admin.field name="sort_order" type="number" min="0" max="9999" label="Sort order" :value="$faq->sort_order ?? 0" />
                <div class="sm:col-span-2"><x-admin.field name="question" label="Question" :value="$faq->question" required maxlength="255" /></div>
                <div class="sm:col-span-2"><x-admin.field name="answer" type="textarea" rows="5" label="Answer" :value="$faq->answer" required maxlength="5000" /></div>
                <x-admin.toggle name="is_active" label="Published" :checked="$faq->is_active" />
            </div>
            <div class="flex flex-wrap gap-2 border-t border-line px-5 py-4">
                <button type="submit" class="a-btn a-btn-primary">{{ $editing ? 'Save changes' : 'Create question' }}</button>
                <a href="{{ route('admin.faqs.index') }}" class="a-btn">Cancel</a>
            </div>
        </div>
    </form>
@endsection
