<?php

arch('RNF-005 keeps the domain independent from HTTP and persistence adapters')
    ->expect('App\\Domain')
    ->not->toUse(['App\\Http', 'App\\Models', 'Illuminate\\Http', 'Illuminate\\Database']);

arch('RNF-005 keeps actions independent from HTTP and views')
    ->expect('App\\Actions')
    ->not->toUse(['App\\Http', 'Illuminate\\Http', 'Illuminate\\Contracts\\View']);

arch('RNF-005 keeps Eloquent models independent from use cases and HTTP')
    ->expect('App\\Models')
    ->not->toUse(['App\\Actions', 'App\\Http']);
