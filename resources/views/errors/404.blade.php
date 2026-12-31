@extends('layouts.app')

@section('title', 'Not found')

@section('content')
<div class="panel empty">
    <i class="bi bi-compass"></i>
    <h1 class="h3 mt-2">Page not found</h1>
    <p>This page or event does not exist. It may have been deleted.</p>
    <a href="{{ route('events.index') }}" class="btn btn-primary">Back to events</a>
</div>
@endsection
