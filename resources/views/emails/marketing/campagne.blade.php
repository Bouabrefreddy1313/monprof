@extends('emails.marketing.layout')

@section('contenu')
    {!! $contenu !!}
    @if ($pixel)
        <img src="{{ $pixel }}" width="1" height="1" alt="" style="display:block; width:1px; height:1px; border:0; overflow:hidden;">
    @endif
@endsection
