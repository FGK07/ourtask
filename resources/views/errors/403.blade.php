@extends('errors.layout')

@section('code', '403')
@section('title', __('ourtask.errors.403.title'))
@section('message', ($exception?->getMessage() ?: __('ourtask.errors.403.message')))
