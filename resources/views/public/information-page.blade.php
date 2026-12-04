@extends('layouts.app', ['title'=>$page['title'].' | ZemTab', 'description'=>$page['title'].' — public information from ZemTab.'])
@section('content')
<main class="mx-auto max-w-3xl px-5 py-12">
    <a href="{{ route('home') }}" class="inline-block"><img src="{{ asset('logo/zemtab-pantone-1795-c-icon-text-transparent.png') }}" alt="ZemTab" class="mb-8 h-12 w-auto"></a>
    <h1 class="mb-8 text-3xl font-bold">{{ $page['title'] }}</h1>
    @foreach($page['sections'] as $heading=>$paragraph)
    <section class="mb-7"><h2 class="mb-2 text-xl font-bold">{{ $heading }}</h2><p class="leading-7 text-zem-muted">{{ $paragraph }}</p></section>
    @endforeach
    <nav aria-label="Company information" class="mt-10 flex flex-wrap gap-5 border-t border-zem-border pt-6">
        <a href="{{ route('home') }}">Home</a>
        @foreach(\App\Support\PublicBusiness::info()['links'] as $name=>$link)<a href="{{ $link }}">{{ ucfirst($name) }}</a>@endforeach
    </nav>
</main>
@endsection
