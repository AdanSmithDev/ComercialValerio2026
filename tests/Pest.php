<?php

use Tests\TestCase;

/** Conecta los tests Feature con el arranque y los helpers HTTP de Laravel. */
pest()->extend(TestCase::class)->in('Feature');
