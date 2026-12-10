@props(['title' => null, 'subtitle' => null])
@php($heading=$title)
@include('layouts.app', ['title'=>$title, 'subtitle'=>$subtitle, 'heading'=>$heading, 'slot'=>$slot, 'actions'=>$actions ?? null, 'scripts'=>$scripts ?? null])
