@extends('layouts.dashboard')

@section('title', $persona->label().' - Misión Mascota')

@section('heading', $persona->label())
@section('subheading', $persona->tagline())

@section('content')
    @include($persona->view())
@endsection
