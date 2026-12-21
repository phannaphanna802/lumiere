@extends('layouts.admin')

@section('title', 'Edit page')
@section('heading', $page->title)
@section('back')
    <a href="{{ route('admin.pages.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="arrow-left" size="13" /> Pages</a>
@endsection

@section('actions')
    <a href="{{ route('pages.show', $page->slug) }}" target="_blank" rel="noopener" class="a-btn"><x-icon name="external" size="15" /> View page</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.pages.update', $page) }}" class="max-w-4xl">
        @csrf @method('PUT')
        <div class="a-card">
            <div class="a-card-body grid grid-cols-1 gap-4">
                <x-admin.field name="title" label="Title" :value="$page->title" required maxlength="190" />
                <x-admin.field name="body" type="textarea" rows="22" label="Content" :value="$page->body" required class="font-mono !text-[0.8rem] leading-relaxed"
                               hint="Markdown: “## Heading”, “**bold**”, “- list item”, “[link text](https://…)”. HTML tags are removed for security." />
            </div>
            <div class="flex flex-wrap gap-2 border-t border-line px-5 py-4">
                <button type="submit" class="a-btn a-btn-primary">Save changes</button>
                <a href="{{ route('admin.pages.index') }}" class="a-btn">Cancel</a>
            </div>
        </div>
    </form>
@endsection
