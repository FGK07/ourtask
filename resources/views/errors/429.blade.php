@extends('errors.layout')

@section('code', '429')
@section('title', __('ourtask.errors.429.title'))
@section('message', ($exception?->getMessage() ?: __('ourtask.errors.429.message')))
