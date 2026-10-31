@extends('layouts.app')
@section('content')
<link rel="stylesheet" href="assets/tmr.css?v={{ @filemtime(public_path('assets/tmr.css')) ?: 1 }}">
<div id="tmr"><main class="view" id="view"><div class="empty">Loading TMR…</div></main></div>
<script>window.TMR_BOOT = {!! json_encode($tmrBoot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!};</script>
<script src="assets/tmr.js?v={{ @filemtime(public_path('assets/tmr.js')) ?: 1 }}"></script>
@endsection
