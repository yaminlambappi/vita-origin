@extends('errors.storefront')

@section('title', 'Too many requests')
@section('code', '429')
@section('heading', 'Please slow down')
@section('message', 'You’ve made too many requests in a short time. Wait a minute and try again.')
