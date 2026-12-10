<?php
// Brauzerdan kelgan so‘rovni Laravel ilovasiga topshiramiz.
require __DIR__.'/../vendor/autoload.php';
(require __DIR__.'/../bootstrap/app.php')->handleRequest(Illuminate\Http\Request::capture());
